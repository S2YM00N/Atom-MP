<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\nethernet\datachannel;

use altay\datachannel\Context;
use altay\datachannel\DataChannel;
use altay\datachannel\DataChannelException;
use altay\datachannel\PeerConnection;
use pocketmine\nethernet\transport\PeerTransport;
use pocketmine\nethernet\transport\TransportException;
use pocketmine\nethernet\transport\TransportState;
use pocketmine\nethernet\utils\InternetAddress;
use function is_array;
use function is_string;

/**
 * Drives one ext-datachannel PeerConnection through the poll-based PeerTransport contract.
 * Local candidates, inbound data channels and messages arrive via the shared
 * DataChannelContext (handleEvent); the getter methods pump the context first so callers
 * always see the latest state.
 */
final class DataChannelPeerTransport implements PeerTransport{

	private readonly int $peerId;

	/** @var list<string> */
	private array $localCandidates = [];
	/** @var list<DataChannelMessageChannel> */
	private array $newChannels = [];
	/** @var array<int, DataChannelMessageChannel> channel id => channel */
	private array $channels = [];

	private bool $gatheringComplete = false;
	private ?int $lastState = null;
	private ?string $localDescription = null;
	private bool $closed = false;
	private bool $lostConnectivity = false;
	private ?InternetAddress $remoteAddress = null;
	private int $bytesReceived = 0;

	public function __construct(
		private readonly DataChannelContext $context,
		private readonly PeerConnection $connection,
		private readonly int $maxMessageSize
	){
		$this->peerId = $this->connection->getId();
	}

	public function getPeerId() : int{
		return $this->peerId;
	}

	/**
	 * Called by DataChannelContext::pump() for every event that belongs to this peer.
	 */
	public function handleEvent(int $type, int $channelId, mixed $value, mixed $extra) : void{
		switch($type){
			case Context::EVENT_STATE:
				$this->lastState = (int) $value;
				break;
			case Context::EVENT_GATHERING_STATE:
				if((int) $value === PeerConnection::GATHERING_COMPLETE){
					$this->gatheringComplete = true;
				}
				break;
			case Context::EVENT_LOCAL_DESCRIPTION:
				$this->localDescription = (string) $value;
				break;
			case Context::EVENT_LOCAL_CANDIDATE:
				$this->localCandidates[] = (string) $value;
				break;
			case Context::EVENT_DATA_CHANNEL:
				if($value instanceof DataChannel){
					$channel = new DataChannelMessageChannel($value, $this->maxMessageSize);
					$this->channels[$channelId] = $channel;
					$this->newChannels[] = $channel;
				}
				break;
			case Context::EVENT_MESSAGE:
				$channel = $this->channels[$channelId] ?? null;
				if($channel !== null){
					$message = (string) $value;
					$this->bytesReceived += strlen($message);
					$channel->enqueue($message);
				}
				break;
			case Context::EVENT_CHANNEL_CLOSED:
			case Context::EVENT_CHANNEL_ERROR:
				$this->channels[$channelId]?->markClosed();
				break;
		}
	}

	public function setRemoteOffer(string $sdp) : void{
		try{
			$this->connection->setRemoteDescription($sdp, "offer");
		}catch(DataChannelException $e){
			throw new TransportException($e->getMessage(), 0, $e);
		}
	}

	public function getLocalDescription() : ?string{
		$this->context->pump();
		if($this->localDescription !== null){
			return $this->localDescription;
		}
		try{
			return $this->connection->getLocalDescription();
		}catch(DataChannelException $e){
			throw new TransportException($e->getMessage(), 0, $e);
		}
	}

	public function isGatheringComplete() : bool{
		$this->context->pump();
		return $this->gatheringComplete;
	}

	public function addRemoteCandidate(string $candidate) : void{
		try{
			$this->connection->addRemoteCandidate($candidate, "0");
		}catch(DataChannelException $e){
			throw new TransportException($e->getMessage(), 0, $e);
		}
	}

	public function pollLocalCandidates() : array{
		$this->context->pump();
		$candidates = $this->localCandidates;
		$this->localCandidates = [];
		return $candidates;
	}

	public function pollChannels() : array{
		$this->context->pump();
		$channels = $this->newChannels;
		$this->newChannels = [];
		return $channels;
	}

	public function getState() : TransportState{
		if($this->closed){
			return TransportState::CLOSED;
		}
		$this->context->pump();
		$state = $this->lastState;
		if($state === null){
			try{
				$state = $this->connection->getState();
			}catch(DataChannelException){
				return TransportState::CLOSED;
			}
		}
		return match($state){
			PeerConnection::STATE_CONNECTED => TransportState::CONNECTED,
			PeerConnection::STATE_FAILED => TransportState::FAILED,
			PeerConnection::STATE_CLOSED => TransportState::CLOSED,
			default => TransportState::CONNECTING
		};
	}

	public function hasLostConnectivity() : bool{
		if($this->closed){
			return $this->lostConnectivity;
		}
		return $this->getState() === TransportState::FAILED;
	}

	public function getRemoteAddress() : ?InternetAddress{
		if(!$this->closed){
			try{
				$pair = $this->connection->getSelectedCandidatePair();
			}catch(DataChannelException){
				$pair = null;
			}
			$address = self::extractRemoteAddress($pair);
			if($address !== null){
				$this->remoteAddress = InternetAddress::parse($address) ?? $this->remoteAddress;
			}
		}
		return $this->remoteAddress;
	}

	public function getRoundTripTime() : ?int{
		if($this->closed){
			return null;
		}
		try{
			return $this->connection->getRtt();
		}catch(DataChannelException){
			return null;
		}
	}

	public function getBytesSent() : int{
		//ext-datachannel does not expose a sent-byte counter; only used for stats
		return 0;
	}

	public function getBytesReceived() : int{
		if(!$this->closed){
			try{
				$native = $this->connection->getBytesReceived();
				if($native > $this->bytesReceived){
					$this->bytesReceived = $native;
				}
			}catch(DataChannelException){
			}
		}
		return $this->bytesReceived;
	}

	public function close() : void{
		if($this->closed){
			return;
		}
		$this->lostConnectivity = $this->hasLostConnectivity();
		$this->getRemoteAddress();
		$this->getBytesReceived();
		$this->closed = true;
		$this->context->unregister($this->peerId);
		try{
			$this->connection->close();
		}catch(DataChannelException){
		}
	}

	/**
	 * getSelectedCandidatePair()'s shape is not documented for ext-datachannel, so this looks
	 * for the first "ip port" / "ip:port" string anywhere in the returned structure and lets
	 * InternetAddress::parse() decide whether it is usable.
	 */
	private static function extractRemoteAddress(mixed $pair) : ?string{
		if(is_string($pair)){
			return $pair;
		}
		if(is_array($pair)){
			foreach($pair as $key => $value){
				if(is_string($key) && str_contains(strtolower($key), "local")){
					continue;
				}
				$found = self::extractRemoteAddress($value);
				if($found !== null){
					return $found;
				}
			}
		}
		return null;
	}
}
