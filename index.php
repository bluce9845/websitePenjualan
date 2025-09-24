<?php
session_start();
require_once 'koneksi.php';

// Ambil data kategori
$categories_query = "SELECT * FROM categories ORDER BY nama";
$categories_result = $conn->query($categories_query);

// Ambil data produk dengan filter kategori
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

$products_query = "SELECT p.*, c.nama as category_nama FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE 1=1";

if ($category_id > 0) {
    $products_query .= " AND p.category_id = $category_id";
}

if (!empty($search)) {
    $products_query .= " AND (p.nama LIKE '%$search%' OR p.sku LIKE '%$search%' OR p.deskripsi LIKE '%$search%')";
}

$products_query .= " ORDER BY p.nama";
$products_result = $conn->query($products_query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Penjualan Barang</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f8f9fa;
    }

    .navbar-brand {
        font-weight: bold;
    }

    .product-card {
        transition: transform 0.2s;
        height: 100%;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .product-image {
        height: 200px;
        object-fit: cover;
    }

    .category-badge {
        font-size: 0.75rem;
    }

    .stock-badge {
        font-size: 0.8rem;
    }

    .stock-low {
        background-color: #dc3545;
    }

    footer {
        margin-top: 50px;
        padding: 20px 0;
        background-color: #343a40;
        color: white;
    }
    </style>
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shop"></i> Aplikasi Penjualan
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pos.php">Kasir</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="admin_login.php">Admin</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h1>Katalog Produk</h1>
                <p class="text-muted">Temukan produk yang Anda butuhkan</p>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="row mb-4">
            <div class="col-md-8">
                <form action="index.php" method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control me-2" placeholder="Cari produk..."
                        value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Cari
                    </button>
                </form>
            </div>
            <div class="col-md-4">
                <form action="index.php" method="GET">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <select name="category" class="form-select" onchange="this.form.submit()">
                        <option value="0">Semua Kategori</option>
                        <?php while ($category = $categories_result->fetch_assoc()): ?>
                        <option value="<?php echo $category['id']; ?>"
                            <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['nama']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </form>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="row">
            <?php if ($products_result->num_rows > 0): ?>
            <?php while ($product = $products_result->fetch_assoc()): ?>
            <div class="col-md-4 col-sm-6 mb-4">
                <div class="card product-card">
                    <?php if (!empty($product['gambar_path'])): ?>
                    <img src="<?php echo htmlspecialchars($product['gambar_path']); ?>"
                        class="card-img-top product-image" alt="<?php echo htmlspecialchars($product['nama']); ?>">
                    <?php else: ?>
                    <img src="https://via.placeholder.com/300x200?text=No+Image" class="card-img-top product-image"
                        alt="No Image">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($product['nama']); ?></h5>
                        <p class="card-text">
                            <span
                                class="badge bg-secondary category-badge"><?php echo htmlspecialchars($product['category_nama']); ?></span>
                            <span
                                class="badge <?php echo ($product['stok'] < 5) ? 'bg-danger stock-low' : 'bg-success'; ?> stock-badge">
                                Stok: <?php echo $product['stok']; ?>
                            </span>
                        </p>
                        <p class="card-text text-truncate"><?php echo htmlspecialchars($product['deskripsi']); ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></h5>
                            <a href="pos.php?product_id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">
                                <i class="bi bi-cart-plus"></i> Beli
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <div class="col-12">
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Tidak ada produk yang ditemukan.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Aplikasi Penjualan Barang</h5>
                    <p>Sistem penjualan barang sederhana untuk bisnis kecil dan menengah.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p>&copy; <?php echo date('Y'); ?> Aplikasi Penjualan. All rights reserved.</p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>