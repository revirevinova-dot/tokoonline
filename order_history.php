<?php
include 'koneksi.php';

// Cek login user
if (!isset($_SESSION['user_id'])) {
    header('Location: user_login.php');
    exit();
}

 $user_id = $_SESSION['user_id'];

// Ambil data pesanan user
 $orders = [];
 $result = $conn->query("SELECT s.* FROM sales s 
                        WHERE s.customer_id = $user_id 
                        ORDER BY s.created_at DESC");
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .order-card {
            transition: transform 0.3s;
        }
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .order-status {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-processing {
            background-color: #cfe2ff;
            color: #084298;
        }
        .status-completed {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #842029;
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
                        <li><a class="dropdown-item active" href="order_history.php">Riwayat Pesanan</a></li>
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
        <h1 class="mb-4">Riwayat Pesanan</h1>
        
        <?php if (empty($orders)): ?>
        <div class="alert alert-info">
            Anda belum memiliki pesanan. <a href="index.php">Mulai belanja sekarang</a>
        </div>
        <?php else: ?>
        <div class="row">
            <?php foreach ($orders as $order): ?>
            <div class="col-md-6 mb-4">
                <div class="card order-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><?= $order['invoice_no'] ?></h5>
                        <span class="order-status status-processing">Diproses</span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-2">
                            <div class="col-6">
                                <small class="text-muted">Tanggal</small>
                                <p><?= date('d/m/Y', strtotime($order['created_at'])) ?></p>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Total Item</small>
                                <p><?= $order['total_items'] ?></p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-6">
                                <small class="text-muted">Total Bayar</small>
                                <p><strong>Rp <?= number_format($order['total_amount'], 0, ',', '.') ?></strong></p>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Metode Pembayaran</small>
                                <p><?= $order['pembayaran_method'] ?></p>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye me-1"></i> Detail
                            </a>
                            <button class="btn btn-sm btn-outline-success">
                                <i class="bi bi-download me-1"></i> Download Invoice
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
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