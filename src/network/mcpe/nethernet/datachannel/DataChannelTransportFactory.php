<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\nethernet\datachannel;

use pocketmine\nethernet\transport\ConnectionBudgetConfiguration;
use pocketmine\nethernet\transport\PeerTransport;
use pocketmine\nethernet\transport\PeerTransportFactory;
use pocketmine\nethernet\transport\TransportException;

/**
 * PeerTransportFactory backed by ext-datachannel, used in place of WebRtcTransportFactory when
 * the PHP binary ships ext-datachannel instead of ext-webrtc. All peers share one
 * DataChannelContext (ext-datachannel multiplexes events for every peer through a single
 * Context::poll()).
 *
 * Experimental: STUN/TURN ICE servers are not forwarded in this build, so NAT traversal relies
 * on the server's own reachable address (LAN and public-IP hosts). DTLS certificates are left to
 * libdatachannel to generate.
 */
final class DataChannelTransportFactory implements PeerTransportFactory{

	private readonly DataChannelContext $context;

	public function __construct(
		private readonly \Logger $logger,
		private readonly ?string $bindAddress = null,
		private readonly ?int $portRangeBegin = null,
		private readonly ?int $portRangeEnd = null,
		private readonly bool $iceUdpMuxEnabled = false,
		bool $verbose = false
	){
		$this->context = new DataChannelContext($logger, $verbose);
	}

	public function create(ConnectionBudgetConfiguration $budget) : PeerTransport{
		$options = [
			"iceServers" => [],
			"maxMessageSize" => $budget->maxMessageSize
		];
		if($this->bindAddress !== null && $this->bindAddress !== ""){
			$options["bindAddress"] = trim($this->bindAddress, "[]");
		}
		if($this->iceUdpMuxEnabled){
			$options["enableIceUdpMux"] = true;
		}
		if($this->portRangeBegin !== null && $this->portRangeEnd !== null){
			$options["portRangeBegin"] = $this->portRangeBegin;
			$options["portRangeEnd"] = $this->portRangeEnd;
		}
		try{
			$connection = $this->context->createPeerConnection($options);
		}catch(\ValueError | \TypeError | \altay\datachannel\DataChannelException $e){
			throw new TransportException($e->getMessage(), 0, $e);
		}
		$transport = new DataChannelPeerTransport($this->context, $connection, $budget->maxMessageSize);
		$this->context->register($transport);
		return $transport;
	}
}
