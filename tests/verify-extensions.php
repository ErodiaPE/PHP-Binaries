<?php

declare(strict_types=1);

$versions = ["chunkutils2" => "0.3.7", "chunklight" => "0.1.0", "fastnoise" => "0.2.0", "packetbatch" => "0.3.2", "nbt" => "0.1.1", "leveldb" => "0.5.0"];
if((PHP_OS_FAMILY === "Linux" && PHP_VERSION_ID < 80600) || (PHP_OS_FAMILY === "Windows" && PHP_VERSION_ID >= 80500 && PHP_VERSION_ID < 80600)){
	$versions["worldgen"] = "0.1.5";
}
foreach($versions as $name => $version){
	if(phpversion($name) !== $version){
		throw new RuntimeException("Expected $name $version, got " . (phpversion($name) ?: "missing"));
	}
}
if(isset($versions["worldgen"])){
	foreach(["overworld", "nether", "end"] as $dimension){
		$chunk = erodia_worldgen_chunk($dimension, 12345, true, 0, 0);
		if(!str_starts_with($chunk, "EWG1") || strlen($chunk) <= 4){
			throw new RuntimeException("Invalid worldgen chunk for $dimension");
		}
	}
}
foreach([...array_keys($versions), "encoding", "libdeflate", "crypto", "pmmpthread"] as $name){
	if(!extension_loaded($name)){
		throw new RuntimeException("Missing extension: " . $name);
	}
	echo $name, " ", phpversion($name), PHP_EOL;
}
foreach(["chunklight_calculate", "chunklight_propagate", "fastnoise_simplex3d", "fastnoise_normal_terrain", "packetbatch_broadcast", "packetbatch_encode", "packetbatch_decode", "nbt_read", "nbt_write"] as $name){
	if(!function_exists($name)){
		throw new RuntimeException("Missing native function: " . $name);
	}
}
if(!class_exists(PacketBatchEncryptor::class, false) || !class_exists(PacketBatchDecryptor::class, false) || !class_exists(pmmp\encoding\ByteBufferWriter::class, false)){
	throw new RuntimeException("Missing packet encryption or encoding classes");
}
if(!defined("LEVELDB_HAS_ASYNC_WRITE") || !method_exists(LevelDB::class, "writeAsync") || !method_exists(LevelDB::class, "flushAsync") || !method_exists(LevelDB::class, "prefetchAsync")){
	throw new RuntimeException("Missing LevelDB async support");
}
$payload = packetbatch_encode([["a", "bc"]], [], 6, 0)[0];
if($payload[0] !== "\x00" || gzinflate(substr($payload, 1)) !== "\x01a\x02bc"){
	throw new RuntimeException("Invalid compressed packet batch");
}
$decoded = packetbatch_decode($payload, null, true, 0, 1024 * 1024, 500);
if($decoded !== ["a", "bc"]){
	throw new RuntimeException("Invalid packetbatch_decode roundtrip");
}
