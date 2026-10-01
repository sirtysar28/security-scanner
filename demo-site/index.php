<?php
/**
 * demo-site: website tiruan BERISI files berbahaya untuk menguji scanner.
 * JANGAN pernah menaruh folder ini di server produksi / webroot publik.
 */

// File normal — tidak boleh memicu apa pun.
require __DIR__.'/includes/functions.php';

echo render_page('Demo Website', 'Selamat datang di website demo.');
