<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once 'koneksi.php';

// Proses hapus produk
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $product_id = (int)$_GET['delete'];

    // Cek apakah produk ada
    $check_query = "SELECT gambar_path FROM products WHERE id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();

        // Hapus gambar jika ada
        if (!empty($product['gambar_path']) && file_exists($product['gambar_path'])) {
            unlink($product['gambar_path']);
        }

        // Hapus produk dari database
        $delete_query = "DELETE FROM products WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $product_id);

        if ($stmt->execute()) {
            $_SESSION['message'] = "Produk berhasil dihapus!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['message'] = "Gagal menghapus produk!";
            $_SESSION['message_type'] = "danger";
        }
    }

    $stmt->close();
    header('Location: products.php');
    exit;
}

// Ambil data produk
$products_query = "SELECT p.*, c.nama as category_nama FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  ORDER BY p.nama";
$products_result = $conn->query($products_query);

// Ambil data kategori
$categories_query = "SELECT * FROM categories ORDER BY nama";
$categories_result = $conn->query($categories_query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk - Aplikasi Penjualan</title>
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

        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
        }

        .stock-badge {
            font-size: 0.8rem;
        }

        .stock-low {
            background-color: #dc3545;
        }

        .action-buttons .btn {
            margin-right: 5px;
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
                        <a class="nav-link active" href="products.php">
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
                            <i class="bi bi-box-seam"></i> Manajemen Produk
                        </span>
                        <div class="d-flex">
                            <div class="user-info">
                                <img src="https://via.placeholder.com/30" alt="User">
                                <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                            </div>
                        </div>
                    </div>
                </nav>

                <!-- Alert Message -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show"
                        role="alert">
                        <?php echo $_SESSION['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['message']);
                    unset($_SESSION['message_type']); ?>
                <?php endif; ?>

                <!-- Add Product Button -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Daftar Produk</h4>
                    <a href="product_form.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Tambah Produk
                    </a>
                </div>

                <!-- Products Table -->
                <div class="card">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Gambar</th>
                                        <th>SKU</th>
                                        <th>Nama</th>
                                        <th>Kategori</th>
                                        <th>Harga Jual</th>
                                        <th>Stok</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($products_result->num_rows > 0): ?>
                                        <?php while ($product = $products_result->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <?php if (!empty($product['gambar_path'])): ?>
                                                        <img src="<?php echo htmlspecialchars($product['gambar_path']); ?>"
                                                            class="product-image"
                                                            alt="<?php echo htmlspecialchars($product['nama']); ?>">
                                                    <?php else: ?>
                                                        <img src="https://via.placeholder.com/50" class="product-image"
                                                            alt="No Image">
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($product['sku']); ?></td>
                                                <td><?php echo htmlspecialchars($product['nama']); ?></td>
                                                <td><?php echo $product['category_nama'] ? htmlspecialchars($product['category_nama']) : '-'; ?>
                                                </td>
                                                <td>Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></td>
                                                <td>
                                                    <span
                                                        class="badge <?php echo ($product['stok'] < 5) ? 'bg-danger stock-low' : 'bg-success'; ?> stock-badge">
                                                        <?php echo $product['stok']; ?>
                                                    </span>
                                                </td>
                                                <td class="action-buttons">
                                                    <a href="product_form.php?id=<?php echo $product['id']; ?>"
                                                        class="btn btn-sm btn-warning">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="products.php?delete=<?php echo $product['id']; ?>"
                                                        class="btn btn-sm btn-danger"
                                                        onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">Belum ada produk</td>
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