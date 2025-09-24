<?php
session_start();

require_once 'koneksi.php';

// Cek apakah parameter file ada
if (!isset($_GET['file']) || empty($_GET['file'])) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

$file_path = $_GET['file'];

// Validasi path file untuk mencegah directory traversal
$base_dir = 'uploads/products/';
$real_base_dir = realpath($base_dir);
$real_file_path = realpath($file_path);

if ($real_file_path === false || strpos($real_file_path, $real_base_dir) !== 0) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

// Cek apakah file ada
if (!file_exists($file_path)) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

// Ambil informasi file
$file_name = basename($file_path);
$file_size = filesize($file_path);
$file_type = mime_content_type($file_path);

// Set header untuk download
header('Content-Description: File Transfer');
header('Content-Type: ' . $file_type);
header('Content-Disposition: attachment; filename="' . $file_name . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $file_size);

// Baca dan output file
readfile($file_path);
exit;
