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

namespace pocketmine\event\block;

use pocketmine\block\Block;
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\item\Item;
use pocketmine\player\Player;

class BlockBreakEvent extends BlockEvent implements Cancellable{
	use CancellableTrait;

	protected array $blockDrops = [];

	public function __construct(
		protected Player $player,
		Block $block,
		protected Item $item,
		protected bool $instaBreak = false,
		array $drops = [],
		protected int $xpDrops = 0
	){
		parent::__construct($block);
		$this->setDrops($drops);
	}

	public function getPlayer() : Player{
		return $this->player;
	}

	public function getItem() : Item{
		return clone $this->item;
	}

	public function getInstaBreak() : bool{
		return $this->instaBreak;
	}

	public function setInstaBreak(bool $instaBreak) : void{
		$this->instaBreak = $instaBreak;
	}

	public function getDrops() : array{
		return $this->blockDrops;
	}

	public function setDrops(array $drops) : void{
		$this->setDropsVariadic(...$drops);
	}

	public function setDropsVariadic(Item ...$drops) : void{
		$this->blockDrops = $drops;
	}

	public function getXpDropAmount() : int{
		return $this->xpDrops;
	}

	public function setXpDropAmount(int $amount) : void{
		if($amount < 0){
			throw new \InvalidArgumentException("Amount must be at least zero");
		}
		$this->xpDrops = $amount;
	}
}
