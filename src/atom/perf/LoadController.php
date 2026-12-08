<?php

declare(strict_types=1);

namespace pocketmine\atom\perf;

use function max;
use function min;

final class LoadController{
	private int $level = 0;
	private int $healthyChecks = 0;

	public function __construct(
		private float $tpsLow = 18.0,
		private float $tpsHigh = 19.5,
		private int $maxLevel = 5,
		private int $recoverChecks = 3
	){}

	public function update(float $tps) : bool{
		if($tps < $this->tpsLow){
			$this->healthyChecks = 0;
			if($this->level < $this->maxLevel){
				++$this->level;
				return true;
			}
			return false;
		}
		if($tps >= $this->tpsHigh && $this->level > 0){
			if(++$this->healthyChecks >= $this->recoverChecks){
				$this->healthyChecks = 0;
				--$this->level;
				return true;
			}
			return false;
		}
		$this->healthyChecks = 0;
		return false;
	}

	public function getLevel() : int{
		return $this->level;
	}

	public function viewDistance(int $base, int $min, int $step = 2) : int{
		if($base <= $min){
			return $base;
		}
		return max($min, $base - $this->level * $step);
	}

	public function tickRadius(int $base, int $min) : int{
		if($base <= $min){
			return $base;
		}
		return max($min, min($base, $base - $this->level));
	}
}
