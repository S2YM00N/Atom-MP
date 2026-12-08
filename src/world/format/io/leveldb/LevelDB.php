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

namespace pocketmine\world\format\io\leveldb;

use pocketmine\block\Block;
use pocketmine\data\bedrock\BiomeIds;
use pocketmine\data\bedrock\block\BlockStateDeserializeException;
use pocketmine\data\bedrock\block\convert\UnsupportedBlockStateException;
use pocketmine\data\bedrock\WorldDataVersions;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\NBT;
use pocketmine\nbt\NbtDataException;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\TreeRoot;
use pocketmine\utils\Binary;
use pocketmine\utils\BinaryDataException;
use pocketmine\utils\BinaryStream;
use pocketmine\utils\Utils;
use pocketmine\VersionInfo;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\io\BaseWorldProvider;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\format\io\ChunkUtils;
use pocketmine\world\format\io\data\BedrockWorldData;
use pocketmine\world\format\io\exception\CorruptedChunkException;
use pocketmine\world\format\io\exception\CorruptedWorldException;
use pocketmine\world\format\io\exception\UnsupportedWorldFormatException;
use pocketmine\world\format\io\GlobalBlockStateHandlers;
use pocketmine\world\format\io\LoadedChunkData;
use pocketmine\world\format\io\WorldData;
use pocketmine\world\format\io\WritableWorldProvider;
use pocketmine\world\format\PalettedBlockArray;
use pocketmine\world\format\SubChunk;
use pocketmine\world\WorldCreationOptions;
use Symfony\Component\Filesystem\Path;
use function array_map;
use function array_values;
use function chr;
use function count;
use function defined;
use function extension_loaded;
use function file_exists;
use function implode;
use function is_dir;
use function mkdir;
use function ord;
use function str_repeat;
use function strlen;
use function substr;
use function trim;
use function unpack;
use const LEVELDB_ZLIB_RAW_COMPRESSION;

class LevelDB extends BaseWorldProvider implements WritableWorldProvider{

	protected const FINALISATION_NEEDS_INSTATICKING = 0;
	protected const FINALISATION_NEEDS_POPULATION = 1;
	protected const FINALISATION_DONE = 2;

	protected const ENTRY_FLAT_WORLD_LAYERS = "game_flatworldlayers";

	protected const CURRENT_LEVEL_CHUNK_VERSION = WorldDataVersions::CHUNK;
	protected const CURRENT_LEVEL_SUBCHUNK_VERSION = WorldDataVersions::SUBCHUNK;

	private const CAVES_CLIFFS_EXPERIMENTAL_SUBCHUNK_KEY_OFFSET = 4;

	protected \LevelDB $db;

	private static function checkForLevelDBExtension() : void{
		if(!extension_loaded('leveldb')){
			throw new UnsupportedWorldFormatException("The leveldb PHP extension is required to use this world format");
		}

		if(!defined('LEVELDB_ZLIB_RAW_COMPRESSION')){
			throw new UnsupportedWorldFormatException("Given version of php-leveldb doesn't support zlib raw compression");
		}
	}

	/**
	 * @throws \LevelDBException
	 */
	private static function createDB(string $path) : \LevelDB{
		return new \LevelDB(Path::join($path, "db"), [
			"compression" => LEVELDB_ZLIB_RAW_COMPRESSION,
			"block_size" => 64 * 1024  
		]);
	}

	public function __construct(string $path, \Logger $logger){
		self::checkForLevelDBExtension();
		parent::__construct($path, $logger);

		try{
			$this->db = self::createDB($path);
		}catch(\LevelDBException $e){
			 
			throw new CorruptedWorldException(trim($e->getMessage()), 0, $e);
		}
	}

	protected function loadLevelData() : WorldData{
		return new BedrockWorldData(Path::join($this->getPath(), "level.dat"));
	}

	public function getWorldMinY() : int{
		return -64;
	}

	public function getWorldMaxY() : int{
		return 320;
	}

	public static function isValid(string $path) : bool{
		return file_exists(Path::join($path, "level.dat")) && is_dir(Path::join($path, "db"));
	}

	public static function generate(string $path, string $name, WorldCreationOptions $options) : void{
		self::checkForLevelDBExtension();

		$dbPath = Path::join($path, "db");
		if(!file_exists($dbPath)){
			mkdir($dbPath, 0777, true);
		}

		BedrockWorldData::generate($path, $name, $options);
	}

	/**
	 * @throws CorruptedChunkException
	 */
	protected function deserializeBlockPalette(BinaryStream $stream, \Logger $logger) : PalettedBlockArray{
		$bitsPerBlock = $stream->getByte() >> 1;

		try{
			$words = $stream->get(PalettedBlockArray::getExpectedWordArraySize($bitsPerBlock));
		}catch(\InvalidArgumentException $e){
			throw new CorruptedChunkException("Failed to deserialize paletted storage: " . $e->getMessage(), 0, $e);
		}
		$nbt = new LittleEndianNbtSerializer();
		$palette = [];

		if($bitsPerBlock === 0){
			$paletteSize = 1;
			 
			$offset = $stream->getOffset();
			$byte1 = $stream->getByte();
			$stream->setOffset($offset);  

			if($byte1 !== NBT::TAG_Compound){  
				$susLength = $stream->getLInt();
				if($susLength !== 1){  
					throw new CorruptedChunkException("CustomItemAPI borked 0 bpb palette should always have a length of 1");
				}
				$logger->error("Unexpected palette size for 0 bpb palette");
			}
		}else{
			$paletteSize = $stream->getLInt();
		}

		$blockDecodeErrors = [];

		for($i = 0; $i < $paletteSize; ++$i){
			try{
				$offset = $stream->getOffset();
				$blockStateNbt = $nbt->read($stream->getBuffer(), $offset)->mustGetCompoundTag();
				$stream->setOffset($offset);
			}catch(NbtDataException $e){
				 
				throw new CorruptedChunkException("Invalid blockstate NBT at offset $i in paletted storage: " . $e->getMessage(), 0, $e);
			}

			 
			try{
				$blockStateData = $this->blockDataUpgrader->upgradeBlockStateNbt($blockStateNbt);
			}catch(BlockStateDeserializeException $e){
				 
				$errorMessage = "Upgrade error: " . $e->getMessage() . ", NBT: " . $blockStateNbt->toString();
				$blockDecodeErrors[$errorMessage][] = $i;
				$palette[] = $this->blockStateDeserializer->deserialize(GlobalBlockStateHandlers::getUnknownBlockStateData());
				continue;
			}
			try{
				$palette[] = $this->blockStateDeserializer->deserialize($blockStateData);
			}catch(UnsupportedBlockStateException $e){
				$blockDecodeErrors[$e->getMessage()][] = $i;
				$palette[] = $this->blockStateDeserializer->deserialize(GlobalBlockStateHandlers::getUnknownBlockStateData());
			}catch(BlockStateDeserializeException $e){
				$errorMessage = "Deserialize error: " . $e->getMessage() . ", NBT: " . $blockStateNbt->toString();
				$blockDecodeErrors[$errorMessage][] = $i;
				$palette[] = $this->blockStateDeserializer->deserialize(GlobalBlockStateHandlers::getUnknownBlockStateData());
			}
		}

		if(count($blockDecodeErrors) > 0){
			$finalErrors = [];
			$atom = \pocketmine\atom\AtomGuard::getInstance();
			foreach(Utils::promoteKeys($blockDecodeErrors) as $errorMessage => $paletteOffsets){
				if($atom === null || $atom->worldErrorFirst($errorMessage)){
					$finalErrors[] = "$errorMessage (palette offsets: " . implode(", ", $paletteOffsets) . ")";
				}
			}
			if(count($finalErrors) > 0){
				$logger->error("Errors decoding blocks:\n - " . implode("\n - ", $finalErrors));
			}
		}

		 
		return PalettedBlockArray::fromData($bitsPerBlock, $words, $palette);
	}

	private function serializeBlockPalette(BinaryStream $stream, PalettedBlockArray $blocks) : void{
		$stream->putByte($blocks->getBitsPerBlock() << 1);
		$stream->put($blocks->getWordArray());

		$palette = $blocks->getPalette();
		if($blocks->getBitsPerBlock() !== 0){
			$stream->putLInt(count($palette));
		}
		$tags = [];
		foreach($palette as $p){
			$tags[] = new TreeRoot($this->blockStateSerializer->serialize($p)->toNbt());
		}

		$stream->put((new LittleEndianNbtSerializer())->writeMultiple($tags));
	}

	/**
	 * @throws CorruptedChunkException
	 */
	private static function getExpected3dBiomesCount(int $chunkVersion) : int{
		return match(true){
			$chunkVersion >= ChunkVersion::v1_18_30 => 24,
			$chunkVersion >= ChunkVersion::v1_18_0_25_beta => 25,
			$chunkVersion >= ChunkVersion::v1_18_0_24_beta => 32,
			$chunkVersion >= ChunkVersion::v1_18_0_22_beta => 65,
			$chunkVersion >= ChunkVersion::v1_17_40_20_beta_experimental_caves_cliffs => 32,
			default => throw new CorruptedChunkException("Chunk version $chunkVersion should not have 3D biomes")
		};
	}

	/**
	 * @throws CorruptedChunkException
	 */
	private static function deserializeBiomePalette(BinaryStream $stream, int $bitsPerBlock) : PalettedBlockArray{
		try{
			$words = $stream->get(PalettedBlockArray::getExpectedWordArraySize($bitsPerBlock));
		}catch(\InvalidArgumentException $e){
			throw new CorruptedChunkException("Failed to deserialize paletted biomes: " . $e->getMessage(), 0, $e);
		}
		$palette = [];
		$paletteSize = $bitsPerBlock === 0 ? 1 : $stream->getLInt();

		for($i = 0; $i < $paletteSize; ++$i){
			$palette[] = $stream->getLInt();
		}

		 
		return PalettedBlockArray::fromData($bitsPerBlock, $words, $palette);
	}

	private static function serializeBiomePalette(BinaryStream $stream, PalettedBlockArray $biomes) : void{
		$stream->putByte($biomes->getBitsPerBlock() << 1);
		$stream->put($biomes->getWordArray());

		$palette = $biomes->getPalette();
		if($biomes->getBitsPerBlock() !== 0){
			$stream->putLInt(count($palette));
		}
		foreach($palette as $p){
			$stream->putLInt($p);
		}
	}

	/**
	 * @throws CorruptedChunkException
	 * @return PalettedBlockArray[]
	 * @phpstan-return array<int, PalettedBlockArray>
	 */
	private static function deserialize3dBiomes(BinaryStream $stream, int $chunkVersion, \Logger $logger) : array{
		$previous = null;
		$result = [];
		$nextIndex = Chunk::MIN_SUBCHUNK_INDEX;

		$expectedCount = self::getExpected3dBiomesCount($chunkVersion);
		for($i = 0; $i < $expectedCount; ++$i){
			try{
				$bitsPerBlock = $stream->getByte() >> 1;
				if($bitsPerBlock === 127){
					if($previous === null){
						throw new CorruptedChunkException("Serialized biome palette $i has no previous palette to copy from");
					}
					$decoded = clone $previous;
				}else{
					$decoded = self::deserializeBiomePalette($stream, $bitsPerBlock);
				}
				$previous = $decoded;
				if($nextIndex <= Chunk::MAX_SUBCHUNK_INDEX){  
					$result[$nextIndex++] = $decoded;
				}elseif($stream->feof()){
					 
					$logger->error("Wrong number of 3D biome palettes for this chunk version: expected $expectedCount, but got " . ($i + 1) . " - this is not a problem, but may indicate a corrupted chunk");
					break;
				}
			}catch(BinaryDataException $e){
				throw new CorruptedChunkException("Failed to deserialize biome palette $i: " . $e->getMessage(), 0, $e);
			}
		}
		if(!$stream->feof()){
			 
			if(\pocketmine\atom\AtomGuard::getInstance()?->worldErrorFirst("Unexpected trailing data after 3D biomes data") ?? true){
				$logger->error("Unexpected trailing data after 3D biomes data");
			}
		}

		return $result;
	}

	/**
	 * @param SubChunk[] $subChunks
	 */
	private static function serialize3dBiomes(BinaryStream $stream, array $subChunks) : void{
		 
		for($y = Chunk::MIN_SUBCHUNK_INDEX; $y <= Chunk::MAX_SUBCHUNK_INDEX; $y++){
			 
			 
			self::serializeBiomePalette($stream, $subChunks[$y]->getBiomeArray());
		}
	}

	/**
	 * @phpstan-param-out int $x
	 * @phpstan-param-out int $y
	 * @phpstan-param-out int $z
	 */
	protected static function deserializeExtraDataKey(int $chunkVersion, int $key, ?int &$x, ?int &$y, ?int &$z) : void{
		if($chunkVersion >= ChunkVersion::v1_0_0){
			$x = ($key >> 12) & 0xf;
			$z = ($key >> 8) & 0xf;
			$y = $key & 0xff;
		}else{  
			$x = ($key >> 11) & 0xf;
			$z = ($key >> 7) & 0xf;
			$y = $key & 0x7f;
		}
	}

	/**
	 * @return PalettedBlockArray[]
	 */
	protected function deserializeLegacyExtraData(string $index, int $chunkVersion, \Logger $logger) : array{
		if(($extraRawData = $this->db->get($index . ChunkDataKey::LEGACY_BLOCK_EXTRA_DATA)) === false || $extraRawData === ""){
			return [];
		}

		/** @var PalettedBlockArray[] $extraDataLayers */
		$extraDataLayers = [];
		$binaryStream = new BinaryStream($extraRawData);
		$count = $binaryStream->getLInt();

		for($i = 0; $i < $count; ++$i){
			$key = $binaryStream->getLInt();
			$value = $binaryStream->getLShort();

			self::deserializeExtraDataKey($chunkVersion, $key, $x, $fullY, $z);

			$ySub = ($fullY >> SubChunk::COORD_BIT_SIZE);
			$y = $key & SubChunk::COORD_MASK;

			$blockId = $value & 0xff;
			$blockData = ($value >> 8) & 0xf;
			try{
				$blockStateData = $this->blockDataUpgrader->upgradeIntIdMeta($blockId, $blockData);
			}catch(BlockStateDeserializeException $e){
				 
				 
				$logger->error("Failed to upgrade legacy extra block: " . $e->getMessage() . " ($blockId:$blockData)");
				continue;
			}
			 
			$blockStateId = $this->blockStateDeserializer->deserialize($blockStateData);

			if(!isset($extraDataLayers[$ySub])){
				$extraDataLayers[$ySub] = new PalettedBlockArray(Block::EMPTY_STATE_ID);
			}
			$extraDataLayers[$ySub]->set($x, $y, $z, $blockStateId);
		}

		return $extraDataLayers;
	}

	private function readVersion(int $chunkX, int $chunkZ) : ?int{
		$index = self::chunkIndex($chunkX, $chunkZ);
		$chunkVersionRaw = $this->db->get($index . ChunkDataKey::NEW_VERSION);
		if($chunkVersionRaw === false){
			$chunkVersionRaw = $this->db->get($index . ChunkDataKey::OLD_VERSION);
			if($chunkVersionRaw === false){
				return null;
			}
		}

		return ord($chunkVersionRaw);
	}

	/**
	 * Deserializes terrain data stored in the 0.9 full-chunk format into subchunks.
	 *
	 * @return SubChunk[]
	 * @phpstan-return array<int, SubChunk>
	 * @throws CorruptedWorldException
	 */
	private function deserializeLegacyTerrainData(string $index, int $chunkVersion, \Logger $logger) : array{
		$convertedLegacyExtraData = $this->deserializeLegacyExtraData($index, $chunkVersion, $logger);

		$legacyTerrain = $this->db->get($index . ChunkDataKey::LEGACY_TERRAIN);
		if($legacyTerrain === false){
			throw new CorruptedChunkException("Missing expected LEGACY_TERRAIN tag for format version $chunkVersion");
		}
		$binaryStream = new BinaryStream($legacyTerrain);
		try{
			$fullIds = $binaryStream->get(32768);
			$fullData = $binaryStream->get(16384);
			$binaryStream->get(32768);  
		}catch(BinaryDataException $e){
			throw new CorruptedChunkException($e->getMessage(), 0, $e);
		}

		try{
			$binaryStream->get(256);  
			/** @var int[] $unpackedBiomeArray */
			$unpackedBiomeArray = unpack("N*", $binaryStream->get(1024));  
			$biomes3d = ChunkUtils::extrapolate3DBiomes(ChunkUtils::convertBiomeColors(array_values($unpackedBiomeArray)));  
		}catch(BinaryDataException $e){
			throw new CorruptedChunkException($e->getMessage(), 0, $e);
		}
		if(!$binaryStream->feof()){
			$logger->error("Unexpected trailing data in legacy terrain data");
		}

		$subChunks = [];
		for($yy = 0; $yy < 8; ++$yy){
			$storages = [$this->palettizeLegacySubChunkFromColumn($fullIds, $fullData, $yy, new \PrefixedLogger($logger, "Subchunk y=$yy"))];
			if(isset($convertedLegacyExtraData[$yy])){
				$storages[] = $convertedLegacyExtraData[$yy];
			}
			$subChunks[$yy] = new SubChunk(Block::EMPTY_STATE_ID, $storages, clone $biomes3d);
		}

		 
		for($yy = Chunk::MIN_SUBCHUNK_INDEX; $yy <= Chunk::MAX_SUBCHUNK_INDEX; ++$yy){
			if(!isset($subChunks[$yy])){
				$subChunks[$yy] = new SubChunk(Block::EMPTY_STATE_ID, [], clone $biomes3d);
			}
		}

		return $subChunks;
	}

	/**
	 * Deserializes a subchunk stored in the legacy non-paletted format used from 1.0 until 1.2.13.
	 */
	private function deserializeNonPalettedSubChunkData(BinaryStream $binaryStream, int $chunkVersion, ?PalettedBlockArray $convertedLegacyExtraData, PalettedBlockArray $biomePalette, \Logger $logger) : SubChunk{
		try{
			$blocks = $binaryStream->get(4096);
			$blockData = $binaryStream->get(2048);
		}catch(BinaryDataException $e){
			throw new CorruptedChunkException($e->getMessage(), 0, $e);
		}

		if($chunkVersion < ChunkVersion::v1_1_0){
			try{
				$binaryStream->get(4096);  
				if(!$binaryStream->feof()){
					$logger->error("Unexpected trailing data in legacy subchunk data");
				}
			}catch(BinaryDataException $e){
				$logger->error("Failed to read legacy subchunk light info: " . $e->getMessage());
			}
		}

		$storages = [$this->palettizeLegacySubChunkXZY($blocks, $blockData, $logger)];
		if($convertedLegacyExtraData !== null){
			$storages[] = $convertedLegacyExtraData;
		}

		return new SubChunk(Block::EMPTY_STATE_ID, $storages, $biomePalette);
	}

	/**
	 * Deserializes subchunk data stored under a subchunk LevelDB key.
	 *
	 * @see ChunkDataKey::SUBCHUNK
	 * @throws CorruptedChunkException
	 */
	private function deserializeSubChunkData(BinaryStream $binaryStream, int $chunkVersion, int $subChunkVersion, ?PalettedBlockArray $convertedLegacyExtraData, PalettedBlockArray $biomePalette, \Logger $logger) : SubChunk{
		switch($subChunkVersion){
			case SubChunkVersion::CLASSIC:
			case SubChunkVersion::CLASSIC_BUG_2:  
			case SubChunkVersion::CLASSIC_BUG_3:
			case SubChunkVersion::CLASSIC_BUG_4:
			case SubChunkVersion::CLASSIC_BUG_5:
			case SubChunkVersion::CLASSIC_BUG_6:
			case SubChunkVersion::CLASSIC_BUG_7:
				return $this->deserializeNonPalettedSubChunkData($binaryStream, $chunkVersion, $convertedLegacyExtraData, $biomePalette, $logger);
			case SubChunkVersion::PALETTED_SINGLE:
				$storages = [$this->deserializeBlockPalette($binaryStream, $logger)];
				if($convertedLegacyExtraData !== null){
					$storages[] = $convertedLegacyExtraData;
				}
				return new SubChunk(Block::EMPTY_STATE_ID, $storages, $biomePalette);
			case SubChunkVersion::PALETTED_MULTI:
			case SubChunkVersion::PALETTED_MULTI_WITH_OFFSET:
				 

				$storageCount = $binaryStream->getByte();
				if($subChunkVersion >= SubChunkVersion::PALETTED_MULTI_WITH_OFFSET){
					 
					$binaryStream->getByte();
				}

				$storages = [];
				for($k = 0; $k < $storageCount; ++$k){
					$storages[] = $this->deserializeBlockPalette($binaryStream, $logger);
				}
				return new SubChunk(Block::EMPTY_STATE_ID, $storages, $biomePalette);
			default:
				 
				throw new CorruptedChunkException("don't know how to decode LevelDB subchunk format version $subChunkVersion");
		}
	}

	private static function hasOffsetCavesAndCliffsSubChunks(int $chunkVersion) : bool{
		return $chunkVersion >= ChunkVersion::v1_16_220_50_unused && $chunkVersion <= ChunkVersion::v1_16_230_50_unused;
	}

	/**
	 * Deserializes any subchunks stored under subchunk LevelDB keys, upgrading them to the current format if necessary.
	 *
	 * @param PalettedBlockArray[] $convertedLegacyExtraData
	 * @param PalettedBlockArray[] $biomeArrays
	 *
	 * @phpstan-param array<int, PalettedBlockArray> $convertedLegacyExtraData
	 * @phpstan-param array<int, PalettedBlockArray> $biomeArrays
	 * @phpstan-param-out bool                       $hasBeenUpgraded
	 *
	 * @return SubChunk[]
	 * @phpstan-return array<int, SubChunk>
	 */
	private function deserializeAllSubChunkData(string $index, int $chunkVersion, bool &$hasBeenUpgraded, array $convertedLegacyExtraData, array $biomeArrays, \Logger $logger) : array{
		$subChunks = [];

		$subChunkKeyOffset = self::hasOffsetCavesAndCliffsSubChunks($chunkVersion) ? self::CAVES_CLIFFS_EXPERIMENTAL_SUBCHUNK_KEY_OFFSET : 0;
		for($y = Chunk::MIN_SUBCHUNK_INDEX; $y <= Chunk::MAX_SUBCHUNK_INDEX; ++$y){
			if(($data = $this->db->get($index . ChunkDataKey::SUBCHUNK . chr(($y + $subChunkKeyOffset) & 0xff))) === false){
				$subChunks[$y] = new SubChunk(Block::EMPTY_STATE_ID, [], $biomeArrays[$y]);
				continue;
			}

			$binaryStream = new BinaryStream($data);
			if($binaryStream->feof()){
				throw new CorruptedChunkException("Unexpected empty data for subchunk $y");
			}
			$subChunkVersion = $binaryStream->getByte();
			if($subChunkVersion < self::CURRENT_LEVEL_SUBCHUNK_VERSION){
				$hasBeenUpgraded = true;
			}

			$subChunks[$y] = $this->deserializeSubChunkData(
				$binaryStream,
				$chunkVersion,
				$subChunkVersion,
				$convertedLegacyExtraData[$y] ?? null,
				$biomeArrays[$y],
				new \PrefixedLogger($logger, "Subchunk y=$y v$subChunkVersion")
			);
		}

		return $subChunks;
	}

	/**
	 * Deserializes any available biome data into an array of paletted biomes. Old 2D biomes are extrapolated to 3D.
	 *
	 * @return PalettedBlockArray[]
	 * @phpstan-return array<int, PalettedBlockArray>
	 */
	private function deserializeBiomeData(string $index, int $chunkVersion, \Logger $logger) : array{
		$biomeArrays = [];
		if(($maps2d = $this->db->get($index . ChunkDataKey::HEIGHTMAP_AND_2D_BIOMES)) !== false){
			$binaryStream = new BinaryStream($maps2d);

			try{
				$binaryStream->get(512);  
				$biomes3d = ChunkUtils::extrapolate3DBiomes($binaryStream->get(256));  
				if(!$binaryStream->feof()){
					$logger->error("Unexpected trailing data after 2D biome data");
				}
			}catch(BinaryDataException $e){
				throw new CorruptedChunkException($e->getMessage(), 0, $e);
			}
			for($i = Chunk::MIN_SUBCHUNK_INDEX; $i <= Chunk::MAX_SUBCHUNK_INDEX; ++$i){
				$biomeArrays[$i] = clone $biomes3d;
			}
		}elseif(($maps3d = $this->db->get($index . ChunkDataKey::HEIGHTMAP_AND_3D_BIOMES)) !== false){
			$binaryStream = new BinaryStream($maps3d);

			try{
				$binaryStream->get(512);
				$biomeArrays = self::deserialize3dBiomes($binaryStream, $chunkVersion, $logger);
			}catch(BinaryDataException $e){
				throw new CorruptedChunkException($e->getMessage(), 0, $e);
			}
		}else{
			$logger->error("Missing biome data, using default ocean biome");
			for($i = Chunk::MIN_SUBCHUNK_INDEX; $i <= Chunk::MAX_SUBCHUNK_INDEX; ++$i){
				$biomeArrays[$i] = new PalettedBlockArray(BiomeIds::OCEAN);  
			}
		}

		return $biomeArrays;
	}

	/**
	 * @throws CorruptedChunkException
	 */
	public function loadChunk(int $chunkX, int $chunkZ) : ?LoadedChunkData{
		$index = LevelDB::chunkIndex($chunkX, $chunkZ);

		$chunkVersion = $this->readVersion($chunkX, $chunkZ);
		if($chunkVersion === null){
			 
			return null;
		}

		 

		$logger = new \PrefixedLogger($this->logger, "Loading chunk x=$chunkX z=$chunkZ v$chunkVersion");

		$hasBeenUpgraded = $chunkVersion < self::CURRENT_LEVEL_CHUNK_VERSION;

		switch($chunkVersion){
			case ChunkVersion::v1_21_120:  
			case ChunkVersion::v1_21_40:
				 
			case ChunkVersion::v1_18_30:
			case ChunkVersion::v1_18_0_25_beta:
			case ChunkVersion::v1_18_0_24_unused:
			case ChunkVersion::v1_18_0_24_beta:
			case ChunkVersion::v1_18_0_22_unused:
			case ChunkVersion::v1_18_0_22_beta:
			case ChunkVersion::v1_18_0_20_unused:
			case ChunkVersion::v1_18_0_20_beta:
			case ChunkVersion::v1_17_40_unused:
			case ChunkVersion::v1_17_40_20_beta_experimental_caves_cliffs:
			case ChunkVersion::v1_17_30_25_unused:
			case ChunkVersion::v1_17_30_25_beta_experimental_caves_cliffs:
			case ChunkVersion::v1_17_30_23_unused:
			case ChunkVersion::v1_17_30_23_beta_experimental_caves_cliffs:
			case ChunkVersion::v1_16_230_50_unused:
			case ChunkVersion::v1_16_230_50_beta_experimental_caves_cliffs:
			case ChunkVersion::v1_16_220_50_unused:
			case ChunkVersion::v1_16_220_50_beta_experimental_caves_cliffs:
			case ChunkVersion::v1_16_210:
			case ChunkVersion::v1_16_100_57_beta:
			case ChunkVersion::v1_16_100_52_beta:
			case ChunkVersion::v1_16_0:
			case ChunkVersion::v1_16_0_51_beta:
				 
			case ChunkVersion::v1_12_0_unused2:
			case ChunkVersion::v1_12_0_unused1:
			case ChunkVersion::v1_12_0_4_beta:
			case ChunkVersion::v1_11_1:
			case ChunkVersion::v1_11_0_4_beta:
			case ChunkVersion::v1_11_0_3_beta:
			case ChunkVersion::v1_11_0_1_beta:
			case ChunkVersion::v1_9_0:
			case ChunkVersion::v1_8_0:
			case ChunkVersion::v1_2_13:
			case ChunkVersion::v1_2_0:
			case ChunkVersion::v1_2_0_2_beta:
			case ChunkVersion::v1_1_0_converted_from_console:
			case ChunkVersion::v1_1_0:
				 
			case ChunkVersion::v1_0_0:
				$convertedLegacyExtraData = $this->deserializeLegacyExtraData($index, $chunkVersion, $logger);
				$biomeArrays = $this->deserializeBiomeData($index, $chunkVersion, $logger);
				$subChunks = $this->deserializeAllSubChunkData($index, $chunkVersion, $hasBeenUpgraded, $convertedLegacyExtraData, $biomeArrays, $logger);
				break;
			case ChunkVersion::v0_9_5:
			case ChunkVersion::v0_9_2:
			case ChunkVersion::v0_9_0:
				$subChunks = $this->deserializeLegacyTerrainData($index, $chunkVersion, $logger);
				break;
			default:
				throw new CorruptedChunkException("don't know how to decode chunk format version $chunkVersion");
		}

		$nbt = new LittleEndianNbtSerializer();

		$entities = [];
		if(($entityData = $this->db->get($index . ChunkDataKey::ENTITIES)) !== false && $entityData !== ""){
			try{
				$entities = array_map(fn(TreeRoot $root) => $root->mustGetCompoundTag(), $nbt->readMultiple($entityData));
			}catch(NbtDataException $e){
				throw new CorruptedChunkException($e->getMessage(), 0, $e);
			}
		}

		$tiles = [];
		if(($tileData = $this->db->get($index . ChunkDataKey::BLOCK_ENTITIES)) !== false && $tileData !== ""){
			try{
				$tiles = array_map(fn(TreeRoot $root) => $root->mustGetCompoundTag(), $nbt->readMultiple($tileData));
			}catch(NbtDataException $e){
				throw new CorruptedChunkException($e->getMessage(), 0, $e);
			}
		}

		$finalisationChr = $this->db->get($index . ChunkDataKey::FINALIZATION);
		if($finalisationChr !== false){
			$finalisation = ord($finalisationChr);
			$terrainPopulated = $finalisation === self::FINALISATION_DONE;
		}else{  
			$terrainPopulated = true;
		}

		 

		return new LoadedChunkData(
			data: new ChunkData($subChunks, $terrainPopulated, $entities, $tiles),
			upgraded: $hasBeenUpgraded,
			fixerFlags: LoadedChunkData::FIXER_FLAG_ALL  
		);
	}

	public function saveChunk(int $chunkX, int $chunkZ, ChunkData $chunkData, int $dirtyFlags) : void{
		$index = LevelDB::chunkIndex($chunkX, $chunkZ);

		$write = new \LevelDBWriteBatch();

		$write->put($index . ChunkDataKey::NEW_VERSION, chr(self::CURRENT_LEVEL_CHUNK_VERSION));
		$write->put($index . ChunkDataKey::PM_DATA_VERSION, Binary::writeLLong(VersionInfo::WORLD_DATA_VERSION));

		$subChunks = $chunkData->getSubChunks();

		if(($dirtyFlags & Chunk::DIRTY_FLAG_BLOCKS) !== 0){

			foreach($subChunks as $y => $subChunk){
				$key = $index . ChunkDataKey::SUBCHUNK . chr($y & 0xff);
				if($subChunk->isEmptyAuthoritative()){
					$write->delete($key);
				}else{
					$subStream = new BinaryStream();
					$subStream->putByte(self::CURRENT_LEVEL_SUBCHUNK_VERSION);

					$layers = $subChunk->getBlockLayers();
					$subStream->putByte(count($layers));
					foreach($layers as $blocks){
						$this->serializeBlockPalette($subStream, $blocks);
					}

					$write->put($key, $subStream->getBuffer());
				}
			}
		}

		if(($dirtyFlags & Chunk::DIRTY_FLAG_BIOMES) !== 0){
			$write->delete($index . ChunkDataKey::HEIGHTMAP_AND_2D_BIOMES);
			$stream = new BinaryStream();
			$stream->put(str_repeat("\x00", 512));  
			self::serialize3dBiomes($stream, $subChunks);
			$write->put($index . ChunkDataKey::HEIGHTMAP_AND_3D_BIOMES, $stream->getBuffer());
		}

		 
		$write->put($index . ChunkDataKey::FINALIZATION, chr($chunkData->isPopulated() ? self::FINALISATION_DONE : self::FINALISATION_NEEDS_POPULATION));

		$this->writeTags($chunkData->getTileNBT(), $index . ChunkDataKey::BLOCK_ENTITIES, $write);
		$this->writeTags($chunkData->getEntityNBT(), $index . ChunkDataKey::ENTITIES, $write);

		$write->delete($index . ChunkDataKey::HEIGHTMAP_AND_2D_BIOME_COLORS);
		$write->delete($index . ChunkDataKey::LEGACY_TERRAIN);

		$this->db->write($write);
	}

	/**
	 * @param CompoundTag[] $targets
	 */
	private function writeTags(array $targets, string $index, \LevelDBWriteBatch $write) : void{
		if(count($targets) > 0){
			$nbt = new LittleEndianNbtSerializer();
			$write->put($index, $nbt->writeMultiple(array_map(fn(CompoundTag $tag) => new TreeRoot($tag), $targets)));
		}else{
			$write->delete($index);
		}
	}

	public function getDatabase() : \LevelDB{
		return $this->db;
	}

	public static function chunkIndex(int $chunkX, int $chunkZ) : string{
		return Binary::writeLInt($chunkX) . Binary::writeLInt($chunkZ);
	}

	public function doGarbageCollection() : void{

	}

	public function close() : void{
		unset($this->db);
	}

	public function getAllChunks(bool $skipCorrupted = false, ?\Logger $logger = null) : \Generator{
		foreach($this->db->getIterator() as $key => $_){
			if(strlen($key) === 9 && ($key[8] === ChunkDataKey::NEW_VERSION || $key[8] === ChunkDataKey::OLD_VERSION)){
				$chunkX = Binary::readLInt(substr($key, 0, 4));
				$chunkZ = Binary::readLInt(substr($key, 4, 4));
				try{
					if(($chunk = $this->loadChunk($chunkX, $chunkZ)) !== null){
						yield [$chunkX, $chunkZ] => $chunk;
					}
				}catch(CorruptedChunkException $e){
					if(!$skipCorrupted){
						throw $e;
					}
					if($logger !== null){
						$logger->error("Skipped corrupted chunk $chunkX $chunkZ (" . $e->getMessage() . ")");
					}
				}
			}
		}
	}

	public function calculateChunkCount() : int{
		$count = 0;
		foreach($this->db->getIterator() as $key => $_){
			if(strlen($key) === 9 && ($key[8] === ChunkDataKey::NEW_VERSION || $key[8] === ChunkDataKey::OLD_VERSION)){
				$count++;
			}
		}
		return $count;
	}
}
