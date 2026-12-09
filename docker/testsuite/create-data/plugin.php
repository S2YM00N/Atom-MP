<?php

class DataTest extends \pocketmine\plugin\PluginBase {
	public function onEnable() : void {
		file_put_contents($this->getDataFolder() . "/create-data", "successful");
	}
}
