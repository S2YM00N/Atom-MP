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
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\permission\DefaultPermissionNames;
use pocketmine\plugin\Plugin;
use pocketmine\utils\TextFormat;
use pocketmine\utils\Utils;
use pocketmine\VersionInfo;
use function count;
use function implode;
use function sprintf;
use function stripos;
use function strtolower;
use function substr;
use const PHP_VERSION;

class VersionCommand extends VanillaCommand{

	public function __construct(){
		parent::__construct(
			"version",
			KnownTranslationFactory::pocketmine_command_version_description(),
			KnownTranslationFactory::pocketmine_command_version_usage(),
			["ver", "about"]
		);
		$this->setPermission(DefaultPermissionNames::COMMAND_VERSION);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(count($args) === 0){
			$atom = \pocketmine\atom\AtomGuard::getInstance();
			$jit = Utils::getOpcacheJitMode();
			$jitText = $jit === null ? AtomLang::t("jit_no") : ($jit !== 0 ? AtomLang::t("jit_on") . " §8(CRTO: $jit)" : AtomLang::t("jit_off"));
			$lines = [
				Style::LINE,
				Style::header(AtomLang::t("ver_title")),
				Style::row(AtomLang::t("ver_engine"), "§3Atom-MP §f" . \pocketmine\atom\AtomGuard::VERSION),
				Style::row(AtomLang::t("ver_base"), "Axolotl-PM " . VersionInfo::VERSION()->getFullVersion() . " §8(" . substr(VersionInfo::GIT_HASH(), 0, 8) . ")"),
				Style::row(AtomLang::t("ver_mc"), "v" . ProtocolInfo::MINECRAFT_VERSION_NETWORK . " §8(" . AtomLang::t("protocol") . " " . ProtocolInfo::CURRENT_PROTOCOL . ")"),
				Style::row(AtomLang::t("ver_php"), PHP_VERSION . " §8| §7JIT: " . $jitText),
				Style::row(AtomLang::t("ver_os"), Utils::getOS()),
				Style::row(AtomLang::t("ver_anticrash"), $atom !== null ? Style::bool($atom->isEnabled(), AtomLang::t("on"), AtomLang::t("off")) . " §8(" . count($atom->getAllChecks()) . " " . AtomLang::t("row_checks") . ($atom->getRawCheck() !== null ? " + raw" : "") . ")" : Style::bool(false, AtomLang::t("on"), AtomLang::t("off"))),
				Style::row(AtomLang::t("ver_plugins"), (string) count($sender->getServer()->getPluginManager()->getPlugins())),
				" §8» " . AtomLang::t("ver_useplugin", $commandLabel),
				"§3§lAtom-MP§r §7" . AtomLang::t("author") . ": §b§lLeaventi§r §7& §b§lLionSquad§r",
				"§7" . AtomLang::t("version_label") . "§8: §b" . \pocketmine\atom\AtomGuard::VERSION,
				Style::LINE,
			];
			foreach($lines as $l){
				$sender->sendMessage($l);
			}
		}else{
			$pluginName = implode(" ", $args);
			$exactPlugin = $sender->getServer()->getPluginManager()->getPlugin($pluginName);

			if($exactPlugin instanceof Plugin){
				$this->describeToSender($exactPlugin, $sender);

				return true;
			}

			$found = false;
			$pluginName = strtolower($pluginName);
			foreach($sender->getServer()->getPluginManager()->getPlugins() as $plugin){
				if(stripos($plugin->getName(), $pluginName) !== false){
					$this->describeToSender($plugin, $sender);
					$found = true;
				}
			}

			if(!$found){
				$sender->sendMessage(Style::header(AtomLang::t("ver_noplugin", implode(" ", $args))));
			}
		}

		return true;
	}

	private function describeToSender(Plugin $plugin, CommandSender $sender) : void{
		$desc = $plugin->getDescription();
		$lines = [
			Style::LINE,
			Style::header(AtomLang::t("ver_plugin_title", $desc->getName())),
			Style::row(AtomLang::t("version_label"), $desc->getVersion()),
			Style::row(AtomLang::t("ver_status"), Style::bool($plugin->isEnabled(), AtomLang::t("plug_on"), AtomLang::t("plug_off"))),
		];
		if($desc->getDescription() !== ""){
			$lines[] = Style::row(AtomLang::t("ver_desc"), $desc->getDescription());
		}
		if($desc->getWebsite() !== ""){
			$lines[] = Style::row(AtomLang::t("ver_website"), $desc->getWebsite());
		}
		if(count($authors = $desc->getAuthors()) > 0){
			$lines[] = Style::row(count($authors) === 1 ? AtomLang::t("ver_author") : AtomLang::t("ver_authors"), implode(", ", $authors));
		}
		$lines[] = Style::LINE;
		foreach($lines as $l){
			$sender->sendMessage($l);
		}
	}
}
