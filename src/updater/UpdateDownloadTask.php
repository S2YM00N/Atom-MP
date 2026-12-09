<?php

declare(strict_types=1);

namespace pocketmine\updater;

use pocketmine\scheduler\AsyncTask;
use pocketmine\utils\Internet;
use function copy;
use function file_put_contents;
use function hash;
use function hash_equals;
use function hash_file;
use function is_array;
use function is_file;
use function rename;
use function strlen;
use function strtolower;
use function unlink;

class UpdateDownloadTask extends AsyncTask{
	private const TLS_KEY_UPDATER = "updater";

	public function __construct(
		UpdateChecker $updater,
		private string $url,
		private string $target,
		private ?string $sha256,
		private string $version
	){
		$this->storeLocal(self::TLS_KEY_UPDATER, $updater);
	}

	public function onRun() : void{
		$this->setResult($this->install());
	}

	private function install() : ?string{
		$error = "";
		$response = Internet::getURL($this->url, 300, [], $error);
		if($response === null){
			return $error;
		}
		if($response->getCode() !== 200){
			return "HTTP " . $response->getCode();
		}
		$body = $response->getBody();
		if($this->sha256 !== null && !hash_equals(strtolower($this->sha256), hash("sha256", $body))){
			return "Checksum mismatch";
		}
		$tmp = $this->target . ".update.phar";
		if(file_put_contents($tmp, $body) !== strlen($body) || hash_file("sha256", $tmp) !== hash("sha256", $body)){
			@unlink($tmp);
			return "Cannot write $tmp (not enough disk space?)";
		}
		try{
			$phar = new \Phar($tmp);
			$meta = $phar->getMetadata();
			unset($phar);
			if(!is_array($meta) || ($meta["atom_version"] ?? null) !== $this->version){
				@unlink($tmp);
				return "Downloaded phar has unexpected version";
			}
		}catch(\Throwable $e){
			@unlink($tmp);
			return "Downloaded file is not a valid phar: " . $e->getMessage();
		}
		if(is_file($this->target)){
			@copy($this->target, $this->target . ".bak");
		}
		if(!@rename($tmp, $this->target)){
			if(is_file($tmp)){
				@unlink($tmp);
			}
			return "Cannot replace " . $this->target;
		}
		return null;
	}

	public function onCompletion() : void{
		$updater = $this->fetchLocal(self::TLS_KEY_UPDATER);
		$error = $this->getResult();
		$updater->downloadCallback($error);
	}
}
