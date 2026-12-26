<?php

declare(strict_types=1);

foreach(["chunkutils2", "chunklight", "fastnoise", "packetbatch", "encoding", "libdeflate", "crypto", "pmmpthread", "leveldb"] as $name){
	if(!extension_loaded($name)){
		throw new RuntimeException("Missing extension: " . $name);
	}
	echo $name, " ", phpversion($name), PHP_EOL;
}
foreach(["chunklight_calculate", "chunklight_propagate", "fastnoise_simplex3d", "packetbatch_broadcast", "packetbatch_encode"] as $name){
	if(!function_exists($name)){
		throw new RuntimeException("Missing native function: " . $name);
	}
}
if(!class_exists(PacketBatchEncryptor::class, false) || !class_exists(pmmp\encoding\ByteBufferWriter::class, false)){
	throw new RuntimeException("Missing packet encryption or encoding classes");
}
$payload = packetbatch_encode([["a", "bc"]], [], 6, 0)[0];
if($payload[0] !== "\x00" || gzinflate(substr($payload, 1)) !== "\x01a\x02bc"){
	throw new RuntimeException("Invalid compressed packet batch");
}
