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

namespace pocketmine\network\mcpe\nethernet;

use pocketmine\nethernet\protocol\ErrorCode;

final class NetherNetNegotiation{
	private array $onAnswer = [];

	private array $onFailure = [];

	private ?string $answer = null;

	private ErrorCode $failureCode = ErrorCode::NONE;

	private ?string $failureReason = null;

	private bool $finished = false;

	private bool $cancelled = false;

	public function __construct(
		private string $networkId,
		private ?string $clientAddress,
		private \Closure $onCancel
	){}

	public function getNetworkId() : string{ return $this->networkId; }

	public function getClientAddress() : ?string{ return $this->clientAddress; }

	public function onCompletion(\Closure $onAnswer, \Closure $onFailure) : void{
		if($this->cancelled){
			return;
		}
		if($this->answer !== null){
			$onAnswer($this->answer);
			return;
		}
		if($this->failureReason !== null){
			$onFailure($this->failureCode, $this->failureReason);
			return;
		}

		$this->onAnswer[] = $onAnswer;
		$this->onFailure[] = $onFailure;
	}

	public function isFinished() : bool{ return $this->finished; }

	public function getAnswer() : ?string{ return $this->answer; }

	public function getFailureCode() : ErrorCode{ return $this->failureCode; }

	public function getFailureReason() : ?string{ return $this->failureReason; }

	public function isCancelled() : bool{ return $this->cancelled; }

	public function cancel() : void{
		if($this->finished){
			return;
		}
		$this->finished = true;
		$this->cancelled = true;
		$this->onAnswer = [];
		$this->onFailure = [];

		($this->onCancel)();
	}

	public function resolve(string $answer) : void{
		if($this->finished){
			return;
		}
		$this->finished = true;
		$this->answer = $answer;

		$callbacks = $this->onAnswer;
		$this->onAnswer = [];
		$this->onFailure = [];
		foreach($callbacks as $callback){
			$callback($answer);
		}
	}

	public function fail(ErrorCode $code, string $reason) : void{
		if($this->finished){
			return;
		}
		$this->finished = true;
		$this->failureCode = $code;
		$this->failureReason = $reason;

		$callbacks = $this->onFailure;
		$this->onAnswer = [];
		$this->onFailure = [];
		foreach($callbacks as $callback){
			$callback($code, $reason);
		}
	}
}
