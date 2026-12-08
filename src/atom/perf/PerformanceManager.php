<?php

declare(strict_types=1);

namespace pocketmine\atom\perf;

use pocketmine\atom\AtomLang;
use pocketmine\Server;
use pocketmine\world\World;
use pocketmine\YmlServerProperties as Yml;
use function max;
use function number_format;

final class PerformanceManager{
	private const CHECK_TICKS = 100;

	private \Logger $logger;
	private LoadController $controller;
	private bool $viewEnabled;
	private bool $tickEnabled;
	private int $minView;
	private int $minTick;
	private int $viewCap = PHP_INT_MAX;
	/** @phpstan-var \WeakMap<World, int> */
	private \WeakMap $baseTickRadius;

	public function __construct(private Server $server){
		$this->logger = new \PrefixedLogger($server->getLogger(), "Atom Performance");
		$cfg = $server->getConfigGroup();
		$enabled = $cfg->getPropertyBool(Yml::PERFORMANCE_ENABLED, true);
		$this->viewEnabled = $enabled && $cfg->getPropertyBool(Yml::PERFORMANCE_DYNAMIC_VIEW_DISTANCE_ENABLED, true);
		$this->tickEnabled = $enabled && $cfg->getPropertyBool(Yml::PERFORMANCE_DYNAMIC_TICK_RADIUS_ENABLED, true);
		$this->minView = max(2, $cfg->getPropertyInt(Yml::PERFORMANCE_DYNAMIC_VIEW_DISTANCE_MIN_DISTANCE, 6));
		$this->minTick = max(0, $cfg->getPropertyInt(Yml::PERFORMANCE_DYNAMIC_TICK_RADIUS_MIN_RADIUS, 1));
		$low = (float) $cfg->getProperty(Yml::PERFORMANCE_TPS_LOW, 18.0);
		$high = (float) $cfg->getProperty(Yml::PERFORMANCE_TPS_HIGH, 19.5);
		$this->controller = new LoadController($low, max($low, $high));
		$this->baseTickRadius = new \WeakMap();
	}

	public function isActive() : bool{
		return $this->viewEnabled || $this->tickEnabled;
	}

	public function getLevel() : int{
		return $this->controller->getLevel();
	}

	public function getViewDistanceCap() : int{
		return $this->viewCap;
	}

	public function tick(int $tick) : void{
		if(!$this->isActive() || $tick % self::CHECK_TICKS !== 0){
			return;
		}
		$tps = $this->server->getTicksPerSecondAverage();
		$changed = $this->controller->update($tps);
		$this->apply($changed, $tps);
	}

	private function apply(bool $changed, float $tps) : void{
		$oldCap = $this->viewCap;
		$level = $this->controller->getLevel();
		$this->viewCap = $this->viewEnabled && $level > 0 ? $this->controller->viewDistance($this->server->getViewDistance(), $this->minView) : PHP_INT_MAX;

		$radiusChanged = false;
		foreach($this->server->getWorldManager()->getWorlds() as $world){
			if(!isset($this->baseTickRadius[$world])){
				$this->baseTickRadius[$world] = $world->getChunkTickRadius();
			}
			$target = $this->tickEnabled ? $this->controller->tickRadius($this->baseTickRadius[$world], $this->minTick) : $this->baseTickRadius[$world];
			if($world->getChunkTickRadius() !== $target){
				$world->setChunkTickRadius($target);
				$radiusChanged = true;
			}
		}

		if($oldCap !== $this->viewCap || $radiusChanged){
			foreach($this->server->getOnlinePlayers() as $player){
				if($player->isConnected() && $player->getRequestedViewDistance() > 0){
					$player->setViewDistance($player->getRequestedViewDistance());
				}
			}
		}

		if($changed){
			$view = $this->viewCap === PHP_INT_MAX ? $this->server->getViewDistance() : $this->viewCap;
			$tpsText = number_format($tps, 1);
			if($level > 0){
				$this->logger->info(AtomLang::isPl() ?
					"Obciazenie poziom $level (TPS $tpsText): zasieg widzenia $view, tick chunkow zmniejszony" :
					"Load level $level (TPS $tpsText): view distance $view, chunk ticking reduced");
			}else{
				$this->logger->info(AtomLang::isPl() ?
					"TPS w normie ($tpsText): przywrocono pelne ustawienia" :
					"TPS back to normal ($tpsText): full settings restored");
			}
		}
	}
}
