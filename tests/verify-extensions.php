<?php

declare(strict_types=1);

foreach(["chunkutils2", "chunklight", "fastnoise", "packetbatch", "nbt", "encoding", "libdeflate", "crypto", "pmmpthread", "leveldb"] as $name){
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
if(version_compare((string) phpversion("packetbatch"), "0.3.2", "<")){
	throw new RuntimeException("Expected packetbatch 0.3.2 or newer");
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
