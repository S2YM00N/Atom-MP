<?php

declare(strict_types=1);

namespace pocketmine\server_phar_stub;

use function clearstatcache;
use function copy;
use function dirname;
use function filesize;
use function is_readable;
use function define;
use function fclose;
use function fflush;
use function flock;
use function fopen;
use function fwrite;
use function getmypid;
use function hrtime;
use function is_dir;
use function is_file;
use function mkdir;
use function number_format;
use function str_replace;
use function stream_get_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;
use const DIRECTORY_SEPARATOR;
use const LOCK_EX;
use const LOCK_NB;
use const LOCK_UN;

function preparePharCacheDirectory() : string{
	clearstatcache();

	$i = 0;
	do{
		$tmpPath = sys_get_temp_dir() . '/PocketMine-MP-phar-cache.' . $i;
		$i++;
	}while(is_file($tmpPath));
	if(!@mkdir($tmpPath) && !is_dir($tmpPath)){
		throw new \RuntimeException("Failed to create temporary directory $tmpPath. Please ensure the disk has enough space and that the current user has permission to write to this location.");
	}

	return $tmpPath;
}

function cleanupPharCache(string $tmpPath) : void{
	clearstatcache();

	foreach(new \RegexIterator(
		new \FilesystemIterator(
			$tmpPath,
			\FilesystemIterator::CURRENT_AS_PATHNAME | \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::UNIX_PATHS
		),
		'/(.+)\.lock$/',
		\RegexIterator::GET_MATCH
	) as $matches){
		$lockFilePath = $matches[0];
		$baseTmpPath = $matches[1];

		$file = @fopen($lockFilePath, "rb");
		if($file === false){
			continue;
		}

		if(flock($file, LOCK_EX | LOCK_NB)){
			flock($file, LOCK_UN);
			fclose($file);

			unlink($lockFilePath);
			unlink($baseTmpPath . ".tar");
			unlink($baseTmpPath);
			echo "Deleted stale phar cache at $baseTmpPath\n";
		}else{
			$pid = stream_get_contents($file);
			fclose($file);

			echo "Phar cache at $baseTmpPath is still in use by PID $pid\n";
		}
	}
}

final class BrokenPharException extends \RuntimeException{}

function convertPharToTar(string $tmpName, string $pharPath) : string{
	$tmpPharPath = $tmpName . ".phar";
	clearstatcache();
	$size = @filesize($pharPath);
	if(!@copy($pharPath, $tmpPharPath) || $size === false || @filesize($tmpPharPath) !== $size){
		@unlink($tmpPharPath);
		throw new \RuntimeException("Could not copy $pharPath to " . dirname($tmpPharPath) . ". Check that the disk has enough free space.");
	}

	try{
		$phar = new \Phar($tmpPharPath);
	}catch(\UnexpectedValueException $e){
		@unlink($tmpPharPath);
		throw new BrokenPharException($e->getMessage(), 0, $e);
	}
	$phar->convertToData(\Phar::TAR, \Phar::NONE);
	unset($phar);
	\Phar::unlinkArchive($tmpPharPath);

	return $tmpName . ".tar";
}

function lockPharCache(string $lockFilePath) : void{
	static $lockFiles = [];

	$lockFile = fopen($lockFilePath, "wb");
	if($lockFile === false){
		throw new \RuntimeException("Failed to open temporary file");
	}
	flock($lockFile, LOCK_EX);
	fwrite($lockFile, (string) getmypid());
	fflush($lockFile);
	$lockFiles[$lockFilePath] = $lockFile;
}

function preparePharCache(string $tmpPath, string $pharPath) : string{
	clearstatcache();

	$tmpName = tempnam($tmpPath, "PMMP");
	if($tmpName === false){
		throw new \RuntimeException("Failed to create temporary file");
	}

	lockPharCache($tmpName . ".lock");
	try{
		return convertPharToTar($tmpName, $pharPath);
	}catch(\Throwable $e){
		@unlink($tmpName);
		throw $e;
	}
}

$tmpDir = preparePharCacheDirectory();
cleanupPharCache($tmpDir);
echo "Preparing PocketMine-MP.phar decompressed cache...\n";
$start = hrtime(true);
try{
	$cacheName = preparePharCache($tmpDir, __FILE__);
}catch(BrokenPharException $e){
	$size = @filesize(__FILE__);
	echo "\n[Atom-MP] " . __FILE__ . " is damaged (" . ($size === false ? "?" : $size) . " bytes): " . $e->getMessage() . "\n";
	echo "[Atom-MP] Plik " . __FILE__ . " jest uszkodzony. Pobierz Atom-MP.phar ponownie z https://github.com/S2YM00N/Atom-MP/releases/latest i wgraj go w trybie binarnym.\n";
	$backup = __FILE__ . ".bak";
	if(!is_file($backup) || !is_readable($backup)){
		exit(1);
	}
	echo "[Atom-MP] Starting the previous version from / Uruchamiam poprzednia wersje z $backup\n\n";
	$cacheName = preparePharCache($tmpDir, $backup);
}
echo "Cache ready at $cacheName in " . number_format((hrtime(true) - $start) / 1e9, 2) . "s\n";

define('pocketmine\ORIGINAL_PHAR_PATH', __FILE__);
require 'phar://' . str_replace(DIRECTORY_SEPARATOR, '/', $cacheName) . '/src/PocketMine.php';
