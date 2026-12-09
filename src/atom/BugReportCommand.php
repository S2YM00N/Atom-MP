<?php

declare(strict_types=1);

namespace pocketmine\atom;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use function implode;
use function mb_strlen;
use function mb_substr;
use function trim;

final class BugReportCommand extends Command{

	public function __construct(){
		parent::__construct(
			"bugreport",
			AtomLang::isPl() ? "Zglos blad serwera" : "Report a server bug",
			AtomLang::isPl() ? "/bugreport <opis bledu>" : "/bugreport <description>",
			["bug"]
		);
		$this->setPermission("atom.report");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		$atom = AtomGuard::getInstance();
		if($atom === null){
			return true;
		}
		$reports = $atom->getReports();
		if(!$reports->isEnabled()){
			$sender->sendMessage($atom->msgOr("report-disabled", AtomLang::isPl() ? "%prefix%§cZglaszanie bledow jest wylaczone." : "%prefix%§cBug reports are disabled."));
			return true;
		}
		$message = trim(implode(" ", $args));
		if(mb_strlen($message) < 5){
			$sender->sendMessage($atom->msgOr("report-usage", AtomLang::isPl() ? "%prefix%§7Uzycie: §b/{label} <opis bledu>" : "%prefix%§7Usage: §b/{label} <description>", ["{label}" => $commandLabel]));
			return true;
		}
		if(mb_strlen($message) > 1000){
			$message = mb_substr($message, 0, 1000);
		}
		$id = $reports->bug($sender, $message);
		if($id === null){
			return true;
		}
		if($id < 0){
			$sender->sendMessage($atom->msgOr("report-cooldown", AtomLang::isPl() ? "%prefix%§cMozesz wyslac kolejne zgloszenie za §f{seconds}s§c." : "%prefix%§cYou can send another report in §f{seconds}s§c.", ["{seconds}" => (string) -$id]));
			return true;
		}
		$sender->sendMessage($atom->msgOr("report-sent", AtomLang::isPl() ? "%prefix%§aDziekujemy! Zgloszenie §f#{id} §azostalo wyslane do administracji." : "%prefix%§aThank you! Report §f#{id} §awas sent to the staff.", ["{id}" => (string) $id]));
		return true;
	}
}
