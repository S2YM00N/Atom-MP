<?php
declare(strict_types=1);namespace pocketmine\atom\task;use pocketmine\scheduler\AsyncTask;use pocketmine\utils\Internet;final class DiscordTask extends AsyncTask{public function __construct(private string$url,private string$payload){}public function onRun():void{Internet::postURL($this->url,$this->payload,10,["Content-Type: application/json"]);}}
