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

 $result = $conn->query("SELECT c.*, p.nama, p.stok, p.gambar_path FROM cart c 
                        JOIN products p ON c.product_id = p.id 
                        WHERE c.session_id = '$session_id'");
while ($row = $result->fetch_assoc()) {
    // Cek stok lagi
    if ($row['stok'] >= $row['qty']) {
        $cart_items[] = $row;
        $total += $row['price'] * $row['qty'];
        $item_count += $row['qty'];
    } else {
        // Hapus item jika stok tidak mencukupi
        $conn->query("DELETE FROM cart WHERE id = " . $row['id']);
    }
}

// Update session cart count
 $_SESSION['cart_count'] = $item_count;

// Ambil data user jika sudah login
 $user = null;
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM customers WHERE id = $user_id");
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
    }
}

// Proses checkout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Jika user sudah login
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $pembayaran_method = $conn->real_escape_string($_POST['pembayaran_method']);
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Generate invoice number
            function generateInvoice() {
                $date = date('Ymd');
                $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 4));
                return "INV-$date-$random";
            }
            
            $invoice_no = generateInvoice();
            
            // Simpan data penjualan
            $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sidis", $invoice_no, $user_id, $total, $item_count, $pembayaran_method);
            $stmt->execute();
            $sale_id = $stmt->insert_id;
            
            // Simpan detail penjualan dan update stok
            foreach ($cart_items as $item) {
                $product_id = $item['product_id'];
                $qty = $item['qty'];
                $price = $item['price'];
                $subtotal = $price * $qty;
                
                // Insert sale item - PERBAIKAN DI SINI
                $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $sale_id, $product_id, $qty, $price, $subtotal);
                $stmt->execute();
                
                // Update product stock
                $stmt = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ? AND stok >= ?");
                $stmt->bind_param("iii", $qty, $product_id, $qty);
                $stmt->execute();
                
                // Check if stock update was successful
                if ($stmt->affected_rows == 0) {
                    throw new Exception("Stok tidak mencukupi untuk produk ID: $product_id");
                }
            }
            
            // Hapus keranjang
            $conn->query("DELETE FROM cart WHERE session_id = '$session_id'");
            
            // Reset cart count
            $_SESSION['cart_count'] = 0;
            
            // Commit transaction
            $conn->commit();
            
            $_SESSION['success'] = 'Pesanan Anda berhasil diproses! Nomor invoice: ' . $invoice_no;
            header('Location: order_success.php?invoice=' . $invoice_no);
            exit();
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            
            $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
            header('Location: checkout.php');
            exit();
        }
    } else {
        // Jika user belum login
        $nama = $conn->real_escape_string($_POST['nama']);
        $email = $conn->real_escape_string($_POST['email']);
        $telepon = $conn->real_escape_string($_POST['telepon']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $pembayaran_method = $conn->real_escape_string($_POST['pembayaran_method']);
        $create_account = isset($_POST['create_account']) ? true : false;
        $password = '';
        $confirm_password = '';
        
        if ($create_account) {
            $password = $_POST['password'];
            $confirm_password = $_POST['confirm_password'];
        }
        
        // Validasi
        if (empty($nama) || empty($email) || empty($pembayaran_method)) {
            $_SESSION['error'] = 'Harap lengkapi data yang diperlukan!';
            header('Location: checkout.php');
            exit();
        }
        
        if ($create_account) {
            if (empty($password) || empty($confirm_password)) {
                $_SESSION['error'] = 'Harap isi password untuk membuat akun!';
                header('Location: checkout.php');
                exit();
            }
            
            if ($password != $confirm_password) {
                $_SESSION['error'] = 'Password tidak cocok!';
                header('Location: checkout.php');
                exit();
            }
            
            if (strlen($password) < 6) {
                $_SESSION['error'] = 'Password minimal 6 karakter!';
                header('Location: checkout.php');
                exit();
            }
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Simpan data pelanggan
            if ($create_account) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO customers (nama, email, telepon, alamat, password_hash) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $nama, $email, $telepon, $alamat, $password_hash);
            } else {
                $stmt = $conn->prepare("INSERT INTO customers (nama, email, telepon, alamat) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nama, $email, $telepon, $alamat);
            }
            
            $stmt->execute();
            $customer_id = $stmt->insert_id;
            
            // Generate invoice number
            function generateInvoice() {
                $date = date('Ymd');
                $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 4));
                return "INV-$date-$random";
            }
            
            $invoice_no = generateInvoice();
            
            // Simpan data penjualan
            $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sidis", $invoice_no, $customer_id, $total, $item_count, $pembayaran_method);
            $stmt->execute();
            $sale_id = $stmt->insert_id;
            
            // Simpan detail penjualan dan update stok
            foreach ($cart_items as $item) {
                $product_id = $item['product_id'];
                $qty = $item['qty'];
                $price = $item['price'];
                $subtotal = $price * $qty;
                
                // Insert sale item - PERBAIKAN DI SINI
                $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiidd", $sale_id, $product_id, $qty, $price, $subtotal);
                $stmt->execute();
                
                // Update product stock
                $stmt = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ? AND stok >= ?");
                $stmt->bind_param("iii", $qty, $product_id, $qty);
                $stmt->execute();
                
                // Check if stock update was successful
                if ($stmt->affected_rows == 0) {
                    throw new Exception("Stok tidak mencukupi untuk produk ID: $product_id");
                }
            }
            
            // Hapus keranjang
            $conn->query("DELETE FROM cart WHERE session_id = '$session_id'");
            
            // Reset cart count
            $_SESSION['cart_count'] = 0;
            
            // Login otomatis jika membuat akun
            if ($create_account) {
                $_SESSION['user_id'] = $customer_id;
                $_SESSION['user_nama'] = $nama;
                $_SESSION['user_email'] = $email;
            }
            
            // Commit transaction
            $conn->commit();
            
            $_SESSION['success'] = 'Pesanan Anda berhasil diproses! Nomor invoice: ' . $invoice_no;
            header('Location: order_success.php?invoice=' . $invoice_no);
            exit();
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            
            $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
            header('Location: checkout.php');
            exit();
        }
    }
}

// Pesan error
 $error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .cart-item-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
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
                    <span class="cart-count"><?= $item_count ?></span>
                </a>
                <a href="admin_login.php" class="btn btn-outline-light ms-2">
                    <i class="bi bi-person-gear"></i> Admin
                </a>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="container mt-4">
        <h1 class="mb-4">Checkout</h1>
        
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        
        <?php if (empty($cart_items)): ?>
        <div class="alert alert-info">
            Keranjang belanja Anda kosong. <a href="index.php">Lanjutkan belanja</a>
        </div>
        <?php else: ?>
        <div class="row">
            <div class="col-md-8">
                <!-- Form Checkout -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Informasi Pembeli</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- User sudah login, tampilkan data user -->
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Nama:</strong> <?= $_SESSION['user_nama'] ?></p>
                                <p><strong>Email:</strong> <?= $_SESSION['user_email'] ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Telepon:</strong> <?= $user['telepon'] ?: '-' ?></p>
                                <p><strong>Alamat:</strong> <?= $user['alamat'] ?: '-' ?></p>
                            </div>
                        </div>
                        <div class="alert alert-info">
                            Data diambil dari profil Anda. <a href="user_profile.php">Ubah profil</a> jika perlu.
                        </div>
                        
                        <form method="post">
                            <input type="hidden" name="user_id" value="<?= $_SESSION['user_id'] ?>">
                            <div class="mb-3">
                                <label for="pembayaran_method" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                                <select class="form-select" id="pembayaran_method" name="pembayaran_method" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="Transfer Bank">Transfer Bank</option>
                                    <option value="E-Wallet">E-Wallet</option>
                                    <option value="COD (Bayar di Tempat)">COD (Bayar di Tempat)</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Proses Pesanan
                            </button>
                        </form>
                        <?php else: ?>
                        <!-- User belum login, tampilkan form lengkap -->
                        <form method="post">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nama" name="nama" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="telepon" class="form-label">Telepon</label>
                                    <input type="text" class="form-control" id="telepon" name="telepon">
                                </div>
                                <div class="col-md-6">
                                    <label for="pembayaran_method" class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                                    <select class="form-select" id="pembayaran_method" name="pembayaran_method" required>
                                        <option value="">-- Pilih --</option>
                                        <option value="Transfer Bank">Transfer Bank</option>
                                        <option value="E-Wallet">E-Wallet</option>
                                        <option value="COD (Bayar di Tempat)">COD (Bayar di Tempat)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="alamat" class="form-label">Alamat Pengiriman</label>
                                <textarea class="form-control" id="alamat" name="alamat" rows="3"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="create_account" name="create_account">
                                    <label class="form-check-label" for="create_account">
                                        Buat akun untuk kemudahan checkout berikutnya
                                    </label>
                                </div>
                                <div id="password_fields" style="display: none;">
                                    <div class="row mt-2">
                                        <div class="col-md-6">
                                            <input type="password" class="form-control" name="password" placeholder="Password">
                                        </div>
                                        <div class="col-md-6">
                                            <input type="password" class="form-control" name="confirm_password" placeholder="Konfirmasi Password">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i> Proses Pesanan
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <!-- Ringkasan Pesanan -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Ringkasan Pesanan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tbody>
                                    <?php foreach ($cart_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($item['gambar_path']): ?>
                                                <img src="<?= $item['gambar_path'] ?>" class="cart-item-img me-2" alt="<?= $item['nama'] ?>">
                                                <?php else: ?>
                                                <img src="https://via.placeholder.com/60" class="cart-item-img me-2" alt="No Image">
                                                <?php endif; ?>
                                                <div>
                                                    <div><?= $item['nama'] ?></div>
                                                    <small class="text-muted"><?= $item['qty'] ?> x Rp <?= number_format($item['price'], 0, ',', '.') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-end">Rp <?= number_format($item['price'] * $item['qty'], 0, ',', '.') ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td><strong>Total:</strong></td>
                                        <td class="text-end"><strong>Rp <?= number_format($total, 0, ',', '.') ?></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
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

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#create_account').change(function() {
                if ($(this).is(':checked')) {
                    $('#password_fields').show();
                } else {
                    $('#password_fields').hide();
                }
            });
        });
    </script>
</body>
</html>