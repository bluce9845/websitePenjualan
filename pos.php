<?php
session_start();

require_once 'koneksi.php';

// Ambil data produk
$products_query = "SELECT p.*, c.nama as category_nama FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.stok > 0
                  ORDER BY p.nama";
$products_result = $conn->query($products_query);

// Ambil data pelanggan
$customers_query = "SELECT * FROM customers ORDER BY nama";
$customers_result = $conn->query($customers_query);

// Ambil data kategori
$categories_query = "SELECT * FROM categories ORDER BY nama";
$categories_result = $conn->query($categories_query);

// Inisialisasi cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Proses tambah produk ke cart
if (isset($_POST['add_to_cart']) && !empty($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];

    if ($quantity > 0) {
        // Ambil data produk
        $product_query = "SELECT * FROM products WHERE id = ?";
        $stmt = $conn->prepare($product_query);
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product_result = $stmt->get_result();

        if ($product_result->num_rows === 1) {
            $product = $product_result->fetch_assoc();

            // Cek stok
            if ($product['stok'] >= $quantity) {
                // Cek apakah produk sudah ada di cart
                $found = false;
                foreach ($_SESSION['cart'] as &$item) {
                    if ($item['id'] == $product_id) {
                        $item['quantity'] += $quantity;
                        $found = true;
                        break;
                    }
                }

                // Jika belum ada, tambahkan ke cart
                if (!$found) {
                    $_SESSION['cart'][] = [
                        'id' => $product_id,
                        'sku' => $product['sku'],
                        'nama' => $product['nama'],
                        'harga' => $product['harga_jual'],
                        'quantity' => $quantity
                    ];
                }
            } else {
                $_SESSION['message'] = "Stok tidak mencukupi! Stok tersedia: " . $product['stok'];
                $_SESSION['message_type'] = "danger";
            }
        }

        $stmt->close();
    }

    header('Location: pos.php');
    exit;
}

// Proses hapus item dari cart
if (isset($_GET['remove']) && !empty($_GET['remove'])) {
    $index = (int)$_GET['remove'];

    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        // Reindex array
        $_SESSION['cart'] = array_values($_SESSION['cart']);
    }

    header('Location: pos.php');
    exit;
}

// Proses update quantity di cart
if (isset($_POST['update_cart']) && isset($_POST['quantities'])) {
    $quantities = $_POST['quantities'];

    foreach ($quantities as $index => $quantity) {
        if (isset($_SESSION['cart'][$index]) && $quantity > 0) {
            $_SESSION['cart'][$index]['quantity'] = (int)$quantity;
        } else if ($quantity == 0) {
            unset($_SESSION['cart'][$index]);
        }
    }

    // Reindex array
    $_SESSION['cart'] = array_values($_SESSION['cart']);

    header('Location: pos.php');
    exit;
}

// Proses clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header('Location: pos.php');
    exit;
}

// Hitung total
$total = 0;
$total_items = 0;
foreach ($_SESSION['cart'] as $item) {
    $subtotal = $item['harga'] * $item['quantity'];
    $total += $subtotal;
    $total_items += $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - Aplikasi Penjualan</title>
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
        cursor: pointer;
    }

    .product-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .product-image {
        height: 150px;
        object-fit: cover;
    }

    .cart-table th,
    .cart-table td {
        vertical-align: middle;
    }

    .cart-table .qty-input {
        width: 60px;
    }

    .cart-empty {
        text-align: center;
        padding: 40px;
        color: #6c757d;
    }

    .cart-empty i {
        font-size: 3rem;
        margin-bottom: 15px;
    }

    .payment-methods {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .payment-method {
        flex: 1;
        min-width: 120px;
    }

    .summary-card {
        background-color: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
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

    .category-badge {
        font-size: 0.75rem;
    }

    .stock-badge {
        font-size: 0.8rem;
    }

    .stock-low {
        background-color: #dc3545;
    }

    .btn-add-to-cart {
        width: 100%;
    }

    footer {
        margin-top: 50px;
        padding: 20px 0;
        background-color: #343a40;
        color: white;
    }

    .mobile-view {
        display: none;
    }

    @media (max-width: 768px) {
        .desktop-view {
            display: none;
        }

        .mobile-view {
            display: block;
        }

        .product-grid {
            display: flex;
            overflow-x: auto;
            gap: 15px;
            padding-bottom: 15px;
        }

        .product-card {
            min-width: 200px;
        }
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
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="pos.php">Kasir</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_dashboard.php">Admin</a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_login.php">Admin</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Alert Message -->
    <?php if (isset($_SESSION['message'])): ?>
    <div class="container mt-3">
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>
    <?php unset($_SESSION['message']);
        unset($_SESSION['message_type']); ?>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <h1>Kasir</h1>
                <p class="text-muted">Tambahkan produk untuk transaksi</p>
            </div>
        </div>

        <div class="row">
            <!-- Desktop View -->
            <div class="col-md-8 desktop-view">
                <!-- Search and Filter -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <form action="pos.php" method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Cari produk..."
                                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Cari
                            </button>
                        </form>
                    </div>
                    <div class="col-md-4">
                        <form action="pos.php" method="GET">
                            <input type="hidden" name="search"
                                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <select name="category" class="form-select" onchange="this.form.submit()">
                                <option value="0">Semua Kategori</option>
                                <?php
                                // Reset result pointer
                                $categories_result->data_seek(0);
                                while ($category = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $category['id']; ?>"
                                    <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['nama']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Product Grid -->
                <div class="row">
                    <?php
                    // Filter produk berdasarkan pencarian dan kategori
                    $filtered_products = [];
                    $search_term = isset($_GET['search']) ? strtolower($_GET['search']) : '';
                    $category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

                    // Reset result pointer
                    $products_result->data_seek(0);
                    while ($product = $products_result->fetch_assoc()) {
                        $match_search = empty($search_term) ||
                            strpos(strtolower($product['nama']), $search_term) !== false ||
                            strpos(strtolower($product['sku']), $search_term) !== false;
                        $match_category = $category_id == 0 || $product['category_id'] == $category_id;

                        if ($match_search && $match_category) {
                            $filtered_products[] = $product;
                        }
                    }

                    if (count($filtered_products) > 0): ?>
                    <?php foreach ($filtered_products as $product): ?>
                    <div class="col-md-4 col-sm-6 mb-4">
                        <div class="card product-card">
                            <?php if (!empty($product['gambar_path'])): ?>
                            <img src="<?php echo htmlspecialchars($product['gambar_path']); ?>"
                                class="card-img-top product-image"
                                alt="<?php echo htmlspecialchars($product['nama']); ?>">
                            <?php else: ?>
                            <img src="https://via.placeholder.com/300x200?text=No+Image"
                                class="card-img-top product-image" alt="No Image">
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
                                <p class="card-text text-truncate">
                                    <?php echo htmlspecialchars($product['deskripsi']); ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Rp
                                        <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></h5>
                                </div>
                                <form action="pos.php" method="POST" class="mt-2">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <div class="input-group">
                                        <input type="number" name="quantity" class="form-control" value="1" min="1"
                                            max="<?php echo $product['stok']; ?>">
                                        <button type="submit" name="add_to_cart"
                                            class="btn btn-primary btn-add-to-cart">
                                            <i class="bi bi-cart-plus"></i> Tambah
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Tidak ada produk yang ditemukan.
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mobile View -->
            <div class="col-12 mobile-view">
                <!-- Search and Filter -->
                <div class="row mb-3">
                    <div class="col-12">
                        <form action="pos.php" method="GET" class="d-flex">
                            <input type="text" name="search" class="form-control me-2" placeholder="Cari produk..."
                                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i>
                            </button>
                        </form>
                    </div>
                    <div class="col-12 mt-2">
                        <form action="pos.php" method="GET">
                            <input type="hidden" name="search"
                                value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                            <select name="category" class="form-select" onchange="this.form.submit()">
                                <option value="0">Semua Kategori</option>
                                <?php
                                // Reset result pointer
                                $categories_result->data_seek(0);
                                while ($category = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $category['id']; ?>"
                                    <?php echo (isset($_GET['category']) && $_GET['category'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['nama']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </form>
                    </div>
                </div>

                <!-- Product Grid (Horizontal Scroll) -->
                <div class="product-grid">
                    <?php if (count($filtered_products) > 0): ?>
                    <?php foreach ($filtered_products as $product): ?>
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
                            <p class="card-text text-truncate"><?php echo htmlspecialchars($product['deskripsi']); ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?>
                                </h5>
                            </div>
                            <form action="pos.php" method="POST" class="mt-2">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <div class="input-group">
                                    <input type="number" name="quantity" class="form-control" value="1" min="1"
                                        max="<?php echo $product['stok']; ?>">
                                    <button type="submit" name="add_to_cart" class="btn btn-primary btn-add-to-cart">
                                        <i class="bi bi-cart-plus"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Tidak ada produk yang ditemukan.
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Cart Section -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Keranjang Belanja</h5>
                        <?php if (!empty($_SESSION['cart'])): ?>
                        <a href="pos.php?clear=1" class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('Apakah Anda yakin ingin mengosongkan keranjang?')">
                            <i class="bi bi-trash"></i> Kosongkan
                        </a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (empty($_SESSION['cart'])): ?>
                        <div class="cart-empty">
                            <i class="bi bi-cart-x"></i>
                            <p>Keranjang belanja kosong</p>
                            <p class="small">Tambahkan produk untuk memulai transaksi</p>
                        </div>
                        <?php else: ?>
                        <form action="pos.php" method="POST">
                            <div class="table-responsive">
                                <table class="table table-sm cart-table">
                                    <thead>
                                        <tr>
                                            <th>Produk</th>
                                            <th class="text-center">Qty</th>
                                            <th class="text-end">Subtotal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                                        <tr>
                                            <td>
                                                <div><?php echo htmlspecialchars($item['nama']); ?></div>
                                                <small class="text-muted">Rp
                                                    <?php echo number_format($item['harga'], 0, ',', '.'); ?></small>
                                            </td>
                                            <td>
                                                <input type="number" name="quantities[<?php echo $index; ?>]"
                                                    class="form-control form-control-sm qty-input"
                                                    value="<?php echo $item['quantity']; ?>" min="1">
                                            </td>
                                            <td class="text-end">Rp
                                                <?php echo number_format($item['harga'] * $item['quantity'], 0, ',', '.'); ?>
                                            </td>
                                            <td>
                                                <a href="pos.php?remove=<?php echo $index; ?>"
                                                    class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-grid">
                                <button type="submit" name="update_cart" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-arrow-clockwise"></i> Update Keranjang
                                </button>
                            </div>
                        </form>

                        <hr>

                        <!-- Summary -->
                        <div class="summary-card">
                            <div class="summary-row">
                                <span>Total Item:</span>
                                <span><?php echo $total_items; ?></span>
                            </div>
                            <div class="summary-row total">
                                <span>Total:</span>
                                <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                            </div>
                        </div>

                        <hr>

                        <!-- Checkout Form -->
                        <form action="process_sale.php" method="POST">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Pelanggan (Opsional)</label>
                                <select class="form-select" id="customer_id" name="customer_id">
                                    <option value="">-- Pelanggan Umum --</option>
                                    <?php
                                        // Reset result pointer
                                        $customers_result->data_seek(0);
                                        while ($customer = $customers_result->fetch_assoc()): ?>
                                    <option value="<?php echo $customer['id']; ?>">
                                        <?php echo htmlspecialchars($customer['nama']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Metode Pembayaran</label>
                                <div class="payment-methods">
                                    <div class="form-check payment-method">
                                        <input class="form-check-input" type="radio" name="pembayaran_method" id="tunai"
                                            value="Tunai" checked>
                                        <label class="form-check-label" for="tunai">Tunai</label>
                                    </div>
                                    <div class="form-check payment-method">
                                        <input class="form-check-input" type="radio" name="pembayaran_method"
                                            id="transfer" value="Transfer">
                                        <label class="form-check-label" for="transfer">Transfer</label>
                                    </div>
                                    <div class="form-check payment-method">
                                        <input class="form-check-input" type="radio" name="pembayaran_method"
                                            id="kartu_kredit" value="Kartu Kredit">
                                        <label class="form-check-label" for="kartu_kredit">Kartu Kredit</label>
                                    </div>
                                    <div class="form-check payment-method">
                                        <input class="form-check-input" type="radio" name="pembayaran_method"
                                            id="e_wallet" value="E-Wallet">
                                        <label class="form-check-label" for="e_wallet">E-Wallet</label>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Proses Pembayaran
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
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