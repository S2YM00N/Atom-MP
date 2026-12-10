<?php

declare(strict_types=1);

/*
 * Atom-MP experimental NetherNet transport backed by ext-datachannel.
 *
 * ext-webrtc (pmmp) and ext-datachannel (altay) both wrap libdatachannel but expose
 * different PHP APIs. Axolotl-PM's NetherNet talks to ext-webrtc through the pluggable
 * PeerTransportFactory seam; this package reimplements that seam on top of ext-datachannel
 * so servers whose PHP binary ships ext-datachannel (but not ext-webrtc) can still run
 * NetherNet. ext-datachannel delivers candidates, data channels and messages as poll()
 * events on a single shared Context, so this class drains that Context once and routes each
 * event to the DataChannelPeerTransport that owns the peer id.
 */

namespace pocketmine\network\mcpe\nethernet\datachannel;

use altay\datachannel\Context;
use function count;

final class DataChannelContext{

	private Context $context;

	/** @var array<int, DataChannelPeerTransport> peer id => transport */
	private array $transports = [];

	public function __construct(
		private \Logger $logger,
		bool $verbose = false
	){
		$this->context = new Context();
		Context::setLogLevel($verbose ? Context::LOG_DEBUG : Context::LOG_WARNING);
	}

	/**
	 * @param array<string, mixed> $options
	 */
	public function createPeerConnection(array $options) : \altay\datachannel\PeerConnection{
		return $this->context->createPeerConnection($options);
	}

	public function register(DataChannelPeerTransport $transport) : void{
		$this->transports[$transport->getPeerId()] = $transport;
	}

	public function unregister(int $peerId) : void{
		unset($this->transports[$peerId]);
	}

	public function getPeerCount() : int{
		return count($this->transports);
	}

	/**
	 * Drains every pending event from the shared Context and hands each one to the transport
	 * that owns its peer id. Safe to call from any transport method: calling it more than once
	 * per tick simply moves whatever events are ready into the per-peer/per-channel queues.
	 */
	public function pump() : void{
		foreach($this->context->poll() as $event){
			if(!is_array($event) || count($event) < 5){
				continue;
			}
			[$type, $peerId, $channelId, $value, $extra] = $event;
			$type = (int) $type;
			if($type === Context::EVENT_LOG){
				$level = (int) $extra;
				$line = "libdatachannel: " . (string) $value;
				if($level <= Context::LOG_ERROR){
					$this->logger->error($line);
				}elseif($level === Context::LOG_WARNING){
					$this->logger->warning($line);
				}else{
					$this->logger->debug($line);
				}
				continue;
			}
			$transport = $this->transports[(int) $peerId] ?? null;
			if($transport === null){
				continue;
			}
			$transport->handleEvent($type, (int) $channelId, $value, $extra);
		}
	}
}
