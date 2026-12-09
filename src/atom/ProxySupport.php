<?php

declare(strict_types=1);

namespace pocketmine\atom;

use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\raklib\RakLibInterface;
use pocketmine\Server;
use pocketmine\utils\Config;
use function array_map;
use function base64_decode;
use function count;
use function explode;
use function filter_var;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function preg_match;
use function str_replace;
use function strlen;
use function strrpos;
use function strtr;
use function substr;
use function trim;
use const FILTER_VALIDATE_IP;

final class ProxySupport{

	private const PROXY_PACKET_LIMIT = 1000000;
	private const DEFAULT_PACKET_LIMIT = 200;

	private bool $enabled = false;
	private array $trusted = [];
	private bool $onlyProxy = false;
	private bool $loginExtras = true;
	private ?bool $appliedLimit = null;
	private \WeakMap $proxied;
	private \WeakMap $realIp;
	private \WeakMap $xuids;

	public function __construct(private Server $server){
		$this->proxied = new \WeakMap();
		$this->realIp = new \WeakMap();
		$this->xuids = new \WeakMap();
	}

	public function load(Config $c) : void{
		$this->enabled = (bool) $c->getNested("proxy.enabled", false);
		$this->trusted = array_map(fn($x) => trim((string) $x), (array) $c->getNested("proxy.trusted-ips", []));
		$this->onlyProxy = (bool) $c->getNested("proxy.only-proxy", false);
		$this->loginExtras = (bool) $c->getNested("proxy.login-extras", true);
	}

	public function isEnabled() : bool{
		return $this->enabled;
	}

	public function isTrusted(string $ip) : bool{
		return $this->enabled && ($this->trusted === [] || in_array($ip, $this->trusted, true));
	}

	public function isProxied(NetworkSession $session) : bool{
		return $this->enabled && (isset($this->proxied[$session]) || $this->isTrusted($session->getIp()));
	}

	public function hasRealIp(NetworkSession $session) : bool{
		return isset($this->realIp[$session]);
	}

	public function knowsIp(NetworkSession $session) : bool{
		return !$this->isProxied($session) || $this->hasRealIp($session);
	}

	public function canBlock(string $ip) : bool{
		return !$this->isTrusted($ip);
	}

	public function xuid(NetworkSession $session) : ?string{
		return $this->xuids[$session] ?? null;
	}

	public function tick() : void{
		if($this->appliedLimit === $this->enabled){
			return;
		}
		$this->appliedLimit = $this->enabled;
		foreach($this->server->getNetwork()->getInterfaces() as $interface){
			if($interface instanceof RakLibInterface){
				$interface->setPacketLimit($this->enabled ? self::PROXY_PACKET_LIMIT : self::DEFAULT_PACKET_LIMIT);
			}
		}
	}

	public function onLogin(NetworkSession $session, string $clientDataJwt) : ?string{
		if(!$this->enabled){
			return null;
		}
		$ip = $session->getIp();
		if(!$this->isTrusted($ip)){
			return $this->onlyProxy ? "proxy-only" : null;
		}
		$this->proxied[$session] = true;
		if(!$this->loginExtras){
			return null;
		}
		$data = self::claims($clientDataJwt);
		if($data === null){
			return null;
		}
		$real = $data["Waterdog_IP"] ?? null;
		if(is_string($real)){
			$real = self::cleanIp($real);
			if($real !== null){
				$this->realIp[$session] = $real;
				$session->atomSetRealIp($real);
			}
		}
		$xuid = $data["Waterdog_XUID"] ?? null;
		if(is_string($xuid) && preg_match('/^\d{1,20}$/', $xuid) === 1){
			$this->xuids[$session] = $xuid;
		}
		return null;
	}

	private static function claims(string $jwt) : ?array{
		$parts = explode(".", $jwt);
		if(count($parts) !== 3 || strlen($parts[1]) > 4194304){
			return null;
		}
		$json = base64_decode(strtr($parts[1], "-_", "+/"), false);
		if($json === false){
			return null;
		}
		$data = json_decode($json, true);
		return is_array($data) ? $data : null;
	}

	private static function cleanIp(string $ip) : ?string{
		$ip = trim(str_replace(["[", "]"], "", $ip));
		if(filter_var($ip, FILTER_VALIDATE_IP) !== false){
			return $ip;
		}
		$pos = strrpos($ip, ":");
		if($pos !== false){
			$host = substr($ip, 0, $pos);
			if(filter_var($host, FILTER_VALIDATE_IP) !== false){
				return $host;
			}
		}
		return null;
	}
}
