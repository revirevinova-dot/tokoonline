<?php
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Statistik dashboard
 $today = date('Y-m-d');
 $sales_today = 0;
 $revenue_today = 0;
 $low_stock = 0;
 $recent_sales = [];

// Total penjualan hari ini
 $result = $conn->query("SELECT COUNT(*) as total FROM sales WHERE DATE(created_at) = '$today'");
if ($result->num_rows > 0) {
    $sales_today = $result->fetch_assoc()['total'];
}

// Total pendapatan hari ini
 $result = $conn->query("SELECT SUM(total_amount) as total FROM sales WHERE DATE(created_at) = '$today'");
if ($result->num_rows > 0) {
    $revenue_today = $result->fetch_assoc()['total'];
}

// Produk stok rendah
 $result = $conn->query("SELECT COUNT(*) as total FROM products WHERE stok < 10");
if ($result->num_rows > 0) {
    $low_stock = $result->fetch_assoc()['total'];
}

// Transaksi terakhir
 $result = $conn->query("SELECT s.*, c.nama as customer_nama FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        ORDER BY s.created_at DESC LIMIT 5");
while ($row = $result->fetch_assoc()) {
    $recent_sales[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.sales {
            border-left-color: #0d6efd;
        }
        .stat-card.revenue {
            border-left-color: #198754;
        }
        .stat-card.stock {
            border-left-color: #dc3545;
        }
        .sidebar {
            min-height: 100vh;
            background-color: #212529;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
        }
        .sidebar .nav-link:hover {
            color: white;
        }
        .sidebar .nav-link.active {
            color: white;
            background-color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <h4 class="text-white text-center mb-4">Admin Panel</h4>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="admin_dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <i class="bi bi-box-seam me-2"></i> Produk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pos.php">
                                <i class="bi bi-cart-plus me-2"></i> Kasir
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sales_list.php">
                                <i class="bi bi-receipt me-2"></i> Penjualan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="customers.php">
                                <i class="bi bi-people me-2"></i> Pelanggan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categories.php">
                                <i class="bi bi-tags me-2"></i> Kategori
                            </a>
                        </li>
                        <li class="nav-item mt-auto">
                            <a class="nav-link" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="badge bg-primary">Admin: <?= $_SESSION['admin_nama'] ?></span>
                        </div>
                    </div>
                </div>

                <!-- Statistik Cards -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card sales">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Penjualan Hari Ini</h5>
                                        <h2><?= $sales_today ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-cart-check fs-1 text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card revenue">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Pendapatan Hari Ini</h5>
                                        <h2>Rp <?= number_format($revenue_today, 0, ',', '.') ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-cash-stack fs-1 text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card stock">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Produk Stok Rendah</h5>
                                        <h2><?= $low_stock ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-exclamation-triangle fs-1 text-danger"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transaksi Terakhir -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Transaksi Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_sales)): ?>
                        <div class="alert alert-info">Belum ada transaksi.</div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Pelanggan</th>
                                        <th>Total</th>
                                        <th>Metode Pembayaran</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_sales as $sale): ?>
                                    <tr>
                                        <td><?= $sale['invoice_no'] ?></td>
                                        <td><?= $sale['customer_nama'] ?: 'Umum' ?></td>
                                        <td>Rp <?= number_format($sale['total_amount'], 0, ',', '.') ?></td>
                                        <td><?= $sale['pembayaran_method'] ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($sale['created_at'])) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-end">
                            <a href="sales_list.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>