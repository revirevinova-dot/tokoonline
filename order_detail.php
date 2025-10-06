<?php
include 'koneksi.php';

// Cek login user
if (!isset($_SESSION['user_id'])) {
    header('Location: user_login.php');
    exit();
}

 $user_id = $_SESSION['user_id'];
 $order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data pesanan
 $order = null;
 $order_items = [];

 $result = $conn->query("SELECT s.*, c.nama as customer_nama, c.email as customer_email, c.telepon, c.alamat 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        WHERE s.id = $order_id AND s.customer_id = $user_id");

if ($result->num_rows == 1) {
    $order = $result->fetch_assoc();
    
    // Ambil detail pesanan
    $result = $conn->query("SELECT si.*, p.nama, p.gambar_path 
                            FROM sale_items si 
                            JOIN products p ON si.product_id = p.id 
                            WHERE si.sale_id = $order_id");
    while ($row = $result->fetch_assoc()) {
        $order_items[] = $row;
    }
} else {
    // Pesanan tidak ditemukan atau bukan milik user ini
    header('Location: order_history.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .order-header {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 5px;
        }
        .invoice-header {
            background-color: #0d6efd;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">Toko Online</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                </ul>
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
                <a href="cart.php" class="btn btn-outline-light cart-icon ms-2">
                    <i class="bi bi-cart3"></i> Keranjang
                    <span class="cart-count"><?= isset($_SESSION['cart_count']) ? $_SESSION['cart_count'] : 0 ?></span>
                </a>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Detail Pesanan</h1>
            <a href="order_history.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
        </div>
        
        <!-- Invoice Header -->
        <div class="invoice-header">
            <div class="row">
                <div class="col-md-6">
                    <h4>INVOICE</h4>
                    <p><?= $order['invoice_no'] ?></p>
                </div>
                <div class="col-md-6 text-end">
                    <p><strong>Tanggal:</strong> <?= date('d/m/Y', strtotime($order['created_at'])) ?></p>
                    <p><strong>Status:</strong> <span class="badge bg-warning text-dark">Diproses</span></p>
                </div>
            </div>
        </div>
        
        <!-- Order Info -->
        <div class="order-header">
            <div class="row">
                <div class="col-md-6">
                    <h5>Informasi Pelanggan</h5>
                    <p><strong>Nama:</strong> <?= $order['customer_nama'] ?></p>
                    <p><strong>Email:</strong> <?= $order['customer_email'] ?></p>
                    <p><strong>Telepon:</strong> <?= $order['telepon'] ?: '-' ?></p>
                    <p><strong>Alamat:</strong> <?= $order['alamat'] ?: '-' ?></p>
                </div>
                <div class="col-md-6">
                    <h5>Informasi Pesanan</h5>
                    <p><strong>Metode Pembayaran:</strong> <?= $order['pembayaran_method'] ?></p>
                    <p><strong>Total Item:</strong> <?= $order['total_items'] ?></p>
                    <p><strong>Total Bayar:</strong> Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></p>
                </div>
            </div>
        </div>
        
        <!-- Order Items -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Item Pesanan</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php if ($item['gambar_path']): ?>
                                        <img src="<?= $item['gambar_path'] ?>" class="product-img me-3" alt="<?= $item['nama'] ?>">
                                        <?php else: ?>
                                        <img src="https://via.placeholder.com/80" class="product-img me-3" alt="No Image">
                                        <?php endif; ?>
                                        <div>
                                            <div><?= $item['nama'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                                <td><?= $item['qty'] ?></td>
                                <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                <td><strong>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="text-center">
            <button class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak Invoice
            </button>
            <button class="btn btn-success">
                <i class="bi bi-download me-1"></i> Download PDF
            </button>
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