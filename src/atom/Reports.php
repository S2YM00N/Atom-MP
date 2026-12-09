<?php

declare(strict_types=1);

namespace pocketmine\atom;

use pocketmine\atom\task\DiscordTask;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\Config;
use pocketmine\utils\TextFormat;
use pocketmine\utils\Utils;
use pocketmine\VersionInfo;
use function array_slice;
use function count;
use function date;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function hexdec;
use function implode;
use function is_array;
use function json_decode;
use function json_encode;
use function ltrim;
use function max;
use function mb_strlen;
use function mb_substr;
use function microtime;
use function mkdir;
use function number_format;
use function php_uname;
use function preg_match;
use function round;
use function strtolower;
use function time;
use function trim;
use function unlink;
use const PHP_VERSION;

final class Reports{

	private string $dir;
	private bool $enabled = true;
	private bool $auto = true;
	private int $cooldown = 60;
	private int $autoCooldown = 300;
	private int $maxFiles = 200;
	private bool $discord = true;
	private int $nextId = 1;
	private array $index = [];
	private array $autoSeen = [];
	private array $lastBug = [];

	public function __construct(private AtomGuard $atom, private Server $server, string $dataFolder){
		$this->dir = $dataFolder . "reports" . DIRECTORY_SEPARATOR;
		@mkdir($this->dir, 0777, true);
		$raw = @file_get_contents($this->dir . "index.json");
		$data = $raw === false ? null : json_decode($raw, true);
		if(is_array($data)){
			foreach($data as $row){
				if(is_array($row) && isset($row["id"])){
					$this->index[] = $row;
					$this->nextId = max($this->nextId, (int) $row["id"] + 1);
				}
			}
		}
		foreach(glob($this->dir . "*.txt") ?: [] as $file){
			if(preg_match('/(\d+)-[a-z-]+\.txt$/', $file, $m) === 1){
				$this->nextId = max($this->nextId, (int) $m[1] + 1);
			}
		}
	}

	public function load(Config $c) : void{
		$this->enabled = (bool) $c->getNested("reports.enabled", true);
		$this->auto = (bool) $c->getNested("reports.auto", true);
		$this->cooldown = max(0, (int) $c->getNested("reports.cooldown", 60));
		$this->autoCooldown = max(0, (int) $c->getNested("reports.auto-cooldown", 300));
		$this->maxFiles = max(10, (int) $c->getNested("reports.max-files", 200));
		$this->discord = (bool) $c->getNested("reports.discord", true);
	}

	public function isEnabled() : bool{
		return $this->enabled;
	}

	public function getDirectory() : string{
		return $this->dir;
	}

	public function recent(int $count) : array{
		return array_slice($this->index, -$count);
	}

	public function auto(string $type, string $summary, ?\Throwable $e, array $fields = []) : ?int{
		if(!$this->enabled || !$this->auto){
			return null;
		}
		$key = $type . "|" . $summary;
		$now = time();
		if(isset($this->autoSeen[$key]) && $now - $this->autoSeen[$key][0] < $this->autoCooldown){
			return $this->autoSeen[$key][1];
		}
		$id = $this->create($type, $summary, $e, $fields, null, "");
		$this->autoSeen[$key] = [$now, $id];
		if(count($this->autoSeen) > 500){
			$this->autoSeen = [$key => [$now, $id]];
		}
		return $id;
	}

	public function bug(CommandSender $sender, string $message) : ?int{
		if(!$this->enabled){
			return null;
		}
		$name = strtolower($sender->getName());
		$now = time();
		if(!$sender->hasPermission("atom.command") && isset($this->lastBug[$name]) && $now - $this->lastBug[$name] < $this->cooldown){
			return -($this->cooldown - ($now - $this->lastBug[$name]));
		}
		$this->lastBug[$name] = $now;
		$summary = mb_strlen($message) > 120 ? mb_substr($message, 0, 117) . "..." : $message;
		$id = $this->create("bug", $summary, null, [], $sender, $message);
		$line = $this->atom->msgOr("report-staff", AtomLang::isPl()
			? "%prefix%§e{player} §7zglosil blad §8(#{id})§7: §f{message}"
			: "%prefix%§e{player} §7reported a bug §8(#{id})§7: §f{message}", [
			"{player}" => $sender->getName(),
			"{id}" => (string) $id,
			"{message}" => $summary,
		]);
		$this->atom->getLogger()->info($line);
		foreach($this->server->getOnlinePlayers() as $player){
			if($player !== $sender && $player->hasPermission("atom.command")){
				$player->sendMessage($line);
			}
		}
		return $id;
	}

	private function create(string $type, string $summary, ?\Throwable $e, array $fields, ?CommandSender $reporter, string $message) : int{
		$id = $this->nextId++;
		$summary = TextFormat::clean($summary);
		$lines = [
			"Atom-MP report #" . $id,
			"Type: " . $type,
			"Date: " . date("Y-m-d H:i:s"),
			"Summary: " . $summary,
		];
		if($reporter !== null){
			$who = $reporter->getName();
			if($reporter instanceof Player){
				$pos = $reporter->getPosition();
				$ping = $reporter->getNetworkSession()->getPing();
				$who .= " (" . $pos->getWorld()->getFolderName() . " " . (int) $pos->x . " " . (int) $pos->y . " " . (int) $pos->z . ", ping " . ($ping ?? "-") . "ms)";
			}
			$lines[] = "Reporter: " . $who;
		}
		foreach($fields as $k => $v){
			$lines[] = $k . ": " . TextFormat::clean((string) $v);
		}
		if($message !== ""){
			$lines[] = "";
			$lines[] = "Message:";
			$lines[] = TextFormat::clean($message);
		}
		$lines[] = "";
		$lines[] = "--- Server ---";
		$lines[] = "Atom-MP " . AtomGuard::VERSION . " (base Axolotl-PM " . VersionInfo::BASE_VERSION . ", MCBE " . ProtocolInfo::MINECRAFT_VERSION_NETWORK . ")";
		$lines[] = "PHP " . PHP_VERSION . ", " . php_uname("s") . " " . php_uname("r");
		$lines[] = "TPS " . number_format($this->server->getTicksPerSecondAverage(), 2) . ", load " . number_format($this->server->getTickUsageAverage(), 1) . "%";
		$lines[] = "Players " . count($this->server->getOnlinePlayers()) . "/" . $this->server->getMaxPlayers();
		$lines[] = "Uptime " . (int) round(microtime(true) - $this->server->getStartTime()) . "s";
		$lines[] = "Proxy " . ($this->atom->getProxy()->isEnabled() ? "on" : "off");
		$lines[] = "";
		$lines[] = "--- Plugins ---";
		foreach($this->server->getPluginManager()->getPlugins() as $plugin){
			$lines[] = $plugin->getName() . " v" . $plugin->getDescription()->getVersion() . ($plugin->isEnabled() ? "" : " (disabled)");
		}
		if($e !== null){
			$lines[] = "";
			$lines[] = "--- Error ---";
			for($t = $e, $depth = 0; $t !== null && $depth < 5; $t = $t->getPrevious(), ++$depth){
				if($depth > 0){
					$lines[] = "";
					$lines[] = "Previous:";
				}
				foreach(Utils::printableExceptionInfo($t) as $l){
					$lines[] = TextFormat::clean($l);
				}
			}
		}
		$file = $id . "-" . $type . ".txt";
		@file_put_contents($this->dir . $file, implode("\n", $lines) . "\n");
		$this->index[] = ["id" => $id, "type" => $type, "time" => time(), "summary" => $summary, "by" => $reporter?->getName() ?? "", "file" => $file];
		$this->cleanup();
		@file_put_contents($this->dir . "index.json", json_encode($this->index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
		$this->sendDiscord($id, $type, $summary, $reporter?->getName() ?? "", $fields);
		return $id;
	}

	private function cleanup() : void{
		if(count($this->index) <= $this->maxFiles){
			return;
		}
		$remove = array_slice($this->index, 0, count($this->index) - $this->maxFiles);
		$this->index = array_slice($this->index, count($this->index) - $this->maxFiles);
		foreach($remove as $row){
			if(isset($row["file"])){
				@unlink($this->dir . $row["file"]);
			}
		}
	}

	private function sendDiscord(int $id, string $type, string $summary, string $by, array $fields) : void{
		$cfg = $this->atom->getConfig();
		$url = trim((string) $cfg->getNested("discord.url", ""));
		if(!$this->discord || !(bool) $cfg->getNested("discord.enabled", false) || $url === ""){
			return;
		}
		$embedFields = [["name" => AtomLang::isPl() ? "Typ" : "Type", "value" => $type, "inline" => true]];
		if($by !== ""){
			$embedFields[] = ["name" => AtomLang::isPl() ? "Zglaszajacy" : "Reporter", "value" => $by, "inline" => true];
		}
		foreach($fields as $k => $v){
			$embedFields[] = ["name" => (string) $k, "value" => "`" . mb_substr(TextFormat::clean((string) $v), 0, 200) . "`", "inline" => true];
		}
		$payload = json_encode([
			"username" => "Atom-MP",
			"embeds" => [[
				"title" => (AtomLang::isPl() ? "Atom-MP - raport #" : "Atom-MP - report #") . $id,
				"description" => mb_substr($summary, 0, 1000),
				"color" => hexdec(ltrim((string) $cfg->getNested("discord.color", "8B00FF"), "#")),
				"fields" => $embedFields,
				"footer" => ["text" => (string) $cfg->getNested("discord.server", "")],
				"timestamp" => date("c"),
			]],
		]);
		if($payload !== false){
			$this->server->getAsyncPool()->submitTask(new DiscordTask($url, $payload));
		}
	}
}
