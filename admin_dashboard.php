<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once 'koneksi.php';

// Mendapatkan tanggal hari ini
$today = date('Y-m-d');

// Query untuk mendapatkan total penjualan hari ini
$sales_today_query = "SELECT COUNT(*) as total_sales, SUM(total_amount) as total_revenue FROM sales WHERE DATE(created_at) = ?";
$stmt = $conn->prepare($sales_today_query);
$stmt->bind_param("s", $today);
$stmt->execute();
$sales_today_result = $stmt->get_result();
$sales_today = $sales_today_result->fetch_assoc();
$stmt->close();

// Query untuk mendapatkan produk dengan stok rendah
$low_stock_query = "SELECT COUNT(*) as low_stock_count FROM products WHERE stok < 5";
$low_stock_result = $conn->query($low_stock_query);
$low_stock = $low_stock_result->fetch_assoc();

// Query untuk mendapatkan transaksi terakhir
$recent_sales_query = "SELECT s.*, c.nama as customer_nama FROM sales s 
                      LEFT JOIN customers c ON s.customer_id = c.id 
                      ORDER BY s.created_at DESC LIMIT 5";
$recent_sales_result = $conn->query($recent_sales_query);

// Query untuk mendapatkan produk terlaris
$best_selling_query = "SELECT p.nama, SUM(si.qty) as total_sold FROM sale_items si
                      JOIN products p ON si.product_id = p.id
                      GROUP BY p.id, p.nama
                      ORDER BY total_sold DESC
                      LIMIT 5";
$best_selling_result = $conn->query($best_selling_query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Aplikasi Penjualan</title>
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

    .stat-card {
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .stat-card .card-body {
        padding: 20px;
    }

    .stat-icon {
        font-size: 2rem;
        opacity: 0.8;
    }

    .stat-value {
        font-size: 1.8rem;
        font-weight: bold;
        margin: 10px 0;
    }

    .table-responsive {
        border-radius: 10px;
        overflow: hidden;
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
                        <a class="nav-link active" href="admin_dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="bi bi-box-seam"></i> Produk
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="sales_list.php">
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
                <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
                    <div class="container-fluid">
                        <span class="navbar-brand">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </span>
                        <div class="d-flex">
                            <div class="user-info">
                                <img src="https://via.placeholder.com/30" alt="User">
                                <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                            </div>
                        </div>
                    </div>
                </nav>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Penjualan Hari Ini</h6>
                                        <div class="stat-value"><?php echo $sales_today['total_sales']; ?></div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="bi bi-cart-check"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Pendapatan Hari Ini</h6>
                                        <div class="stat-value">Rp
                                            <?php echo number_format($sales_today['total_revenue'], 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="bi bi-cash-stack"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Produk Stok Rendah</h6>
                                        <div class="stat-value"><?php echo $low_stock['low_stock_count']; ?></div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="bi bi-exclamation-triangle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Produk</h6>
                                        <?php
                                        $total_products_query = "SELECT COUNT(*) as total FROM products";
                                        $total_products_result = $conn->query($total_products_query);
                                        $total_products = $total_products_result->fetch_assoc();
                                        ?>
                                        <div class="stat-value"><?php echo $total_products['total']; ?></div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Sales -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Transaksi Terakhir</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Invoice</th>
                                                <th>Pelanggan</th>
                                                <th>Total</th>
                                                <th>Metode</th>
                                                <th>Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($recent_sales_result->num_rows > 0): ?>
                                            <?php while ($sale = $recent_sales_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($sale['invoice_no']); ?></td>
                                                <td><?php echo $sale['customer_nama'] ? htmlspecialchars($sale['customer_nama']) : '-'; ?>
                                                </td>
                                                <td>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($sale['pembayaran_method']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                            <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center">Belum ada transaksi</td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer bg-white">
                                <a href="sales_list.php" class="btn btn-sm btn-outline-primary">Lihat Semua
                                    Transaksi</a>
                            </div>
                        </div>
                    </div>

                    <!-- Best Selling Products -->
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Produk Terlaris</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($best_selling_result->num_rows > 0): ?>
                                <ul class="list-group list-group-flush">
                                    <?php while ($product = $best_selling_result->fetch_assoc()): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?php echo htmlspecialchars($product['nama']); ?>
                                        <span
                                            class="badge bg-primary rounded-pill"><?php echo $product['total_sold']; ?></span>
                                    </li>
                                    <?php endwhile; ?>
                                </ul>
                                <?php else: ?>
                                <p class="text-center text-muted">Belum ada data penjualan</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>