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

namespace pocketmine\world\format\io;

use pocketmine\math\Vector3;

interface WorldData{
	public function save() : void;

	public function getName() : string;

	public function setName(string $value) : void;

	public function getGenerator() : string;

	public function getGeneratorOptions() : string;

	public function getSeed() : int;

	public function getTime() : int;

	public function setTime(int $value) : void;

	public function getSpawn() : Vector3;

	public function setSpawn(Vector3 $pos) : void;

	public function getDifficulty() : int;

	public function setDifficulty(int $difficulty) : void;

	public function getRainTime() : int;

	public function setRainTime(int $ticks) : void;

	public function getRainLevel() : float;

	public function setRainLevel(float $level) : void;

	public function getLightningTime() : int;

	public function setLightningTime(int $ticks) : void;

	public function getLightningLevel() : float;

	public function setLightningLevel(float $level) : void;
}
