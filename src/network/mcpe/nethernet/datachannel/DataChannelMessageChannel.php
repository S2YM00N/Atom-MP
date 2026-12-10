<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\nethernet\datachannel;

use altay\datachannel\DataChannel;
use altay\datachannel\DataChannelException;
use pocketmine\nethernet\protocol\Reliability;
use pocketmine\nethernet\transport\MessageChannel;
use pocketmine\nethernet\transport\TransportException;
use function array_shift;
use function count;
use function strlen;

/**
 * Wraps an ext-datachannel DataChannel to look like the pull-based MessageChannel the
 * Axolotl-PM NetherNet server expects. ext-datachannel pushes inbound messages as Context
 * poll() events, so DataChannelPeerTransport feeds them here with enqueue() and receive()
 * drains the buffer.
 */
final class DataChannelMessageChannel implements MessageChannel{

	/** @var list<string> */
	private array $incoming = [];
	private int $incomingBytes = 0;
	private bool $closed = false;

	public function __construct(
		private readonly DataChannel $channel,
		private readonly int $maxMessageSize
	){}

	public function enqueue(string $message) : void{
		$this->incoming[] = $message;
		$this->incomingBytes += strlen($message);
	}

	public function markClosed() : void{
		$this->closed = true;
	}

	public function getLabel() : string{
		return $this->channel->getLabel();
	}

	public function getReliability() : ?Reliability{
		$channel = $this->channel;
		if($channel->getProtocol() !== "" || $channel->getMaxPacketLifeTime() !== null){
			return null;
		}
		$reliability = Reliability::fromChannelLabel($channel->getLabel());
		return match(true){
			$reliability === Reliability::RELIABLE && $channel->isOrdered() && $channel->getMaxRetransmits() === null,
			$reliability === Reliability::UNRELIABLE && !$channel->isOrdered() && $channel->getMaxRetransmits() === 0 => $reliability,
			default => null
		};
	}

	public function isOpen() : bool{
		if($this->closed){
			return false;
		}
		try{
			return $this->channel->isOpen();
		}catch(DataChannelException){
			return false;
		}
	}

	public function isClosed() : bool{
		return $this->closed || !$this->isOpen();
	}

	public function getMaxMessageSize() : int{
		return $this->maxMessageSize;
	}

	public function send(string $message) : void{
		try{
			$this->channel->send($message);
		}catch(DataChannelException $e){
			throw new TransportException($e->getMessage(), 0, $e);
		}
	}

	public function receive() : ?string{
		if(count($this->incoming) === 0){
			return null;
		}
		$message = array_shift($this->incoming);
		$this->incomingBytes -= strlen($message);
		return $message;
	}

	public function getBufferedAmount() : int{
		try{
			return $this->channel->getBufferedAmount();
		}catch(DataChannelException){
			return 0;
		}
	}

	public function getAvailableAmount() : int{
		return $this->incomingBytes;
	}

	public function getQueuedMessageCount() : int{
		return count($this->incoming);
	}

	public function close() : void{
		$this->closed = true;
		try{
			$this->channel->close();
		}catch(DataChannelException){
			//already gone, which is what was asked for
		}
	}
}
