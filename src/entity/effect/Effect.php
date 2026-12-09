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

namespace pocketmine\entity\effect;

use pocketmine\color\Color;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\lang\Translatable;
use pocketmine\utils\NotCloneable;
use pocketmine\utils\NotSerializable;

class Effect{
	use NotCloneable;
	use NotSerializable;

	public function __construct(
		protected Translatable|string $name,
		protected Color $color,
		protected bool $bad = false,
		private int $defaultDuration = 600,
		protected bool $hasBubbles = true
	){}

	public function getName() : Translatable|string{
		return $this->name;
	}

	public function getColor() : Color{
		return $this->color;
	}

	public function isBad() : bool{
		return $this->bad;
	}

	public function getDefaultDuration() : int{
		return $this->defaultDuration;
	}

	public function hasBubbles() : bool{
		return $this->hasBubbles;
	}

	public function canTick(EffectInstance $instance) : bool{
		$interval = $this->getApplyInterval($instance);
		return $interval > 0 && $instance->getDuration() % $interval === 0;
	}

	public function getApplyInterval(EffectInstance $instance) : int{
		return 0;
	}

	public function applyEffect(Living $entity, EffectInstance $instance, float $potency = 1.0, ?Entity $source = null) : void{
	}

	public function add(Living $entity, EffectInstance $instance) : void{
	}

	public function remove(Living $entity, EffectInstance $instance) : void{
	}
}
