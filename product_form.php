<?php
session_start();

// Cek apakah admin sudah login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

require_once 'koneksi.php';

// Cek apakah ini mode edit
$is_edit = false;
$product = null;

if (isset($_GET['id']) && !empty($_GET['id'])) {
    $product_id = (int)$_GET['id'];

    // Ambil data produk
    $query = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();
        $is_edit = true;
    }

    $stmt->close();
}

// Ambil data kategori
$categories_query = "SELECT * FROM categories ORDER BY nama";
$categories_result = $conn->query($categories_query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit Produk' : 'Tambah Produk'; ?> - Aplikasi Penjualan</title>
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

    .form-container {
        background-color: white;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        padding: 30px;
    }

    .preview-image {
        max-width: 200px;
        max-height: 200px;
        border-radius: 5px;
        margin-top: 10px;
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
                            <i class="bi bi-box-seam"></i> <?php echo $is_edit ? 'Edit Produk' : 'Tambah Produk'; ?>
                        </span>
                        <div class="d-flex">
                            <div class="user-info">
                                <img src="https://via.placeholder.com/30" alt="User">
                                <span><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                            </div>
                        </div>
                    </div>
                </nav>

                <!-- Form -->
                <div class="form-container">
                    <form action="process_product.php" method="POST" enctype="multipart/form-data">
                        <?php if ($is_edit): ?>
                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                        <input type="hidden" name="current_image"
                            value="<?php echo htmlspecialchars($product['gambar_path']); ?>">
                        <?php endif; ?>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="sku" class="form-label">SKU</label>
                                <input type="text" class="form-control" id="sku" name="sku"
                                    value="<?php echo $is_edit ? htmlspecialchars($product['sku']) : ''; ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="nama" class="form-label">Nama Produk</label>
                                <input type="text" class="form-control" id="nama" name="nama"
                                    value="<?php echo $is_edit ? htmlspecialchars($product['nama']) : ''; ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php while ($category = $categories_result->fetch_assoc()): ?>
                                    <option value="<?php echo $category['id']; ?>"
                                        <?php echo ($is_edit && $product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['nama']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="stok" class="form-label">Stok</label>
                                <input type="number" class="form-control" id="stok" name="stok"
                                    value="<?php echo $is_edit ? $product['stok'] : '0'; ?>" min="0" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="harga_jual" class="form-label">Harga Jual</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" id="harga_jual" name="harga_jual"
                                        value="<?php echo $is_edit ? $product['harga_jual'] : ''; ?>" min="0"
                                        step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="harga_beli" class="form-label">Harga Beli (Opsional)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" id="harga_beli" name="harga_beli"
                                        value="<?php echo $is_edit ? $product['harga_beli'] : ''; ?>" min="0"
                                        step="0.01">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi"
                                rows="3"><?php echo $is_edit ? htmlspecialchars($product['deskripsi']) : ''; ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="gambar" class="form-label">Gambar Produk</label>
                            <input type="file" class="form-control" id="gambar" name="gambar" accept=".jpg,.jpeg,.png">
                            <small class="text-muted">Format: JPG/PNG, maksimal 2MB</small>

                            <?php if ($is_edit && !empty($product['gambar_path'])): ?>
                            <div class="mt-2">
                                <p>Gambar saat ini:</p>
                                <img src="<?php echo htmlspecialchars($product['gambar_path']); ?>"
                                    class="preview-image" alt="Product Image">
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="products.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Kembali
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> <?php echo $is_edit ? 'Update Produk' : 'Simpan Produk'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>