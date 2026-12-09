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

namespace pocketmine\data\bedrock\block\convert;

use pocketmine\block\Block;
use pocketmine\data\bedrock\block\convert\property\Property;
use pocketmine\data\bedrock\block\convert\property\StringProperty;

final class FlattenedIdModel{
	private array $idComponents = [];

	private array $properties = [];

	private function __construct(
		private Block $block
	){}

	public static function create(Block $block) : self{
		$result = new self($block);
		return $result;
	}

	public function getBlock() : Block{ return $this->block; }

	public function getIdComponents() : array{ return $this->idComponents; }

	public function getProperties() : array{ return $this->properties; }

	public function idComponents(array $components) : self{
		$this->idComponents = $components;
		return $this;
	}

	public function properties(array $properties) : self{
		$this->properties = $properties;
		return $this;
	}
}
