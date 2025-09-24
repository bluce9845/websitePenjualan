<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once 'koneksi.php';

// Proses export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=laporan_penjualan_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');

    // Header CSV
    fputcsv($output, ['Invoice', 'Tanggal', 'Pelanggan', 'Total Item', 'Total Amount', 'Metode Pembayaran']);

    // Query untuk mendapatkan data penjualan
    $sales_query = "SELECT s.*, c.nama as customer_nama FROM sales s 
                   LEFT JOIN customers c ON s.customer_id = c.id 
                   ORDER BY s.created_at DESC";
    $sales_result = $conn->query($sales_query);

    // Data CSV
    while ($sale = $sales_result->fetch_assoc()) {
        fputcsv($output, [
            $sale['invoice_no'],
            date('d/m/Y H:i', strtotime($sale['created_at'])),
            $sale['customer_nama'] ? $sale['customer_nama'] : '-',
            $sale['total_items'],
            $sale['total_amount'],
            $sale['pembayaran_method']
        ]);
    }

    fclose($output);
    exit;
}

// Ambil filter tanggal
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Query untuk mendapatkan data penjualan dengan filter tanggal
$sales_query = "SELECT s.*, c.nama as customer_nama FROM sales s 
               LEFT JOIN customers c ON s.customer_id = c.id 
               WHERE DATE(s.created_at) BETWEEN ? AND ?
               ORDER BY s.created_at DESC";
$stmt = $conn->prepare($sales_query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$sales_result = $stmt->get_result();

// Query untuk mendapatkan total penjualan dalam periode
$total_sales_query = "SELECT COUNT(*) as total_sales, SUM(total_amount) as total_revenue FROM sales 
                      WHERE DATE(created_at) BETWEEN ? AND ?";
$stmt = $conn->prepare($total_sales_query);
$stmt->bind_param("ss", $start_date, $end_date);
$stmt->execute();
$total_sales_result = $stmt->get_result();
$total_sales = $total_sales_result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Penjualan - Aplikasi Penjualan</title>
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

    .table-responsive {
        border-radius: 10px;
        overflow: hidden;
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

    .action-buttons .btn {
        margin-right: 5px;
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
                <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
                    <div class="container-fluid">
                        <span class="navbar-brand">
                            <i class="bi bi-receipt"></i> Daftar Penjualan
                        </span>
                        <div class="d-flex">
                            <div class="user-info">
                                <img src="https://via.placeholder.com/30" alt="User">
                                <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                            </div>
                        </div>
                    </div>
                </nav>

                <!-- Success Message -->
                <?php if (isset($_GET['success']) && $_GET['success'] == 1 && isset($_GET['invoice'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i> Transaksi berhasil! Invoice:
                    <?php echo htmlspecialchars($_GET['invoice']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Penjualan</h6>
                                        <div class="stat-value"><?php echo $total_sales['total_sales']; ?></div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="bi bi-receipt"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Pendapatan</h6>
                                        <div class="stat-value">Rp
                                            <?php echo number_format($total_sales['total_revenue'], 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="bi bi-cash-stack"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter and Export -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <form action="sales_list.php" method="GET" class="row g-3">
                            <div class="col-md-5">
                                <label for="start_date" class="form-label">Dari Tanggal</label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                    value="<?php echo htmlspecialchars($start_date); ?>">
                            </div>
                            <div class="col-md-5">
                                <label for="end_date" class="form-label">Sampai Tanggal</label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                    value="<?php echo htmlspecialchars($end_date); ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-filter"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <a href="sales_list.php?export=csv&start_date=<?php echo htmlspecialchars($start_date); ?>&end_date=<?php echo htmlspecialchars($end_date); ?>"
                            class="btn btn-success w-100">
                            <i class="bi bi-download"></i> Export CSV
                        </a>
                    </div>
                </div>

                <!-- Sales Table -->
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Tanggal</th>
                                        <th>Pelanggan</th>
                                        <th>Total Item</th>
                                        <th>Total Amount</th>
                                        <th>Metode Pembayaran</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($sales_result->num_rows > 0): ?>
                                    <?php while ($sale = $sales_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($sale['invoice_no']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                        <td><?php echo $sale['customer_nama'] ? htmlspecialchars($sale['customer_nama']) : '-'; ?>
                                        </td>
                                        <td><?php echo $sale['total_items']; ?></td>
                                        <td>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></td>
                                        <td><?php echo htmlspecialchars($sale['pembayaran_method']); ?></td>
                                        <td class="action-buttons">
                                            <a href="sale_detail.php?id=<?php echo $sale['id']; ?>"
                                                class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i> Detail
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center">Tidak ada data penjualan</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>