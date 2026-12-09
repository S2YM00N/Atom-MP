<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\command\defaults;

use pocketmine\atom\AtomLang;
use pocketmine\atom\Style;
use pocketmine\command\CommandSender;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\permission\DefaultPermissionNames;
use pocketmine\plugin\Plugin;
use function array_chunk;
use function count;
use function implode;
use function strcasecmp;
use function usort;

class PluginsCommand extends VanillaCommand{

	public function __construct(){
		parent::__construct(
			"plugins",
			KnownTranslationFactory::pocketmine_command_plugins_description(),
			null,
			["pl"]
		);
		$this->setPermission(DefaultPermissionNames::COMMAND_PLUGINS);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		$plugins = $sender->getServer()->getPluginManager()->getPlugins();
		usort($plugins, fn(Plugin $a, Plugin $b) : int => strcasecmp($a->getName(), $b->getName()));

		$enabled = 0;
		$entries = [];
		foreach($plugins as $plugin){
			if($plugin->isEnabled()){
				++$enabled;
			}
			$entries[] = ($plugin->isEnabled() ? "§a" : "§c") . $plugin->getName() . " §8v" . $plugin->getDescription()->getVersion();
		}
		$disabled = count($plugins) - $enabled;
		$pl = AtomLang::isPl();

		$lines = [
			Style::LINE,
			Style::header(($pl ? "Pluginy" : "Plugins") . " §8(§f" . count($plugins) . "§8)"),
			" §8» §a" . ($pl ? "Wlaczone" : "Enabled") . ": §f$enabled §8| §c" . ($pl ? "Wylaczone" : "Disabled") . ": §f$disabled",
		];
		if(count($entries) === 0){
			$lines[] = " §8» §7" . ($pl ? "Brak pluginow" : "No plugins");
		}
		foreach(array_chunk($entries, 4) as $chunk){
			$lines[] = " §8» " . implode("§8, ", $chunk);
		}
		$lines[] = " §8» §7" . ($pl ? "Info o pluginie" : "Plugin info") . ": §b/version <plugin>";
		if($sender->hasPermission("atom.command")){
			$lines[] = " §8» §7" . ($pl ? "Wlacz / wylacz" : "Enable / disable") . ": §b/atom load §8/ §bunload <plugin>";
		}
		$lines[] = Style::LINE;

		foreach($lines as $line){
			$sender->sendMessage($line);
		}
		return true;
	}
}
