<?php

declare(strict_types=1);

namespace pocketmine\updater;

final class UpdateInfo{
	public function __construct(
		public readonly string $tag,
		public readonly string $version,
		public readonly int $date,
		public readonly string $details_url,
		public readonly string $download_url,
		public readonly ?string $sha256
	){}
}
