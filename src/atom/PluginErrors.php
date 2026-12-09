<?php

declare(strict_types=1);

namespace pocketmine\atom;

use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginBase;
use pocketmine\Server;
use pocketmine\utils\Config;
use pocketmine\utils\TextFormat;
use function count;
use function get_class;
use function is_file;
use function max;
use function mb_strlen;
use function mb_substr;
use function preg_replace;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strrpos;
use function substr;
use function time;
use function trim;

final class PluginErrors{

	private bool $enabled = true;
	private bool $catch = true;
	private bool $console = true;
	private bool $players = true;
	private int $cooldown = 60;
	private array $roots = [];
	private int $rootsFor = -1;
	private array $seen = [];
	private int $total = 0;

	public function __construct(private AtomGuard $atom, private Server $server){}

	public function load(Config $c) : void{
		$this->enabled = (bool) $c->getNested("plugin-errors.enabled", true);
		$this->catch = (bool) $c->getNested("plugin-errors.catch", true);
		$this->console = (bool) $c->getNested("plugin-errors.notify-console", true);
		$this->players = (bool) $c->getNested("plugin-errors.notify-players", true);
		$this->cooldown = max(0, (int) $c->getNested("plugin-errors.cooldown", 60));
	}

	public function catches() : bool{
		return $this->atom->isEnabled() && $this->enabled && $this->catch;
	}

	public function getTotal() : int{
		return $this->total;
	}

	private function rootsMap() : array{
		$plugins = $this->server->getPluginManager()->getPlugins();
		if(count($plugins) === $this->rootsFor){
			return $this->roots;
		}
		$roots = [];
		foreach($plugins as $plugin){
			$root = self::pluginRoot($plugin);
			if($root !== null){
				$roots[$root] = $plugin->getName();
			}
		}
		$this->roots = $roots;
		$this->rootsFor = count($plugins);
		return $roots;
	}

	private static function pluginRoot(Plugin $plugin) : ?string{
		try{
			if($plugin instanceof PluginBase){
				$file = (new \ReflectionMethod($plugin, "getFile"))->invoke($plugin);
				if($file !== ""){
					$file = self::norm($file);
					if(!is_file($file) && substr($file, -1) !== "/"){
						$file .= "/";
					}
					return $file;
				}
			}
			$main = (new \ReflectionClass($plugin))->getFileName();
			if($main === false){
				return null;
			}
			$main = self::norm($main);
			$pos = strrpos($main, "/src/");
			return $pos === false ? $main : substr($main, 0, $pos + 1);
		}catch(\Throwable){
			return null;
		}
	}

	private static function norm(string $path) : string{
		return str_replace("\\", "/", $path);
	}

	public function locate(\Throwable $e) : ?array{
		$roots = $this->rootsMap();
		if($roots === []){
			return null;
		}
		for($t = $e; $t !== null; $t = $t->getPrevious()){
			$frames = [["file" => $t->getFile(), "line" => $t->getLine()]];
			foreach($t->getTrace() as $frame){
				if(isset($frame["file"])){
					$frames[] = ["file" => $frame["file"], "line" => $frame["line"] ?? 0];
				}
			}
			foreach($frames as $frame){
				$file = self::norm((string) $frame["file"]);
				foreach($roots as $root => $name){
					if($file === $root || str_starts_with($file, $root)){
						$rel = $file === $root ? self::baseName($file) : substr($file, strlen($root));
						return [$name, $rel . ":" . $frame["line"]];
					}
				}
			}
		}
		return null;
	}

	private static function baseName(string $file) : string{
		$pos = strrpos($file, "/");
		return $pos === false ? $file : substr($file, $pos + 1);
	}

	public static function describe(\Throwable $e) : string{
		$class = get_class($e);
		$pos = strrpos($class, "\\");
		$short = $pos === false ? $class : substr($class, $pos + 1);
		$msg = trim(preg_replace('/\s+/', " ", TextFormat::clean($e->getMessage())) ?? "");
		if(mb_strlen($msg) > 160){
			$msg = mb_substr($msg, 0, 157) . "...";
		}
		return $msg === "" ? $short : $short . ": " . $msg;
	}

	public function report(?string $plugin, \Throwable $e, string $context) : ?string{
		if(!$this->enabled || !$this->atom->isEnabled()){
			return null;
		}
		$where = $this->locate($e);
		if($where !== null){
			$plugin = $where[0];
		}
		if($plugin === null || $plugin === ""){
			return null;
		}
		$location = $where[1] ?? (self::baseName(self::norm($e->getFile())) . ":" . $e->getLine());
		$cause = $context === "" ? $location : $context . " §8(" . $location . ")";
		++$this->total;

		$key = $plugin . "|" . get_class($e) . "|" . $location;
		$now = time();
		$entry = $this->seen[$key] ?? null;
		if($entry !== null && $now - $entry[0] < $this->cooldown){
			$this->seen[$key][1]++;
			return null;
		}
		$repeats = $entry !== null ? $entry[1] : 0;
		$this->seen[$key] = [$now, 0];
		if(count($this->seen) > 500){
			$this->seen = [$key => [$now, 0]];
		}

		$reportId = $this->atom->getReports()->auto("plugin-error", $plugin . ": " . self::describe($e), $e, [
			"Plugin" => $plugin,
			"Context" => $context === "" ? "-" : TextFormat::clean($context),
			"Location" => $location,
		]);

		$default = AtomLang::isPl()
			? "%prefix%§cPlugin §f{plugin} §cwyrzuca blad: §f{error} §cspowodowany §f{cause}"
			: "%prefix%§cPlugin §f{plugin} §cthrew an error: §f{error} §ccaused by §f{cause}";
		$line = $this->atom->msgOr("plugin-error", $default, [
			"{plugin}" => $plugin,
			"{error}" => self::describe($e),
			"{cause}" => $cause,
		]);
		if($repeats > 0){
			$line .= " §8(" . (AtomLang::isPl() ? "+" . $repeats . " powtorzen" : "+" . $repeats . " repeats") . ")";
		}
		if($reportId !== null){
			$line .= " §8[" . (AtomLang::isPl() ? "raport" : "report") . " #" . $reportId . "]";
		}
		if($this->console){
			$this->atom->getLogger()->warning($line);
		}
		if($this->players){
			foreach($this->server->getOnlinePlayers() as $player){
				if($player->hasPermission("atom.command")){
					$player->sendMessage($line);
				}
			}
		}
		return $plugin;
	}
}
