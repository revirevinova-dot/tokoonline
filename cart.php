<?php
include 'koneksi.php';

// Generate session ID jika belum ada
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

 $session_id = $_SESSION['session_id'];

// Ambil data keranjang
 $cart_items = [];
 $total = 0;
 $item_count = 0;

 $result = $conn->query("SELECT c.*, p.nama, p.gambar_path FROM cart c 
                        JOIN products p ON c.product_id = p.id 
                        WHERE c.session_id = '$session_id'");
while ($row = $result->fetch_assoc()) {
    $cart_items[] = $row;
    $total += $row->price * $row->qty;
    $item_count += $row->qty;
}

// Update session cart count
 $_SESSION['cart_count'] = $item_count;

// Hapus item dari keranjang
if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    $conn->query("DELETE FROM cart WHERE id = $id AND session_id = '$session_id'");
    header('Location: cart.php');
    exit();
}

// Update quantity
if (isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $cart_id => $qty) {
        $cart_id = (int)$cart_id;
        $qty = (int)$qty;
        
        if ($qty > 0) {
            $conn->query("UPDATE cart SET qty = $qty WHERE id = $cart_id AND session_id = '$session_id'");
        } else {
            $conn->query("DELETE FROM cart WHERE id = $cart_id AND session_id = '$session_id'");
        }
    }
    
    header('Location: cart.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .cart-item-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
        }
        .quantity-input {
            width: 60px;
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
                    <span class="cart-count"><?= $item_count ?></span>
                </a>
                <a href="admin_login.php" class="btn btn-outline-light ms-2">
                    <i class="bi bi-person-circle"></i> Admin
                </a>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="container mt-4">
        <h1 class="mb-4">Keranjang Belanja</h1>
        
        <?php if (empty($cart_items)): ?>
        <div class="alert alert-info">
            Keranjang belanja Anda kosong. <a href="index.php">Lanjutkan belanja</a>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="card-body">
                <form method="post">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($item['gambar_path']): ?>
                                            <img src="<?= $item['gambar_path'] ?>" class="cart-item-img me-3" alt="<?= $item['nama'] ?>">
                                            <?php else: ?>
                                            <img src="https://via.placeholder.com/80" class="cart-item-img me-3" alt="No Image">
                                            <?php endif; ?>
                                            <div>
                                                <h6><?= $item['nama'] ?></h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                                    <td>
                                        <input type="number" name="qty[<?= $item['id'] ?>]" class="form-control quantity-input" 
                                               value="<?= $item['qty'] ?>" min="1">
                                    </td>
                                    <td>Rp <?= number_format($item['price'] * $item['qty'], 0, ',', '.') ?></td>
                                    <td>
                                        <a href="cart.php?remove=<?= $item['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                           onclick="return confirm('Hapus item ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td><strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-3">
                        <a href="index.php" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left me-1"></i> Lanjutkan Belanja
                        </a>
                        <div>
                            <button type="submit" name="update_cart" class="btn btn-outline-secondary me-2">
                                <i class="bi bi-arrow-clockwise me-1"></i> Update Keranjang
                            </button>
                            <a href="checkout.php" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Checkout
                            </a>
                        </div>
                    </div>
                </form>
            </div>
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