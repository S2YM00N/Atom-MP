<?php

declare(strict_types=1);

namespace pocketmine\updater;

use pocketmine\utils\VersionString;

final class UpdateInfo{
	public function __construct(
		public readonly string $tag,
		public readonly VersionString $version,
		public readonly int $date,
		public readonly string $details_url,
		public readonly string $download_url,
		public readonly ?string $sha256
	){}
}
