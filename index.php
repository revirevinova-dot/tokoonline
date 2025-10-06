<?php
include 'koneksi.php';

// Ambil kategori
 $categories = [];
 $result = $conn->query("SELECT * FROM categories");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Ambil produk
 $products = [];
 $category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
 $search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

 $sql = "SELECT p.*, c.nama as category_nama FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";

if ($category_id > 0) {
    $sql .= " AND p.category_id = $category_id";
}

if (!empty($search)) {
    $sql .= " AND (p.nama LIKE '%$search%' OR p.deskripsi LIKE '%$search%')";
}

 $sql .= " ORDER BY p.created_at DESC";

 $result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .product-card {
            height: 100%;
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .product-img {
            height: 200px;
            object-fit: cover;
        }
        .cart-icon {
            position: relative;
        }
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: red;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
    </style>
</head>
<body>
<!-- Ganti bagian navbar di index.php dengan ini: -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="index.php">Toko Online</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Beranda</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        Kategori
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="index.php">Semua Kategori</a></li>
                        <?php foreach ($categories as $category): ?>
                        <li><a class="dropdown-item" href="index.php?category=<?= $category['id'] ?>"><?= $category['nama'] ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            </ul>
            <form class="d-flex me-3" action="index.php" method="get">
                <input class="form-control me-2" type="search" name="search" placeholder="Cari produk..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-outline-light" type="submit">Cari</button>
            </form>
            
            <?php if (isset($_SESSION['user_id'])): ?>
            <!-- User sudah login -->
            <div class="dropdown">
                <button class="btn btn-outline-light dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i> <?= $_SESSION['user_nama'] ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="user_profile.php">Profil Saya</a></li>
                    <li><a class="dropdown-item" href="order_history.php">Riwayat Pesanan</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="user_logout.php">Logout</a></li>
                </ul>
            </div>
            <?php else: ?>
            <!-- User belum login -->
            <a href="user_login.php" class="btn btn-outline-light me-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Login
            </a>
            <a href="register.php" class="btn btn-outline-light">
                <i class="bi bi-person-plus me-1"></i> Register
            </a>
            <?php endif; ?>
            
            <a href="cart.php" class="btn btn-outline-light cart-icon ms-2">
                <i class="bi bi-cart3"></i> Keranjang
                <span class="cart-count"><?= isset($_SESSION['cart_count']) ? $_SESSION['cart_count'] : 0 ?></span>
            </a>
            <a href="admin_login.php" class="btn btn-outline-light ms-2">
                <i class="bi bi-person-gear"></i> Admin
            </a>
        </div>
    </div>
</nav>

    <!-- Content -->
    <div class="container mt-4">
        <h1 class="mb-4">Produk Kami</h1>
        
        <div class="row">
            <?php if (empty($products)): ?>
            <div class="col-12">
                <div class="alert alert-info">Tidak ada produk yang ditemukan.</div>
            </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                <div class="col-md-3 mb-4">
                    <div class="card product-card">
                        <?php if ($product['gambar_path']): ?>
                        <img src="<?= $product['gambar_path'] ?>" class="card-img-top product-img" alt="<?= $product['nama'] ?>">
                        <?php else: ?>
                        <img src="https://via.placeholder.com/300x200?text=No+Image" class="card-img-top product-img" alt="No Image">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?= $product['nama'] ?></h5>
                            <p class="card-text text-muted small"><?= $product['category_nama'] ?></p>
                            <p class="card-text">Rp <?= number_format($product['harga_jual'], 0, ',', '.') ?></p>
                            <p class="card-text">Stok: <?= $product['stok'] ?></p>
                            <a href="product_detail.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                            <a href="add_to_cart.php?id=<?= $product['id'] ?>" class="btn btn-sm btn-primary">
                                <i class="bi bi-cart-plus"></i> Tambah
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Toko Online</h5>
                    <p>Menjual berbagai produk berkualitas dengan harga terjangkau.</p>
                </div>
                <div class="col-md-3">
                    <h5>Menu</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white">Beranda</a></li>
                        <li><a href="cart.php" class="text-white">Keranjang Belanja</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Kontak</h5>
                    <p>Email: info@tokoonline.com</p>
                    <p>Telepon: (021) 12345678</p>
                </div>
            </div>
            <hr class="bg-white">
            <div class="text-center">
                <p>&copy; 2023 Toko Online. Hak Cipta Dilindungi.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>