<?php

declare(strict_types=1);

namespace pocketmine\atom\perf;

use pocketmine\timings\TimingsHandler;
use pocketmine\timings\TimingsRecord;
use pocketmine\utils\Config;
use function array_slice;
use function max;
use function min;
use function usort;

/**
 * Lightweight lag profiler built on top of the core Timings system. When enabled it turns Timings
 * collection on and exposes, on demand, the handlers (plugins, scheduled tasks, world/entity ticks,
 * ...) that caused the heaviest single-tick spikes - i.e. what is actually responsible for lag.
 */
final class LagProfiler{

	private bool $enabled = false;
	private int $entries = 8;

	public function load(Config $c) : void{
		$this->enabled = (bool) $c->getNested("performance.profiler.enabled", true);
		$this->entries = max(3, min(20, (int) $c->getNested("performance.profiler.entries", 8)));
		if($this->enabled && !TimingsHandler::isEnabled()){
			TimingsHandler::setEnabled(true);
		}
	}

	public function isEnabled() : bool{
		return $this->enabled && TimingsHandler::isEnabled();
	}

	public function reset() : void{
		TimingsRecord::reset();
	}

	/**
	 * Returns the heaviest timing handlers, sorted by worst single-tick time (peak), descending.
	 *
	 * @return list<array{name: string, group: string, peak: float, avg: float, count: int}>
	 */
	public function top() : array{
		$rows = [];
		foreach(TimingsRecord::getAll() as $record){
			$count = $record->getCount();
			if($count <= 0){
				continue;
			}
			$ticks = $record->getTicksActive();
			$rows[] = [
				"name" => $record->getName(),
				"group" => $record->getGroup(),
				"peak" => $record->getPeakTime() / 1_000_000.0,
				"avg" => $ticks > 0 ? ($record->getTotalTime() / $ticks) / 1_000_000.0 : 0.0,
				"count" => $count
			];
		}
		usort($rows, fn(array $a, array $b) => $b["peak"] <=> $a["peak"]);
		return array_slice($rows, 0, $this->entries);
	}
}
