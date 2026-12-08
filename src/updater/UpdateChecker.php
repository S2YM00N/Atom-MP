<?php

declare(strict_types=1);

namespace pocketmine\updater;

use pocketmine\event\server\UpdateNotifyEvent;
use pocketmine\Server;
use pocketmine\utils\VersionString;
use pocketmine\VersionInfo;
use pocketmine\YmlServerProperties;
use function date;
use function defined;
use function is_file;
use function is_writable;
use function max;
use function preg_match;
use function trim;

class UpdateChecker{
	public const DEFAULT_REPOSITORY = "S2YM00N/Atom-MP";

	protected Server $server;
	protected string $endpoint;
	protected ?UpdateInfo $updateInfo = null;
	private \Logger $logger;
	private bool $enabled;
	private bool $autoInstall;
	private int $intervalTicks;
	private bool $checking = false;
	private bool $downloading = false;
	private ?string $installedTag = null;

	public function __construct(Server $server, string $repository = self::DEFAULT_REPOSITORY){
		$this->server = $server;
		$this->logger = new \PrefixedLogger($server->getLogger(), "Updater");
		$repository = trim($repository, "/ ");
		if(preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repository) !== 1){
			$repository = self::DEFAULT_REPOSITORY;
		}
		$this->endpoint = "https://api.github.com/repos/$repository/releases/latest";

		$config = $server->getConfigGroup();
		$this->enabled = $config->getPropertyBool(YmlServerProperties::AUTO_UPDATER_ENABLED, true);
		$this->autoInstall = $config->getPropertyBool(YmlServerProperties::AUTO_UPDATER_AUTO_INSTALL, true);
		$this->intervalTicks = max(0, $config->getPropertyInt(YmlServerProperties::AUTO_UPDATER_CHECK_INTERVAL, 60)) * 60 * Server::TARGET_TICKS_PER_SECOND;

		if($this->enabled){
			$this->doCheck();
		}
	}

	public function tick(int $tick) : void{
		if($this->enabled && $this->intervalTicks > 0 && $tick % $this->intervalTicks === 0){
			$this->doCheck();
		}
	}

	public function checkUpdateError(string $error) : void{
		$this->checking = false;
		$this->logger->debug("Update check failed: $error");
	}

	/**
	 * @phpstan-param array{tag: string, date: int, details_url: string, download_url: string, sha256: ?string} $release
	 */
	public function checkUpdateCallback(array $release) : void{
		$this->checking = false;
		if(preg_match('/^v?(\d+\.\d+\.\d+)(?:[-+._]?(?:build|b)[-._]?(\d+))?$/i', $release["tag"], $m) !== 1){
			$this->logger->debug("Ignoring release with unrecognized tag \"" . $release["tag"] . "\"");
			return;
		}
		try{
			$version = new VersionString($m[1], false, (int) ($m[2] ?? 0));
		}catch(\InvalidArgumentException $e){
			$this->logger->debug("Ignoring release \"" . $release["tag"] . "\": " . $e->getMessage());
			return;
		}
		if(VersionInfo::VERSION()->compare($version) <= 0){
			$this->updateInfo = null;
			return;
		}

		$isNew = $this->updateInfo === null || $this->updateInfo->tag !== $release["tag"];
		$this->updateInfo = new UpdateInfo($release["tag"], $version, $release["date"], $release["details_url"], $release["download_url"], $release["sha256"]);
		if(!$isNew){
			return;
		}

		(new UpdateNotifyEvent($this))->call();
		if($this->server->getConfigGroup()->getPropertyBool(YmlServerProperties::AUTO_UPDATER_ON_UPDATE_WARN_CONSOLE, true)){
			$this->showConsoleUpdate();
		}
		if($this->autoInstall){
			$this->install();
		}
	}

	public function hasUpdate() : bool{
		return $this->updateInfo !== null;
	}

	public function showConsoleUpdate() : void{
		if($this->updateInfo === null){
			return;
		}
		$lines = ["New " . VersionInfo::NAME . " version available: " . $this->updateInfo->version->getFullVersion(true) . " (current: " . VersionInfo::VERSION()->getFullVersion(true) . ")"];
		if($this->updateInfo->date > 0){
			$lines[] = "Released: " . date("Y-m-d H:i", $this->updateInfo->date);
		}
		$lines[] = "Download: " . $this->updateInfo->download_url;
		foreach($lines as $line){
			$this->logger->warning($line);
		}
	}

	public function getUpdateInfo() : ?UpdateInfo{
		return $this->updateInfo;
	}

	public function doCheck() : void{
		if($this->checking || $this->downloading){
			return;
		}
		$this->checking = true;
		$this->server->getAsyncPool()->submitTask(new UpdateCheckTask($this, $this->endpoint));
	}

	public function install() : bool{
		$info = $this->updateInfo;
		if($info === null || $this->downloading || $this->installedTag === $info->tag){
			return false;
		}
		$target = defined('pocketmine\ORIGINAL_PHAR_PATH') ? \pocketmine\ORIGINAL_PHAR_PATH : null;
		if($target === null || !is_file($target)){
			$this->logger->info("Not running from a phar, skipping automatic install");
			return false;
		}
		if(!is_writable($target)){
			$this->logger->warning("Cannot install update: $target is not writable");
			return false;
		}
		$this->downloading = true;
		$this->logger->info("Downloading " . $info->tag . "...");
		$this->server->getAsyncPool()->submitTask(new UpdateDownloadTask($this, $info->download_url, $target, $info->sha256, $info->version->getBuild()));
		return true;
	}

	public function downloadCallback(?string $error) : void{
		$this->downloading = false;
		$info = $this->updateInfo;
		if($info === null){
			return;
		}
		if($error !== null){
			$this->logger->error("Failed to install " . $info->tag . ": $error");
			return;
		}
		$this->installedTag = $info->tag;
		$this->logger->notice("Installed " . $info->tag . ". Restart the server to apply the update.");
	}

	public function getInstalledTag() : ?string{
		return $this->installedTag;
	}

	public function getChannel() : string{
		return VersionInfo::BUILD_CHANNEL;
	}

	public function getEndpoint() : string{
		return $this->endpoint;
	}
}
