<?php

declare(strict_types=1);

namespace pocketmine\atom;

use pocketmine\command\CommandSender;
use pocketmine\plugin\PharPluginLoader;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginDescription;
use pocketmine\plugin\PluginLoader;
use pocketmine\plugin\ScriptPluginLoader;
use pocketmine\Server;
use function array_values;
use function count;
use function implode;
use function in_array;
use function is_dir;
use function is_file;
use function pathinfo;
use function scandir;
use function strcasecmp;
use const DIRECTORY_SEPARATOR;
use const PATHINFO_FILENAME;

final class PluginControl{

	public static function handle(CommandSender $sender, string $action, string $name, string $label) : void{
		$p = AtomGuard::getInstance()?->msg("prefix") ?? "§3§lAtom-MP§r §8» §7";
		if($name === ""){
			$sender->sendMessage($p . "§7" . AtomLang::t("usage") . ": §b/$label $action <plugin>");
			return;
		}
		$server = $sender->getServer();
		$message = $action === "unload" ? self::unload($server, $name) : self::load($server, $name);
		$sender->sendMessage($p . $message);
	}

	private static function pl() : bool{
		return AtomLang::isPl();
	}

	private static function find(Server $server, string $name) : ?Plugin{
		$manager = $server->getPluginManager();
		$plugin = $manager->getPlugin($name);
		if($plugin !== null){
			return $plugin;
		}
		foreach($manager->getPlugins() as $candidate){
			if(strcasecmp($candidate->getName(), $name) === 0){
				return $candidate;
			}
		}
		return null;
	}

	private static function unload(Server $server, string $name) : string{
		$plugin = self::find($server, $name);
		if($plugin === null){
			return self::pl() ? "§cNie znaleziono pluginu §f$name" : "§cPlugin §f$name §cnot found";
		}
		$pluginName = $plugin->getName();
		if(!$plugin->isEnabled()){
			return self::pl() ? "§ePlugin §f$pluginName §ejest juz wylaczony" : "§ePlugin §f$pluginName §eis already disabled";
		}
		$dependents = [];
		foreach($server->getPluginManager()->getPlugins() as $other){
			if($other !== $plugin && $other->isEnabled() && in_array($pluginName, $other->getDescription()->getDepend(), true)){
				$dependents[] = $other->getName();
			}
		}
		if(count($dependents) > 0){
			$list = implode("§7, §f", $dependents);
			return self::pl() ? "§cNie mozna wylaczyc §f$pluginName§c, wymagaja go: §f$list" : "§cCannot disable §f$pluginName§c, required by: §f$list";
		}
		$server->getPluginManager()->disablePlugin($plugin);
		return self::pl() ? "§aWylaczono plugin §f$pluginName" : "§aDisabled plugin §f$pluginName";
	}

	private static function load(Server $server, string $name) : string{
		$manager = $server->getPluginManager();
		$plugin = self::find($server, $name);
		if($plugin !== null){
			$pluginName = $plugin->getName();
			if($plugin->isEnabled()){
				return self::pl() ? "§ePlugin §f$pluginName §ejest juz wlaczony" : "§ePlugin §f$pluginName §eis already enabled";
			}
			foreach($plugin->getDescription()->getDepend() as $dependency){
				$dep = $manager->getPlugin($dependency);
				if($dep === null || !$dep->isEnabled()){
					return self::pl() ? "§cNajpierw wlacz §f$dependency§c, wymaga go §f$pluginName" : "§cEnable §f$dependency §cfirst, §f$pluginName §crequires it";
				}
			}
			return $manager->enablePlugin($plugin) && $plugin->isEnabled() ?
				(self::pl() ? "§aWlaczono plugin §f$pluginName" : "§aEnabled plugin §f$pluginName") :
				(self::pl() ? "§cNie udalo sie wlaczyc §f$pluginName§c, sprawdz konsole" : "§cFailed to enable §f$pluginName§c, check the console");
		}

		$file = self::locate($server, $name);
		if($file === null){
			return self::pl() ? "§cNie znaleziono pluginu §f$name §cw folderze plugins" : "§cPlugin §f$name §cnot found in the plugins folder";
		}
		if(is_dir($file)){
			return self::pl() ? "§cPluginy w folderach mozna wczytac tylko przy starcie serwera" : "§cFolder plugins can only be loaded on server startup";
		}

		$errors = 0;
		$loaded = $manager->loadPlugins($file, $errors);
		if(count($loaded) === 0){
			return self::pl() ? "§cNie udalo sie wczytac §f$name§c, sprawdz konsole" : "§cFailed to load §f$name§c, check the console";
		}
		$enabled = [];
		foreach(array_values($loaded) as $newPlugin){
			if($manager->enablePlugin($newPlugin) && $newPlugin->isEnabled()){
				$enabled[] = $newPlugin->getDescription()->getFullName();
			}
		}
		if(count($enabled) === 0){
			return self::pl() ? "§cWczytano §f$name§c, ale nie udalo sie go wlaczyc, sprawdz konsole" : "§cLoaded §f$name§c, but failed to enable it, check the console";
		}
		$list = implode("§7, §f", $enabled);
		return self::pl() ? "§aWczytano i wlaczono §f$list" : "§aLoaded and enabled §f$list";
	}

	private static function locate(Server $server, string $name) : ?string{
		$dir = $server->getPluginPath();
		$entries = @scandir($dir);
		if($entries === false){
			return null;
		}
		/** @var PluginLoader[] $loaders */
		$loaders = [new PharPluginLoader($server->getLoader()), new ScriptPluginLoader()];
		$byFile = null;
		foreach($entries as $entry){
			if($entry === "." || $entry === ".."){
				continue;
			}
			$path = $dir . $entry;
			if(is_dir($path)){
				if(is_file($path . DIRECTORY_SEPARATOR . "plugin.yml") && strcasecmp($entry, $name) === 0){
					$byFile ??= $path;
				}
				continue;
			}
			foreach($loaders as $loader){
				if(!$loader->canLoadPlugin($path)){
					continue;
				}
				try{
					$description = $loader->getPluginDescription($path);
				}catch(\Throwable){
					$description = null;
				}
				if($description instanceof PluginDescription && strcasecmp($description->getName(), $name) === 0){
					return $path;
				}
				if(strcasecmp(pathinfo($entry, PATHINFO_FILENAME), $name) === 0){
					$byFile ??= $path;
				}
			}
		}
		return $byFile;
	}
}
