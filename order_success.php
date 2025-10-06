<?php
include 'koneksi.php';

 $invoice_no = isset($_GET['invoice']) ? $conn->real_escape_string($_GET['invoice']) : '';

// Ambil data penjualan
 $sale = null;
if (!empty($invoice_no)) {
    $result = $conn->query("SELECT s.*, c.nama as customer_nama, c.email as customer_email 
                            FROM sales s 
                            LEFT JOIN customers c ON s.customer_id = c.id 
                            WHERE s.invoice_no = '$invoice_no'");
    
    if ($result->num_rows > 0) {
        $sale = $result->fetch_assoc();
    }
}

// Pesan sukses
 $success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .success-icon {
            font-size: 5rem;
            color: #198754;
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
                <a href="cart.php" class="btn btn-outline-light cart-icon">
                    <i class="bi bi-cart3"></i> Keranjang
                    <span class="cart-count"><?= isset($_SESSION['cart_count']) ? $_SESSION['cart_count'] : 0 ?></span>
                </a>
                <a href="admin_login.php" class="btn btn-outline-light ms-2">
                    <i class="bi bi-person-circle"></i> Admin
                </a>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card text-center">
                    <div class="card-body py-5">
                        <i class="bi bi-check-circle-fill success-icon mb-4"></i>
                        <h2 class="card-title mb-4">Pesanan Anda Berhasil!</h2>
                        
                        <?php if ($success): ?>
                        <div class="alert alert-success mb-4"><?= $success ?></div>
                        <?php endif; ?>
                        
                        <?php if ($sale): ?>
                        <div class="mb-4">
                            <p>Terima kasih telah berbelanja di toko kami. Berikut adalah detail pesanan Anda:</p>
                            
                            <div class="card mb-3">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 text-start">
                                            <p><strong>Invoice:</strong> <?= $sale['invoice_no'] ?></p>
                                            <p><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($sale['created_at'])) ?></p>
                                            <p><strong>Pelanggan:</strong> <?= $sale['customer_nama'] ?></p>
                                        </div>
                                        <div class="col-md-6 text-start">
                                            <p><strong>Total Item:</strong> <?= $sale['total_items'] ?></p>
                                            <p><strong>Total Bayar:</strong> Rp <?= number_format($sale['total_amount'], 0, ',', '.') ?></p>
                                            <p><strong>Metode Pembayaran:</strong> <?= $sale['pembayaran_method'] ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <p class="mb-4">Informasi lebih lanjut telah dikirim ke email Anda (<?= $sale['customer_email'] ?>).</p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="d-flex justify-content-center gap-3">
                            <a href="index.php" class="btn btn-primary">
                                <i class="bi bi-house me-1"></i> Kembali ke Beranda
                            </a>
                            <a href="order_history.php" class="btn btn-outline-primary">
                                <i class="bi bi-clock-history me-1"></i> Riwayat Pesanan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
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