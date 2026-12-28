<?php

declare(strict_types=1);

namespace pocketmine\network\mcpe\nethernet\datachannel;

use pocketmine\nethernet\transport\ConnectionBudgetConfiguration;
use pocketmine\nethernet\transport\PeerTransport;
use pocketmine\nethernet\transport\PeerTransportFactory;
use pocketmine\nethernet\transport\TransportException;
use function count;
use function trim;

/**
 * PeerTransportFactory backed by ext-datachannel, used in place of WebRtcTransportFactory when
 * the PHP binary ships ext-datachannel instead of ext-webrtc. All peers share one
 * DataChannelContext (ext-datachannel multiplexes events for every peer through a single
 * Context::poll()).
 *
 * STUN/TURN ICE servers are forwarded to libdatachannel as URL strings (stun:host:port /
 * turn:user:pass@host:port). When no servers are configured a public STUN server is used so that
 * cross-network (NAT) connections work out of the box. If libdatachannel rejects the ICE server
 * list (e.g. an unexpected format), the peer connection is retried without ICE servers so the
 * datachannel transport never fails outright because of ICE configuration.
 */
final class DataChannelTransportFactory implements PeerTransportFactory{

	/** Public STUN servers used when the server operator has not configured any. */
	private const DEFAULT_ICE_SERVERS = [
		"stun:stun.l.google.com:19302",
		"stun:stun1.l.google.com:19302"
	];

	private readonly DataChannelContext $context;

	/** @var list<string> */
	private readonly array $iceServers;

	private bool $iceServersRejected = false;

	/**
	 * @param list<string> $iceServers libdatachannel ICE server URLs (empty = use DEFAULT_ICE_SERVERS)
	 */
	public function __construct(
		private readonly \Logger $logger,
		private readonly ?string $bindAddress = null,
		private readonly ?int $portRangeBegin = null,
		private readonly ?int $portRangeEnd = null,
		private readonly bool $iceUdpMuxEnabled = false,
		array $iceServers = [],
		bool $verbose = false
	){
		$this->context = new DataChannelContext($logger, $verbose);
		$this->iceServers = count($iceServers) > 0 ? $iceServers : self::DEFAULT_ICE_SERVERS;
	}

	public function create(ConnectionBudgetConfiguration $budget) : PeerTransport{
		$options = [
			"iceServers" => $this->iceServersRejected ? [] : $this->iceServers,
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
			if(!$this->iceServersRejected && count($options["iceServers"]) > 0){
				$this->iceServersRejected = true;
				$this->logger->warning("NetherNet: libdatachannel rejected the ICE server list, retrying without ICE servers (cross-network connections may be affected): " . $e->getMessage());
				$options["iceServers"] = [];
				try{
					$connection = $this->context->createPeerConnection($options);
				}catch(\ValueError | \TypeError | \altay\datachannel\DataChannelException $e2){
					throw new TransportException($e2->getMessage(), 0, $e2);
				}
			}else{
				throw new TransportException($e->getMessage(), 0, $e);
			}
		}
		$transport = new DataChannelPeerTransport($this->context, $connection, $budget->maxMessageSize);
		$this->context->register($transport);
		return $transport;
	}
}
