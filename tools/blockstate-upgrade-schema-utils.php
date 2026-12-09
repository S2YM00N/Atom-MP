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

namespace pocketmine\tools\blockstate_upgrade_schema_utils;

use pocketmine\data\bedrock\block\BlockStateData;
use pocketmine\data\bedrock\block\upgrade\BlockStateUpgrader;
use pocketmine\data\bedrock\block\upgrade\BlockStateUpgradeSchema;
use pocketmine\data\bedrock\block\upgrade\BlockStateUpgradeSchemaBlockRemap;
use pocketmine\data\bedrock\block\upgrade\BlockStateUpgradeSchemaFlattenInfo;
use pocketmine\data\bedrock\block\upgrade\BlockStateUpgradeSchemaUtils;
use pocketmine\data\bedrock\block\upgrade\BlockStateUpgradeSchemaValueRemap;
use pocketmine\nbt\LittleEndianNbtSerializer;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\tag\Tag;
use pocketmine\nbt\TreeRoot;
use pocketmine\network\mcpe\convert\BlockStateDictionary;
use pocketmine\network\mcpe\protocol\serializer\NetworkNbtSerializer;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\Filesystem;
use pocketmine\utils\Utils;
use Symfony\Component\Filesystem\Path;
use function array_key_first;
use function array_key_last;
use function array_keys;
use function array_map;
use function array_shift;
use function array_unique;
use function array_values;
use function count;
use function dirname;
use function fclose;
use function file_exists;
use function file_put_contents;
use function fopen;
use function fwrite;
use function get_class;
use function get_debug_type;
use function implode;
use function is_dir;
use function is_numeric;
use function json_encode;
use function ksort;
use function min;
use function preg_match;
use function scandir;
use function sort;
use function strlen;
use function strrev;
use function substr;
use function usort;
use const JSON_PRETTY_PRINT;
use const SORT_STRING;
use const STDERR;

require_once dirname(__DIR__) . '/vendor/autoload.php';

class BlockStateMapping{
	public function __construct(
		public BlockStateData $old,
		public BlockStateData $new
	){}
}

function encodeOrderedProperties(array $properties) : string{
	ksort($properties, SORT_STRING);
	return implode("", array_map(fn(Tag $tag) => encodeProperty($tag), array_values($properties)));
}

function encodeProperty(Tag $tag) : string{
	return (new LittleEndianNbtSerializer())->write(new TreeRoot($tag));
}

function buildUpgradeTableFromData(array $oldNewStateList, bool $reverse) : array{
	$result = [];

	for($i = 0; isset($oldNewStateList[$i]); $i += 2){
		$oldTag = $oldNewStateList[$i]->mustGetCompoundTag();
		$newTag = $oldNewStateList[$i + 1]->mustGetCompoundTag();
		$old = BlockStateData::fromNbt($reverse ? $newTag : $oldTag);
		$new = BlockStateData::fromNbt($reverse ? $oldTag : $newTag);

		$result[$old->getName()][encodeOrderedProperties($old->getStates())] = new BlockStateMapping(
			$old,
			$new
		);
	}

	return $result;
}

function loadUpgradeTableFromFile(string $file, bool $reverse) : array{
	$contents = Filesystem::fileGetContents($file);
	$data = (new NetworkNbtSerializer())->readMultiple($contents);

	return buildUpgradeTableFromData($data, $reverse);
}

function buildStateGroupSchema(array $states) : ?array{
	$first = $states[array_key_first($states)];

	$properties = [];
	foreach(Utils::stringifyKeys($first->getStates()) as $propertyName => $propertyValue){
		$properties[$propertyName][encodeProperty($propertyValue)] = $propertyValue;
	}
	foreach($states as $state){
		if(count($state->getStates()) !== count($properties)){
			return null;
		}
		foreach(Utils::stringifyKeys($state->getStates()) as $propertyName => $propertyValue){
			if(!isset($properties[$propertyName])){
				return null;
			}
			$properties[$propertyName][encodeProperty($propertyValue)] = $propertyValue;
		}
	}

	return $properties;
}

function processStateGroup(string $oldName, array $upgradeTable, BlockStateUpgradeSchema $result) : bool{
	$newProperties = buildStateGroupSchema(array_map(fn(BlockStateMapping $m) => $m->new, $upgradeTable));
	if($newProperties === null){
		\GlobalLogger::get()->warning("New states for $oldName don't all have the same set of properties - processing as remaps instead");
		return false;
	}
	$oldProperties = buildStateGroupSchema(array_map(fn(BlockStateMapping $m) => $m->old, $upgradeTable));
	if($oldProperties === null){
		\GlobalLogger::get()->warning("Old states for $oldName don't all have the same set of properties - processing as remaps instead");
		return false;
	}

	$remappedPropertyValues = [];
	$addedProperties = [];
	$removedProperties = [];
	$renamedProperties = [];

	$uniqueNewIds = [];
	foreach($upgradeTable as $pair){
		$uniqueNewIds[$pair->new->getName()] = $pair->new->getName();
	}

	foreach(Utils::stringifyKeys($newProperties) as $newPropertyName => $newPropertyValues){
		if(count($newPropertyValues) === 1){
			$newPropertyValue = $newPropertyValues[array_key_first($newPropertyValues)];
			if(isset($oldProperties[$newPropertyName])){
				foreach($oldProperties[$newPropertyName] as $oldPropertyValue){
					$remappedPropertyValues[$newPropertyName][encodeProperty($oldPropertyValue)] = $newPropertyValue;
				}
			}else{
				$addedProperties[$newPropertyName] = $newPropertyValue;
			}
		}
	}

	foreach(Utils::stringifyKeys($oldProperties) as $oldPropertyName => $oldPropertyValues){
		$mappingsContainingOldValue = [];
		foreach($upgradeTable as $mapping){
			$mappingOldValue = $mapping->old->getState($oldPropertyName) ?? throw new AssumptionFailedError("This should never happen");
			foreach($oldPropertyValues as $oldPropertyValue){
				if($mappingOldValue->equals($oldPropertyValue)){
					$mappingsContainingOldValue[encodeProperty($oldPropertyValue)][] = $mapping;
					break;
				}
			}
		}

		$candidateNewPropertyNames = [];
		foreach(Utils::stringifyKeys($mappingsContainingOldValue) as $rawOldValue => $mappingList){
			$first = array_shift($mappingList);
			foreach(Utils::stringifyKeys($first->new->getStates()) as $newPropertyName => $newPropertyValue){
				if(isset($addedProperties[$newPropertyName])){
					continue;
				}
				foreach($mappingList as $pair){
					if(!($pair->new->getState($newPropertyName)?->equals($newPropertyValue) ?? false)){
						continue 2;
					}
				}
				$candidateNewPropertyNames[$newPropertyName][$rawOldValue] = $newPropertyValue;
			}
		}

		if(count($candidateNewPropertyNames) === 0){
			$removedProperties[$oldPropertyName] = $oldPropertyName;
		}elseif(count($candidateNewPropertyNames) === 1){
			$newPropertyName = array_key_first($candidateNewPropertyNames);
			$newPropertyValues = $candidateNewPropertyNames[$newPropertyName];

			if($oldPropertyName !== $newPropertyName){
				$renamedProperties[$oldPropertyName] = $newPropertyName;
			}

			foreach(Utils::stringifyKeys($newPropertyValues) as $rawOldValue => $newPropertyValue){
				if(!$newPropertyValue->equals($oldPropertyValues[$rawOldValue])){
					$remappedPropertyValues[$oldPropertyName][$rawOldValue] = $newPropertyValue;
				}
			}
		}else{
			$split = true;
			if(isset($candidateNewPropertyNames[$oldPropertyName])){
				$changedValues = false;
				foreach(Utils::stringifyKeys($candidateNewPropertyNames[$oldPropertyName]) as $rawOldValue => $newPropertyValue){
					if(!$newPropertyValue->equals($oldPropertyValues[$rawOldValue])){
						$changedValues = true;
						break;
					}
				}
				if(!$changedValues){
					$split = false;
				}
			}
			if($split){
				\GlobalLogger::get()->warning(
					"Multiple new properties (" . (implode(", ", array_keys($candidateNewPropertyNames))) . ") are correlated with $oldName property $oldPropertyName, processing as remaps instead"
				);
				return false;
			}else{
			}
		}
	}

	if(count($uniqueNewIds) > 1){
		$flattenedProperty = null;
		$flattenedPropertyType = null;
		$flattenedPropertyMap = [];
		foreach($removedProperties as $removedProperty){
			$valueMap = [];
			foreach($upgradeTable as $pair){
				$oldValue = $pair->old->getState($removedProperty);
				if($oldValue === null){
					throw new AssumptionFailedError("We already checked that all states had consistent old properties");
				}
				if(!checkFlattenPropertySuitability($oldValue, $flattenedPropertyType, $pair->new->getName(), $valueMap)){
					continue 2;
				}
			}

			$flattenedProperty = $removedProperty;
			$flattenedPropertyMap = $valueMap;
			break;
		}

		if($flattenedProperty === null){
			return false;
		}
		if($flattenedPropertyType === null){
			throw new AssumptionFailedError("This should never happen at this point");
		}

		$result->flattenedProperties[$oldName] = buildFlattenPropertyRule($flattenedPropertyMap, $flattenedProperty, $flattenedPropertyType);
		unset($removedProperties[$flattenedProperty]);
	}

	if(count($remappedPropertyValues) !== 0){
		foreach(Utils::stringifyKeys($remappedPropertyValues) as $oldPropertyName => $propertyValues){
			foreach(Utils::stringifyKeys($propertyValues) as $rawOldValue => $newPropertyValue){
				$oldPropertyValue = $oldProperties[$oldPropertyName][$rawOldValue];
				$result->remappedPropertyValues[$oldName][$oldPropertyName][] = new BlockStateUpgradeSchemaValueRemap(
					$oldPropertyValue,
					$newPropertyValue
				);
			}
		}
	}
	if(count($addedProperties) !== 0){
		$result->addedProperties[$oldName] = $addedProperties;
	}
	if(count($removedProperties) !== 0){
		$result->removedProperties[$oldName] = array_values($removedProperties);
	}
	if(count($renamedProperties) !== 0){
		$result->renamedProperties[$oldName] = $renamedProperties;
	}

	return true;
}

function findCommonPrefix(array $strings) : string{
	if(count($strings) === 0){
		return "";
	}
	sort($strings, SORT_STRING);

	$first = $strings[array_key_first($strings)];
	$last = $strings[array_key_last($strings)];

	$maxLength = min(strlen($first), strlen($last));
	for($i = 0; $i < $maxLength; ++$i){
		if($first[$i] !== $last[$i]){
			return substr($first, 0, $i);
		}
	}

	return substr($first, 0, $maxLength);
}

function findCommonSuffix(array $strings) : string{
	$reversed = array_map(strrev(...), $strings);

	return strrev(findCommonPrefix($reversed));
}

function checkFlattenPropertySuitability(Tag $oldValue, ?string &$expectedType, string $actualNewId, array &$valueToIdMap) : bool{
	if(!$oldValue instanceof ByteTag && !$oldValue instanceof IntTag && !$oldValue instanceof StringTag){
		return false;
	}
	if($expectedType === null){
		$expectedType = get_class($oldValue);
	}elseif(!$oldValue instanceof $expectedType){
		return false;
	}

	$rawValue = (string) $oldValue->getValue();
	$existingNewId = $valueToIdMap[$rawValue] ?? null;
	if($existingNewId !== null && $existingNewId !== $actualNewId){
		return false;
	}
	$valueToIdMap[$rawValue] = $actualNewId;

	return true;
}

function buildFlattenPropertyRule(array $valueToId, string $propertyName, string $propertyType) : BlockStateUpgradeSchemaFlattenInfo{
	$ids = array_values($valueToId);

	$idPrefix = findCommonPrefix($ids);
	$idSuffix = findCommonSuffix($ids);
	if(strlen($idSuffix) < 2){
		$idSuffix = "";
	}

	$valueMap = [];
	foreach(Utils::stringifyKeys($valueToId) as $value => $newId){
		$newValue = substr($newId, strlen($idPrefix), $idSuffix !== "" ? -strlen($idSuffix) : null);
		if($newValue !== $value){
			$valueMap[$value] = $newValue;
		}
	}

	$allNumeric = true;
	if(count($valueMap) > 0){
		foreach(Utils::stringifyKeys($valueMap) as $value => $newValue){
			if(!is_numeric($value)){
				$allNumeric = false;
				break;
			}
		}
		if($allNumeric){
			$valueMap["dummy"] = "map_not_list";
		}
	}

	return new BlockStateUpgradeSchemaFlattenInfo(
		$idPrefix,
		$propertyName,
		$idSuffix,
		$valueMap,
		$propertyType,
	);
}

function buildFlattenPropertyRules(array $candidateFlattenedValues, array $candidateFlattenPropertyTypes) : array{
	$flattenPropertyRules = [];
	foreach(Utils::stringifyKeys($candidateFlattenedValues) as $propertyName => $filters){
		foreach(Utils::stringifyKeys($filters) as $filter => $valueToId){
			$flattenPropertyRules[$propertyName][$filter] = buildFlattenPropertyRule($valueToId, $propertyName, $candidateFlattenPropertyTypes[$propertyName]);
		}
	}
	ksort($flattenPropertyRules, SORT_STRING);
	return $flattenPropertyRules;
}

function processRemappedStates(array $upgradeTable) : array{
	$unchangedStatesByNewName = [];

	foreach($upgradeTable as $pair){
		if(count($pair->old->getStates()) === 0 || count($pair->new->getStates()) === 0){
			$unchangedStatesByNewName[$pair->new->getName()] = [];
			continue;
		}

		$oldStates = $pair->old->getStates();
		$newStates = $pair->new->getStates();
		if(!isset($unchangedStatesByNewName[$pair->new->getName()])){
			$unchangedStatesByNewName[$pair->new->getName()] = [];
			foreach(Utils::stringifyKeys($oldStates) as $propertyName => $propertyValue){
				if(isset($newStates[$propertyName]) && $newStates[$propertyName]->equals($propertyValue)){
					$unchangedStatesByNewName[$pair->new->getName()][] = $propertyName;
				}
			}
		}else{
			foreach($unchangedStatesByNewName[$pair->new->getName()] as $k => $propertyName){
				if(
					!isset($oldStates[$propertyName]) ||
					!isset($newStates[$propertyName]) ||
					!$oldStates[$propertyName]->equals($newStates[$propertyName])
				){
					unset($unchangedStatesByNewName[$pair->new->getName()][$k]);
				}
			}
		}
	}
	$orderedUnchanged = [];
	foreach(Utils::stringifyKeys($unchangedStatesByNewName) as $newName => $unchangedStates){
		sort($unchangedStates);
		$orderedUnchanged[$newName] = $unchangedStates;
	}
	$unchangedStatesByNewName = $orderedUnchanged;

	$notFlattenedProperties = [];

	$candidateFlattenedValues = [];
	$candidateFlattenedPropertyTypes = [];
	foreach($upgradeTable as $pair){
		foreach(Utils::stringifyKeys($pair->old->getStates()) as $propertyName => $propertyValue){
			if(isset($notFlattenedProperties[$propertyName])){
				continue;
			}

			$filter = $pair->old->getStates();
			foreach($unchangedStatesByNewName[$pair->new->getName()] as $unchangedPropertyName){
				if($unchangedPropertyName === $propertyName){
					$notFlattenedProperties[$propertyName] = true;
					continue 2;
				}
				unset($filter[$unchangedPropertyName]);
			}
			unset($filter[$propertyName]);

			$rawFilter = encodeOrderedProperties($filter);
			$candidateFlattenedValues[$propertyName][$rawFilter] ??= [];
			$expectedType = $candidateFlattenedPropertyTypes[$propertyName] ?? null;
			if(!checkFlattenPropertySuitability($propertyValue, $expectedType, $pair->new->getName(), $candidateFlattenedValues[$propertyName][$rawFilter])){
				$notFlattenedProperties[$propertyName] = true;
				continue;
			}
			$candidateFlattenedPropertyTypes[$propertyName] = $expectedType;
		}
	}
	foreach(Utils::stringifyKeys($candidateFlattenedValues) as $propertyName => $filters){
		foreach($filters as $valuesToIds){
			if(count(array_unique($valuesToIds)) === 1){
				$notFlattenedProperties[$propertyName] = true;
				continue 2;
			}
		}
	}
	foreach(Utils::stringifyKeys($notFlattenedProperties) as $propertyName => $_){
		unset($candidateFlattenedValues[$propertyName]);
	}

	$flattenedProperties = buildFlattenPropertyRules($candidateFlattenedValues, $candidateFlattenedPropertyTypes);
	if(count($flattenedProperties) > 0){
		$flattenProperty = array_key_first($flattenedProperties);
		foreach(Utils::stringifyKeys($flattenedProperties) as $propertyName => $rules){
			if(count($rules) < count($flattenedProperties[$flattenProperty])){
				$flattenProperty = $propertyName;
			}
		}
	}else{
		$flattenProperty = null;
	}

	$list = [];

	foreach($upgradeTable as $pair){
		$oldState = $pair->old->getStates();
		$newState = $pair->new->getStates();

		$cleanedOldState = $oldState;
		$cleanedNewState = $newState;
		$newName = $pair->new->getName();

		foreach($unchangedStatesByNewName[$newName] as $propertyName){
			unset($cleanedOldState[$propertyName]);
			unset($cleanedNewState[$propertyName]);
		}
		ksort($cleanedOldState);
		ksort($cleanedNewState);
		if($flattenProperty !== null){
			$flattenedValue = $cleanedOldState[$flattenProperty] ?? null;
			if(!$flattenedValue instanceof StringTag && !$flattenedValue instanceof IntTag && !$flattenedValue instanceof ByteTag){
				throw new AssumptionFailedError("Non-flattenable type of tag ($newName $flattenProperty) but have " . get_debug_type($flattenedValue));
			}
			unset($cleanedOldState[$flattenProperty]);
		}
		$rawOldState = encodeOrderedProperties($cleanedOldState);
		$newNameRule = $flattenProperty !== null ?
			$flattenedProperties[$flattenProperty][$rawOldState] ?? throw new AssumptionFailedError("This should always be set") :
			$newName;

		$remap = new BlockStateUpgradeSchemaBlockRemap(
			$cleanedOldState,
			$newNameRule,
			$cleanedNewState,
			$unchangedStatesByNewName[$pair->new->getName()]
		);

		$existing = $list[$rawOldState] ?? null;
		if($existing === null || $existing->equals($remap)){
			$list[$rawOldState] = $remap;
		}else{
			$cleanedNewState2 = $newState;
			$copiedState = [];
			foreach(Utils::stringifyKeys($cleanedNewState2) as $newPropertyName => $newPropertyValue){
				if(isset($oldState[$newPropertyName]) && $oldState[$newPropertyName]->equals($newPropertyValue)){
					$copiedState[] = $newPropertyName;
					unset($cleanedNewState2[$newPropertyName]);
				}
			}

			$fallbackRawFilter = encodeOrderedProperties($oldState);
			if(isset($list[$fallbackRawFilter])){
				throw new AssumptionFailedError("Exact match filter collision for \"" . $pair->old->getName() . "\" - this should never happen");
			}
			$list[$fallbackRawFilter] = new BlockStateUpgradeSchemaBlockRemap(
				$oldState,
				$newName,
				$cleanedNewState2,
				$copiedState
			);
			\GlobalLogger::get()->warning("Couldn't calculate an unambiguous partial remappedStates filter for some states of \"" . $pair->old->getName() . "\" - falling back to exact match");
			\GlobalLogger::get()->warning("The schema should still work, but may be larger than desired");
		}
	}

	usort($list, function(BlockStateUpgradeSchemaBlockRemap $a, BlockStateUpgradeSchemaBlockRemap $b) : int{
		return count($b->oldState) <=> count($a->oldState);
	});
	return $list;
}

function generateBlockStateUpgradeSchema(array $upgradeTable) : BlockStateUpgradeSchema{
	$foundVersion = -1;
	foreach(Utils::stringifyKeys($upgradeTable) as $blockStateMappings){
		foreach($blockStateMappings as $mapping){
			if($foundVersion === -1 || $mapping->new->getVersion() === $foundVersion){
				$foundVersion = $mapping->new->getVersion();
			}else{
				$logger = \GlobalLogger::get();
				$logger->emergency("Mismatched upgraded versions found: $foundVersion and " . $mapping->new->getVersion());
				$logger->emergency("Mismatched old state: " . $mapping->old->toNbt());
				$logger->emergency("Mismatched new state: " . $mapping->new->toNbt());
				$logger->emergency("This is probably because the game didn't recognize the input blockstate, so it was returned unchanged.");
				$logger->emergency("This is usually because the block is locked behind an experimental toggle that isn't enabled on the world you used when generating this upgrade table.");
				$logger->emergency("You can test this in a vanilla game using the /give or /setblock commands to try and acquire the block. Keep trying different experiments until you find the right one.");

				exit(1);
			}
		}
	}

	$result = new BlockStateUpgradeSchema(
		($foundVersion >> 24) & 0xff,
		($foundVersion >> 16) & 0xff,
		($foundVersion >> 8) & 0xff,
		($foundVersion & 0xff),
		0
	);
	foreach(Utils::stringifyKeys($upgradeTable) as $oldName => $blockStateMappings){
		$newNameFound = [];

		foreach($blockStateMappings as $mapping){
			$newName = $mapping->new->getName();
			$newNameFound[$newName] = true;
		}
		if(count($newNameFound) === 1){
			$newName = array_key_first($newNameFound);
			if($newName !== $oldName){
				$result->renamedIds[$oldName] = array_key_first($newNameFound);
			}
			if(!processStateGroup($oldName, $blockStateMappings, $result)){
				throw new \RuntimeException("States with the same ID should be fully consistent");
			}
		}else{
			if(!processStateGroup($oldName, $blockStateMappings, $result)){
				$result->remappedStates[$oldName] = processRemappedStates($blockStateMappings);
			}
		}
	}

	return $result;
}

function testBlockStateUpgradeSchema(array $upgradeTable, BlockStateUpgradeSchema $schema) : bool{
	$dummySchema = new BlockStateUpgradeSchema($schema->maxVersionMajor, $schema->maxVersionMinor, $schema->maxVersionPatch, $schema->maxVersionRevision, $schema->getSchemaId() + 1);
	$upgrader = new BlockStateUpgrader([$schema, $dummySchema]);

	foreach($upgradeTable as $mappingsByOldName){
		foreach($mappingsByOldName as $mapping){
			$expectedNewState = $mapping->new;

			$actualNewState = $upgrader->upgrade($mapping->old);

			if(!$expectedNewState->equals($actualNewState)){
				\GlobalLogger::get()->error("Expected: " . $expectedNewState->toNbt());
				\GlobalLogger::get()->error("Actual: " . $actualNewState->toNbt());
				return false;
			}
		}
	}

	return true;
}

function cmdGenerate(array $argv) : int{
	$upgradeTableFile = $argv[2];
	$schemaFile = $argv[3];

	$table = loadUpgradeTableFromFile($upgradeTableFile, false);

	ksort($table, SORT_STRING);

	$diff = generateBlockStateUpgradeSchema($table);
	if($diff->isEmpty()){
		\GlobalLogger::get()->warning("All states appear to be the same! No schema generated.");
		return 0;
	}

	if(!testBlockStateUpgradeSchema($table, $diff)){
		\GlobalLogger::get()->error("Generated schema does not produce the results expected by $upgradeTableFile");
		\GlobalLogger::get()->error("This is probably a bug in the schema generation code. Please report this to the developers.");
		return 1;
	}

	file_put_contents(
		$schemaFile,
		json_encode(BlockStateUpgradeSchemaUtils::toJsonModel($diff), JSON_PRETTY_PRINT) . "\n"
	);
	\GlobalLogger::get()->info("Schema file $schemaFile generated successfully.");
	return 0;
}

function cmdTest(array $argv) : int{
	$upgradeTableFile = $argv[2];
	$schemaFile = $argv[3];

	$table = loadUpgradeTableFromFile($upgradeTableFile, false);

	ksort($table, SORT_STRING);

	$schema = BlockStateUpgradeSchemaUtils::loadSchemaFromString(Filesystem::fileGetContents($schemaFile), 0);
	if(!testBlockStateUpgradeSchema($table, $schema)){
		\GlobalLogger::get()->error("Schema $schemaFile does not produce the results predicted by $upgradeTableFile");
		return 1;
	}
	\GlobalLogger::get()->info("Schema $schemaFile is valid according to $upgradeTableFile");

	return 0;
}

function cmdUpdate(array $argv) : int{
	[, , $oldSchemaFile, $oldPaletteFile, $newSchemaFile] = $argv;

	$palette = BlockStateDictionary::loadPaletteFromString(Filesystem::fileGetContents($oldPaletteFile));
	$schema = BlockStateUpgradeSchemaUtils::loadSchemaFromString(Filesystem::fileGetContents($oldSchemaFile), 0);
	$dummySchema = new BlockStateUpgradeSchema($schema->maxVersionMajor, $schema->maxVersionMinor, $schema->maxVersionPatch, $schema->maxVersionRevision, $schema->getSchemaId() + 1);
	$upgrader = new BlockStateUpgrader([$schema, $dummySchema]);

	$tags = [];
	foreach($palette as $stateData){
		$tags[] = new TreeRoot($stateData->toNbt());
		$tags[] = new TreeRoot($upgrader->upgrade($stateData)->toNbt());
	}

	$upgradeTable = buildUpgradeTableFromData($tags, false);
	$newSchema = generateBlockStateUpgradeSchema($upgradeTable);

	if(!testBlockStateUpgradeSchema($upgradeTable, $newSchema)){
		\GlobalLogger::get()->error("Updated schema does not produce the expected results!");
		\GlobalLogger::get()->error("This is probably a bug in the schema generation code. Please report this to the developers.");
		return 1;
	}

	file_put_contents(
		$newSchemaFile,
		json_encode(BlockStateUpgradeSchemaUtils::toJsonModel($newSchema), JSON_PRETTY_PRINT) . "\n"
	);
	\GlobalLogger::get()->info("Schema file $newSchemaFile updated to new format (from $oldSchemaFile) successfully.");
	return 0;
}

function cmdUpdateAll(array $argv) : int{
	$oldPaletteFilenames = [
		'1.9.0' => '1.09.0',
		'1.19.50' => '1.19.50.23_beta',
		'1.19.60' => '1.19.60.26_beta',
		'1.19.70' => '1.19.70.26_beta',
		'1.19.80' => '1.19.80.24_beta',
	];
	$schemaDir = $argv[2];
	$paletteArchiveDir = $argv[3];

	$schemaFileNames = scandir($schemaDir);
	if($schemaFileNames === false){
		\GlobalLogger::get()->error("Failed to read schema directory $schemaDir");
		return 1;
	}
	foreach($schemaFileNames as $file){
		$schemaFile = Path::join($schemaDir, $file);
		if(!file_exists($schemaFile) || is_dir($schemaFile)){
			continue;
		}

		if(preg_match('/^\d{4}_(.+?)_to_(.+?).json/', $file, $matches) !== 1){
			continue;
		}
		$oldPaletteFile = Path::join($paletteArchiveDir, ($oldPaletteFilenames[$matches[1]] ?? $matches[1]) . '.nbt');

		if(cmdUpdate([$argv[0], "update", $schemaFile, $oldPaletteFile, $schemaFile]) !== 0){
			return 1;
		}
	}

	\GlobalLogger::get()->info("All schemas updated successfully.");
	return 0;
}

function cmdDumpTable(array $argv) : int{
	$tableFile = $argv[2];
	$outputFile = $argv[3];

	$output = fopen($outputFile, 'wb');
	if($output === false){
		fwrite(STDERR, "Failed to open output file: $outputFile\n");
		return 1;
	}

	$table = loadUpgradeTableFromFile($tableFile, reverse: false);
	ksort($table, SORT_STRING);

	foreach(Utils::stringifyKeys($table) as $oldName => $mappings){
		fwrite($output, "---------- MAPPING LIST: $oldName ----------\n");
		foreach($mappings as $mapping){
			$oldNbt = $mapping->old->toVanillaNbt();
			$oldNbt->setInt("version", $mapping->new->getVersion());

			fwrite($output, "OLD: " . $mapping->old->toVanillaNbt() . "\n");
			if(!$oldNbt->equals($mapping->new->toVanillaNbt())){
				fwrite($output, "NEW: " . $mapping->new->toVanillaNbt() . "\n");
			}else{
				fwrite($output, "NEW: version bump only (" . $mapping->new->getVersion() . ")\n");
			}
			fwrite($output, "-----\n");
		}
	}

	fclose($output);
	\GlobalLogger::get()->info("Table dump file $outputFile generated successfully.");
	return 0;
}

function main(array $argv) : int{
	$options = [
		"generate" => [["palette upgrade table file", "schema output file"], cmdGenerate(...)],
		"test" => [["palette upgrade table file", "schema output file"], cmdTest(...)],
		"update" => [["schema input file", "old palette file", "updated schema output file"], cmdUpdate(...)],
		"update-all" => [["schema folder", "path to BlockPaletteArchive"], cmdUpdateAll(...)],
		"dump-table" => [["palette upgrade table file", "txt output file"], cmdDumpTable(...)]
	];

	$selected = $argv[1] ?? null;
	if($selected === null || !isset($options[$selected])){
		fwrite(STDERR, "Available commands:\n");
		foreach($options as $command => [$args, $callback]){
			fwrite(STDERR, " - $command " . implode(" ", array_map(fn(string $a) => "<$a>", $args)) . "\n");
		}
		return 1;
	}

	$callback = $options[$selected][1];
	if(count($argv) !== count($options[$selected][0]) + 2){
		fwrite(STDERR, "Usage: {$argv[0]} $selected " . implode(" ", array_map(fn(string $a) => "<$a>", $options[$selected][0])) . "\n");
		return 1;
	}
	return $callback($argv);
}

exit(main($argv ?? []));
