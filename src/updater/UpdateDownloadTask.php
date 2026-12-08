<?php

declare(strict_types=1);

namespace pocketmine\updater;

use pocketmine\scheduler\AsyncTask;
use pocketmine\utils\Internet;
use function file_put_contents;
use function hash;
use function hash_equals;
use function is_array;
use function is_file;
use function is_int;
use function rename;
use function strtolower;
use function unlink;

class UpdateDownloadTask extends AsyncTask{
	private const TLS_KEY_UPDATER = "updater";

	public function __construct(
		UpdateChecker $updater,
		private string $url,
		private string $target,
		private ?string $sha256,
		private int $build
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
		if(file_put_contents($tmp, $body) === false){
			return "Cannot write $tmp";
		}
		try{
			$phar = new \Phar($tmp);
			$meta = $phar->getMetadata();
			unset($phar);
			if($this->build > 0 && (!is_array($meta) || !isset($meta["build"]) || !is_int($meta["build"]) || $meta["build"] !== $this->build)){
				@unlink($tmp);
				return "Downloaded phar has unexpected build number";
			}
		}catch(\Throwable $e){
			@unlink($tmp);
			return "Downloaded file is not a valid phar: " . $e->getMessage();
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
		/** @var UpdateChecker $updater */
		$updater = $this->fetchLocal(self::TLS_KEY_UPDATER);
		/** @var string|null $error */
		$error = $this->getResult();
		$updater->downloadCallback($error);
	}
}
