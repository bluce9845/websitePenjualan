<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once 'koneksi.php';

// Ambil ID penjualan dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: sales_list.php');
    exit;
}

$sale_id = (int)$_GET['id'];

// Ambil data penjualan
$sale_query = "SELECT s.*, c.nama as customer_nama, c.email, c.telepon, c.alamat 
              FROM sales s 
              LEFT JOIN customers c ON s.customer_id = c.id 
              WHERE s.id = ?";
$stmt = $conn->prepare($sale_query);
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$sale_result = $stmt->get_result();

if ($sale_result->num_rows !== 1) {
    header('Location: sales_list.php');
    exit;
}

$sale = $sale_result->fetch_assoc();
$stmt->close();

// Ambil data item penjualan
$sale_items_query = "SELECT si.*, p.nama as product_nama, p.sku 
                    FROM sale_items si 
                    JOIN products p ON si.product_id = p.id 
                    WHERE si.sale_id = ?";
$stmt = $conn->prepare($sale_items_query);
$stmt->bind_param("i", $sale_id);
$stmt->execute();
$sale_items_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Penjualan - Aplikasi Penjualan</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f8f9fa;
    }

    .sidebar {
        min-height: 100vh;
        background-color: #343a40;
        color: white;
        padding-top: 20px;
    }

    .sidebar .nav-link {
        color: rgba(255, 255, 255, 0.8);
        border-radius: 5px;
        margin-bottom: 5px;
    }

    .sidebar .nav-link:hover {
        color: white;
        background-color: rgba(255, 255, 255, 0.1);
    }

    .sidebar .nav-link.active {
        color: white;
        background-color: #6c63ff;
    }

    .sidebar .nav-link i {
        margin-right: 10px;
    }

    .main-content {
        padding: 20px;
    }

    .navbar {
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .user-info {
        display: flex;
        align-items: center;
    }

    .user-info img {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        margin-right: 10px;
    }

    .invoice-header {
        background-color: #6c63ff;
        color: white;
        padding: 20px;
        border-radius: 10px 10px 0 0;
    }

    .invoice-body {
        background-color: white;
        padding: 20px;
        border-radius: 0 0 10px 10px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
    }

    .invoice-table th,
    .invoice-table td {
        padding: 10px;
    }

    .invoice-table th {
        background-color: #f8f9fa;
    }

    .invoice-footer {
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #dee2e6;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .summary-row.total {
        font-weight: bold;
        font-size: 1.2rem;
        border-top: 1px solid #dee2e6;
        padding-top: 10px;
    }

    .btn-print {
        margin-right: 10px;
    }

    @media print {

        .sidebar,
        .navbar,
        .btn-action,
        .no-print {
            display: none;
        }

        .main-content {
            padding: 0;
        }

        .invoice-container {
            box-shadow: none;
        }
    }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center mb-4">
                    <i class="bi bi-shop fs-1"></i>
                    <h4 class="mt-2">Admin Panel</h4>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="bi bi-box-seam"></i> Produk
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="sales_list.php">
                            <i class="bi bi-receipt"></i> Penjualan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pos.php">
                            <i class="bi bi-cart"></i> Kasir
                        </a>
                    </li>
                    <li class="nav-item mt-5">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house-door"></i> Kembali ke Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 main-content">
                <!-- Navbar -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4 no-print">
                    <div class="container-fluid">
                        <span class="navbar-brand">
                            <i class="bi bi-receipt"></i> Detail Penjualan
                        </span>
                        <div class="d-flex">
                            <div class="user-info">
                                <img src="https://via.placeholder.com/30" alt="User">
                                <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                            </div>
                        </div>
                    </div>
                </nav>

                <!-- Invoice -->
                <div class="invoice-container">
                    <div class="invoice-header">
                        <div class="row">
                            <div class="col-md-6">
                                <h2>INVOICE</h2>
                                <p class="mb-0">#<?php echo htmlspecialchars($sale['invoice_no']); ?></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <h4>Aplikasi Penjualan</h4>
                                <p class="mb-0">Jl. Contoh No. 123, Jakarta</p>
                                <p class="mb-0">Telp: (021) 1234567</p>
                            </div>
                        </div>
                    </div>

                    <div class="invoice-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h5>Informasi Pelanggan</h5>
                                <?php if ($sale['customer_nama']): ?>
                                <p><strong>Nama:</strong> <?php echo htmlspecialchars($sale['customer_nama']); ?></p>
                                <p><strong>Email:</strong> <?php echo htmlspecialchars($sale['email']); ?></p>
                                <p><strong>Telepon:</strong> <?php echo htmlspecialchars($sale['telepon']); ?></p>
                                <p><strong>Alamat:</strong> <?php echo nl2br(htmlspecialchars($sale['alamat'])); ?></p>
                                <?php else: ?>
                                <p><em>Pelanggan Umum</em></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 text-end">
                                <h5>Informasi Transaksi</h5>
                                <p><strong>Tanggal:</strong>
                                    <?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></p>
                                <p><strong>Metode Pembayaran:</strong>
                                    <?php echo htmlspecialchars($sale['pembayaran_method']); ?></p>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered invoice-table">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode</th>
                                        <th>Produk</th>
                                        <th class="text-end">Harga</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php while ($item = $sale_items_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo htmlspecialchars($item['sku']); ?></td>
                                        <td><?php echo htmlspecialchars($item['product_nama']); ?></td>
                                        <td class="text-end">Rp
                                            <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                        <td class="text-center"><?php echo $item['qty']; ?></td>
                                        <td class="text-end">Rp
                                            <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="invoice-footer">
                            <div class="row">
                                <div class="col-md-6">
                                    <p>Terima kasih atas pembelian Anda!</p>
                                </div>
                                <div class="col-md-6">
                                    <div class="summary-row">
                                        <span>Total Item:</span>
                                        <span><?php echo $sale['total_items']; ?></span>
                                    </div>
                                    <div class="summary-row total">
                                        <span>Total:</span>
                                        <span>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mt-4 no-print">
                    <div>
                        <a href="sales_list.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Kembali
                        </a>
                    </div>
                    <div>
                        <button onclick="window.print()" class="btn btn-primary btn-print">
                            <i class="bi bi-printer"></i> Cetak
                        </button>
                        <a href="sales_list.php?export=csv&id=<?php echo $sale_id; ?>" class="btn btn-success">
                            <i class="bi bi-download"></i> Export CSV
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>