<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once 'koneksi.php';

// Cek aksi yang diminta
$action = isset($_POST['id']) ? 'edit' : 'add';

if ($action === 'add') {
    // Proses tambah produk
    $sku = $conn->real_escape_string($_POST['sku']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    $harga_jual = (float)$_POST['harga_jual'];
    $harga_beli = !empty($_POST['harga_beli']) ? (float)$_POST['harga_beli'] : null;
    $stok = (int)$_POST['stok'];

    // Cek apakah SKU sudah ada
    $check_sku = "SELECT id FROM products WHERE sku = ?";
    $stmt = $conn->prepare($check_sku);
    $stmt->bind_param("s", $sku);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['message'] = "SKU sudah digunakan!";
        $_SESSION['message_type'] = "danger";
        header('Location: product_form.php');
        exit;
    }

    $stmt->close();

    // Proses upload gambar
    $gambar_path = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['gambar']['name'];
        $file_size = $_FILES['gambar']['size'];
        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_type = $_FILES['gambar']['type'];

        // Cek tipe file
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['message'] = "Tipe file tidak diizinkan! Hanya JPG dan PNG yang diperbolehkan.";
            $_SESSION['message_type'] = "danger";
            header('Location: product_form.php');
            exit;
        }

        // Cek ukuran file (max 2MB)
        if ($file_size > 2097152) {
            $_SESSION['message'] = "Ukuran file terlalu besar! Maksimal 2MB.";
            $_SESSION['message_type'] = "danger";
            header('Location: product_form.php');
            exit;
        }

        // Buat nama file unik
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_file_name = 'product_' . time() . '.' . $file_ext;
        $upload_dir = 'uploads/products/';

        // Buat folder jika belum ada
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Pindahkan file
        $upload_path = $upload_dir . $new_file_name;
        if (move_uploaded_file($file_tmp, $upload_path)) {
            $gambar_path = $upload_path;
        }
    }

    // Insert data ke database
    $insert_query = "INSERT INTO products (sku, nama, category_id, deskripsi, harga_jual, harga_beli, stok, gambar_path) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("ssisddis", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Produk berhasil ditambahkan!";
        $_SESSION['message_type'] = "success";
        header('Location: products.php');
        exit;
    } else {
        $_SESSION['message'] = "Gagal menambahkan produk!";
        $_SESSION['message_type'] = "danger";
        header('Location: product_form.php');
        exit;
    }

    $stmt->close();
} else if ($action === 'edit') {
    // Proses edit produk
    $product_id = (int)$_POST['id'];
    $sku = $conn->real_escape_string($_POST['sku']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    $harga_jual = (float)$_POST['harga_jual'];
    $harga_beli = !empty($_POST['harga_beli']) ? (float)$_POST['harga_beli'] : null;
    $stok = (int)$_POST['stok'];
    $current_image = $_POST['current_image'];

    // Cek apakah SKU sudah ada (kecuali untuk produk ini sendiri)
    $check_sku = "SELECT id FROM products WHERE sku = ? AND id != ?";
    $stmt = $conn->prepare($check_sku);
    $stmt->bind_param("si", $sku, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $_SESSION['message'] = "SKU sudah digunakan!";
        $_SESSION['message_type'] = "danger";
        header('Location: product_form.php?id=' . $product_id);
        exit;
    }

    $stmt->close();

    // Proses upload gambar baru jika ada
    $gambar_path = $current_image;
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['gambar']['name'];
        $file_size = $_FILES['gambar']['size'];
        $file_tmp = $_FILES['gambar']['tmp_name'];
        $file_type = $_FILES['gambar']['type'];

        // Cek tipe file
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['message'] = "Tipe file tidak diizinkan! Hanya JPG dan PNG yang diperbolehkan.";
            $_SESSION['message_type'] = "danger";
            header('Location: product_form.php?id=' . $product_id);
            exit;
        }

        // Cek ukuran file (max 2MB)
        if ($file_size > 2097152) {
            $_SESSION['message'] = "Ukuran file terlalu besar! Maksimal 2MB.";
            $_SESSION['message_type'] = "danger";
            header('Location: product_form.php?id=' . $product_id);
            exit;
        }

        // Buat nama file unik
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_file_name = 'product_' . time() . '.' . $file_ext;
        $upload_dir = 'uploads/products/';

        // Buat folder jika belum ada
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Hapus gambar lama jika ada
        if (!empty($current_image) && file_exists($current_image)) {
            unlink($current_image);
        }

        // Pindahkan file
        $upload_path = $upload_dir . $new_file_name;
        if (move_uploaded_file($file_tmp, $upload_path)) {
            $gambar_path = $upload_path;
        }
    }

    // Update data di database
    $update_query = "UPDATE products SET 
                    sku = ?, 
                    nama = ?, 
                    category_id = ?, 
                    deskripsi = ?, 
                    harga_jual = ?, 
                    harga_beli = ?, 
                    stok = ?, 
                    gambar_path = ? 
                    WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssisddisi", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path, $product_id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Produk berhasil diperbarui!";
        $_SESSION['message_type'] = "success";
        header('Location: products.php');
        exit;
    } else {
        $_SESSION['message'] = "Gagal memperbarui produk!";
        $_SESSION['message_type'] = "danger";
        header('Location: product_form.php?id=' . $product_id);
        exit;
    }

    $stmt->close();
}

$conn->close();
