<?php

declare(strict_types=1);

namespace pocketmine\atom;

use function array_is_list;
use function array_key_exists;
use function array_slice;
use function array_values;
use function basename;
use function array_splice;
use function count;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function is_array;
use function is_file;
use function ltrim;
use function max;
use function min;
use function preg_match;
use function rtrim;
use function str_repeat;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;
use function yaml_parse;

final class ConfigUpdater{

	public static function updateOnce(string $file, string $template, string $marker, \Logger $logger) : void{
		$current = @file_get_contents($marker);
		if($current !== false && trim($current) === AtomGuard::VERSION){
			return;
		}
		$added = self::update($file, $template, $logger);
		if($added > 0){
			$name = basename($file);
			$logger->notice(AtomLang::isPl()
				? "Zaktualizowano " . $name . ": dodano " . $added . " nowych opcji (kopia: " . $name . ".bak)"
				: "Updated " . $name . ": added " . $added . " new options (backup: " . $name . ".bak)");
		}
		@file_put_contents($marker, AtomGuard::VERSION);
	}

	public static function update(string $file, string $template, \Logger $logger) : int{
		if(!is_file($file) || !is_file($template)){
			return 0;
		}
		$userText = file_get_contents($file);
		$templateText = file_get_contents($template);
		if($userText === false || $templateText === false){
			return 0;
		}
		try{
			$result = self::merge($userText, $templateText);
		}catch(\Throwable $e){
			$logger->warning("Atom config update skipped for " . $file . ": " . $e->getMessage());
			return 0;
		}
		if($result === null){
			return 0;
		}
		[$text, $added] = $result;
		@file_put_contents($file . ".bak", $userText);
		if(@file_put_contents($file, $text) === false){
			return 0;
		}
		return $added;
	}

	public static function merge(string $userText, string $templateText) : ?array{
		$userData = @yaml_parse(self::normalize($userText));
		$templateData = @yaml_parse(self::normalize($templateText));
		if(!is_array($templateData)){
			return null;
		}
		if(!is_array($userData)){
			if(trim($userText) !== ""){
				return null;
			}
			$userData = [];
		}
		$userLines = explode("\n", self::normalize($userText));
		$templateLines = explode("\n", self::normalize($templateText));
		$templateEntries = self::entries($templateLines);
		$added = 0;
		$skipPrefix = null;
		foreach($templateEntries as $entry){
			$path = $entry["path"];
			if($skipPrefix !== null && self::isUnder($path, $skipPrefix)){
				continue;
			}
			$skipPrefix = null;
			$parentPath = array_slice($path, 0, -1);
			$key = $path[count($path) - 1];
			$templateParent = self::get($templateData, $parentPath, $found);
			if(!$found || !is_array($templateParent) || ($templateParent !== [] && array_is_list($templateParent))){
				continue;
			}
			$userParent = self::get($userData, $parentPath, $parentFound);
			if(!$parentFound){
				continue;
			}
			if($userParent !== null && !is_array($userParent)){
				$skipPrefix = $path;
				continue;
			}
			if(is_array($userParent) && $userParent !== [] && array_is_list($userParent)){
				$skipPrefix = $path;
				continue;
			}
			if(is_array($userParent) && array_key_exists($key, $userParent)){
				$templateValue = $templateData;
				foreach($path as $p){
					$templateValue = $templateValue[$p];
				}
				if(!is_array($templateValue) || ($templateValue !== [] && array_is_list($templateValue)) || ($userParent[$key] !== null && !is_array($userParent[$key]))){
					$skipPrefix = $path;
				}
				continue;
			}
			$block = self::templateBlock($templateLines, $templateEntries, $entry);
			$userEntries = self::entries($userLines);
			if($parentPath === []){
				$insertAt = self::lastContentLine($userLines, 0, count($userLines) - 1, -1) + 1;
				$delta = 0;
			}else{
				$parentEntry = self::find($userEntries, $parentPath);
				$templateParentEntry = self::find($templateEntries, $parentPath);
				if($parentEntry === null || $templateParentEntry === null){
					$skipPrefix = $path;
					continue;
				}
				$insertAt = self::blockEnd($userLines, $parentEntry) + 1;
				$delta = $parentEntry["indent"] - $templateParentEntry["indent"];
			}
			$insert = [];
			if($entry["indent"] === 0 && $insertAt > 0 && trim($userLines[$insertAt - 1] ?? "") !== ""){
				$insert[] = "";
			}
			foreach($block as $line){
				$insert[] = self::reindent($line, $delta);
			}
			array_splice($userLines, $insertAt, 0, $insert);
			$candidate = @yaml_parse(implode("\n", $userLines));
			if(!is_array($candidate)){
				return null;
			}
			$userData = $candidate;
			$skipPrefix = $path;
			++$added;
		}
		if($added === 0){
			return null;
		}
		$text = implode("\n", $userLines);
		$check = @yaml_parse($text);
		$original = @yaml_parse(self::normalize($userText));
		if(!is_array($check) || (is_array($original) && !self::contains($check, $original))){
			return null;
		}
		return [rtrim($text, "\n") . "\n", $added];
	}

	private static function normalize(string $text) : string{
		return str_replace(["\r\n", "\r"], "\n", $text);
	}

	private static function entries(array $lines) : array{
		$entries = [];
		$stack = [];
		foreach($lines as $i => $line){
			if(preg_match('/^( *)("[^"]*"|\'[^\']*\'|[^\s#\'"\-][^:#]*?)\s*:(\s|$)/', $line, $m) !== 1){
				continue;
			}
			$indent = strlen($m[1]);
			$key = $m[2];
			if((str_starts_with($key, '"') || str_starts_with($key, "'")) && strlen($key) >= 2){
				$key = substr($key, 1, -1);
			}
			while($stack !== [] && $stack[count($stack) - 1]["indent"] >= $indent){
				unset($stack[count($stack) - 1]);
				$stack = array_values($stack);
			}
			$path = [];
			foreach($stack as $s){
				$path[] = $s["key"];
			}
			$path[] = $key;
			$entry = ["indent" => $indent, "key" => $key, "line" => $i, "path" => $path];
			$entries[] = $entry;
			$stack[] = $entry;
		}
		return $entries;
	}

	private static function find(array $entries, array $path) : ?array{
		foreach($entries as $entry){
			if($entry["path"] === $path){
				return $entry;
			}
		}
		return null;
	}

	private static function isUnder(array $path, array $prefix) : bool{
		return count($path) > count($prefix) && array_slice($path, 0, count($prefix)) === $prefix;
	}

	private static function get(array $data, array $path, ?bool &$found) : mixed{
		$found = true;
		$value = $data;
		foreach($path as $p){
			if(!is_array($value) || !array_key_exists($p, $value)){
				$found = false;
				return null;
			}
			$value = $value[$p];
		}
		return $value;
	}

	private static function isContent(string $line) : bool{
		$t = ltrim($line, " ");
		return $t !== "" && !str_starts_with($t, "#");
	}

	private static function indentOf(string $line) : int{
		return strlen($line) - strlen(ltrim($line, " "));
	}

	private static function blockEnd(array $lines, array $entry) : int{
		$end = $entry["line"];
		$count = count($lines);
		for($j = $entry["line"] + 1; $j < $count; ++$j){
			$line = $lines[$j];
			if(!self::isContent($line)){
				continue;
			}
			$indent = self::indentOf($line);
			if($indent < $entry["indent"] || ($indent === $entry["indent"] && !str_starts_with(ltrim($line, " "), "- "))){
				break;
			}
			$end = $j;
		}
		return $end;
	}

	private static function lastContentLine(array $lines, int $from, int $to, int $default) : int{
		for($j = $to; $j >= $from; --$j){
			if(trim($lines[$j]) !== ""){
				return $j;
			}
		}
		return $default;
	}

	private static function templateBlock(array $lines, array $entries, array $entry) : array{
		$start = $entry["line"];
		for($j = $entry["line"] - 1; $j >= 0; --$j){
			$t = ltrim($lines[$j], " ");
			if($t !== "" && str_starts_with($t, "#") && self::indentOf($lines[$j]) === $entry["indent"]){
				$start = $j;
				continue;
			}
			break;
		}
		$end = self::blockEnd($lines, $entry);
		return array_slice($lines, $start, $end - $start + 1);
	}

	private static function reindent(string $line, int $delta) : string{
		if($delta === 0 || trim($line) === ""){
			return $line;
		}
		if($delta > 0){
			return str_repeat(" ", $delta) . $line;
		}
		$remove = max(0, min(-$delta, self::indentOf($line)));
		return substr($line, $remove);
	}

	private static function contains(array $haystack, array $needle) : bool{
		foreach($needle as $k => $v){
			if(!array_key_exists($k, $haystack)){
				return false;
			}
			if(is_array($v)){
				if(!is_array($haystack[$k]) || !self::contains($haystack[$k], $v)){
					return false;
				}
			}elseif($haystack[$k] !== $v && !($v === null && is_array($haystack[$k]))){
				return false;
			}
		}
		return true;
	}
}
