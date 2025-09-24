<?php
session_start();

require_once 'koneksi.php';

// Cek apakah keranjang belanja kosong
if (empty($_SESSION['cart'])) {
    $_SESSION['message'] = "Keranjang belanja kosong!";
    $_SESSION['message_type'] = "danger";
    header('Location: pos.php');
    exit;
}

// Ambil data dari form
$customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
$pembayaran_method = $conn->real_escape_string($_POST['pembayaran_method']);

// Hitung total
$total_amount = 0;
$total_items = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal = $item['harga'] * $item['quantity'];
    $total_amount += $subtotal;
    $total_items += $item['quantity'];
}

// Generate nomor invoice unik
$invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

// Cek apakah invoice_no sudah ada
while (true) {
    $check_invoice = "SELECT id FROM sales WHERE invoice_no = ?";
    $stmt = $conn->prepare($check_invoice);
    $stmt->bind_param("s", $invoice_no);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        break;
    }

    $invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    $stmt->close();
}

// Mulai transaksi
$conn->begin_transaction();

try {
    // Insert data ke tabel sales
    $insert_sales = "INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) 
                    VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_sales);
    $stmt->bind_param("sidis", $invoice_no, $customer_id, $total_amount, $total_items, $pembayaran_method);
    $stmt->execute();
    $sale_id = $stmt->insert_id;
    $stmt->close();

    // Insert data ke tabel sale_items dan update stok
    foreach ($_SESSION['cart'] as $item) {
        $product_id = $item['id'];
        $quantity = $item['quantity'];
        $price = $item['harga'];
        $subtotal = $price * $quantity;

        // Insert ke sale_items
        $insert_sale_items = "INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) 
                             VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sale_items);
        $stmt->bind_param("iiidd", $sale_id, $product_id, $quantity, $price, $subtotal);
        $stmt->execute();
        $stmt->close();

        // Update stok produk
        $update_stock = "UPDATE products SET stok = stok - ? WHERE id = ?";
        $stmt = $conn->prepare($update_stock);
        $stmt->bind_param("ii", $quantity, $product_id);
        $stmt->execute();
        $stmt->close();
    }

    // Commit transaksi
    $conn->commit();

    // Kosongkan keranjang
    $_SESSION['cart'] = [];

    // Simpan invoice_no ke session untuk ditampilkan di halaman sukses
    $_SESSION['last_invoice'] = $invoice_no;

    // Redirect ke halaman sukses
    header('Location: sales_list.php?success=1&invoice=' . $invoice_no);
    exit;
} catch (Exception $e) {
    // Rollback transaksi jika terjadi error
    $conn->rollback();

    $_SESSION['message'] = "Terjadi kesalahan: " . $e->getMessage();
    $_SESSION['message_type'] = "danger";
    header('Location: pos.php');
    exit;
}

$conn->close();
