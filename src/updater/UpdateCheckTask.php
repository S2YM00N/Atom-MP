<?php

declare(strict_types=1);

namespace pocketmine\updater;

use pocketmine\scheduler\AsyncTask;
use pocketmine\utils\Internet;
use function is_array;
use function is_string;
use function json_decode;
use function str_ends_with;
use function str_starts_with;
use function strtolower;
use function strtotime;
use function substr;

class UpdateCheckTask extends AsyncTask{
	private const TLS_KEY_UPDATER = "updater";

	private string $error = "Unknown error";

	public function __construct(
		UpdateChecker $updater,
		private string $endpoint
	){
		$this->storeLocal(self::TLS_KEY_UPDATER, $updater);
	}

	public function onRun() : void{
		$error = "";
		$response = Internet::getURL($this->endpoint, 10, ["Accept: application/vnd.github+json"], $error);
		if($response === null){
			$this->error = $error;
			return;
		}
		if($response->getCode() !== 200){
			$this->error = "HTTP " . $response->getCode();
			return;
		}
		$data = json_decode($response->getBody(), true);
		if(!is_array($data) || !isset($data["tag_name"]) || !is_string($data["tag_name"]) || !isset($data["assets"]) || !is_array($data["assets"])){
			$this->error = "Invalid response data";
			return;
		}
		foreach($data["assets"] as $asset){
			if(!is_array($asset) || !isset($asset["name"], $asset["browser_download_url"]) || !is_string($asset["name"]) || !is_string($asset["browser_download_url"])){
				continue;
			}
			if(!str_ends_with(strtolower($asset["name"]), ".phar")){
				continue;
			}
			$digest = $asset["digest"] ?? null;
			$date = is_string($data["published_at"] ?? null) ? strtotime($data["published_at"]) : false;
			$this->setResult([
				"tag" => $data["tag_name"],
				"date" => $date === false ? 0 : $date,
				"details_url" => is_string($data["html_url"] ?? null) ? $data["html_url"] : "",
				"download_url" => $asset["browser_download_url"],
				"sha256" => is_string($digest) && str_starts_with($digest, "sha256:") ? substr($digest, 7) : null
			]);
			return;
		}
		$this->error = "Release " . $data["tag_name"] . " has no .phar asset";
	}

	public function onCompletion() : void{
		/** @var UpdateChecker $updater */
		$updater = $this->fetchLocal(self::TLS_KEY_UPDATER);
		if($this->hasResult()){
			/** @phpstan-var array{tag: string, date: int, details_url: string, download_url: string, sha256: ?string} $result */
			$result = $this->getResult();
			$updater->checkUpdateCallback($result);
		}else{
			$updater->checkUpdateError($this->error);
		}
	}
}
