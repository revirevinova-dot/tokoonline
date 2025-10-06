<?php
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Ambil kategori
 $categories = [];
 $result = $conn->query("SELECT * FROM categories");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Ambil data produk untuk edit
 $product = null;
 $edit_mode = false;

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $result = $conn->query("SELECT * FROM products WHERE id = $id");
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        $edit_mode = true;
    } else {
        $_SESSION['error'] = 'Produk tidak ditemukan!';
        header('Location: products.php');
        exit();
    }
}

// Proses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sku = $conn->real_escape_string($_POST['sku']);
    $nama = $conn->real_escape_string($_POST['nama']);
    $category_id = (int)$_POST['category_id'];
    $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
    $harga_jual = (float)$_POST['harga_jual'];
    $harga_beli = !empty($_POST['harga_beli']) ? (float)$_POST['harga_beli'] : null;
    $stok = (int)$_POST['stok'];
    
    // Validasi SKU unik
    if ($edit_mode) {
        $result = $conn->query("SELECT id FROM products WHERE sku = '$sku' AND id != " . $product['id']);
    } else {
        $result = $conn->query("SELECT id FROM products WHERE sku = '$sku'");
    }
    
    if ($result->num_rows > 0) {
        $_SESSION['error'] = 'SKU sudah digunakan!';
        header('Location: product_form.php' . ($edit_mode ? '?id=' . $product['id'] : ''));
        exit();
    }
    
    // Proses upload gambar
    $gambar_path = $edit_mode ? $product['gambar_path'] : null;
    
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($_FILES['gambar']['type'], $allowed_types)) {
            if ($_FILES['gambar']['size'] <= $max_size) {
                $upload_dir = 'uploads/products/';
                
                // Buat folder jika belum ada
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                $file_name = time() . '_' . uniqid() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $file_path)) {
                    // Hapus gambar lama jika edit
                    if ($edit_mode && $product['gambar_path'] && file_exists($product['gambar_path'])) {
                        unlink($product['gambar_path']);
                    }
                    
                    $gambar_path = $file_path;
                } else {
                    $_SESSION['error'] = 'Gagal mengupload gambar!';
                    header('Location: product_form.php' . ($edit_mode ? '?id=' . $product['id'] : ''));
                    exit();
                }
            } else {
                $_SESSION['error'] = 'Ukuran gambar maksimal 2MB!';
                header('Location: product_form.php' . ($edit_mode ? '?id=' . $product['id'] : ''));
                exit();
            }
        } else {
            $_SESSION['error'] = 'Tipe gambar hanya JPG atau PNG!';
            header('Location: product_form.php' . ($edit_mode ? '?id=' . $product['id'] : ''));
            exit();
        }
    }
    
    // Simpan data
    if ($edit_mode) {
        $stmt = $conn->prepare("UPDATE products SET sku=?, nama=?, category_id=?, deskripsi=?, harga_jual=?, harga_beli=?, stok=?, gambar_path=? WHERE id=?");
        $stmt->bind_param("ssisddisi", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path, $product['id']);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Produk berhasil diperbarui!';
            header('Location: products.php');
            exit();
        } else {
            $_SESSION['error'] = 'Gagal memperbarui produk!';
            header('Location: product_form.php?id=' . $product['id']);
            exit();
        }
    } else {
        $stmt = $conn->prepare("INSERT INTO products (sku, nama, category_id, deskripsi, harga_jual, harga_beli, stok, gambar_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisddis", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Produk berhasil ditambahkan!';
            header('Location: products.php');
            exit();
        } else {
            $_SESSION['error'] = 'Gagal menambahkan produk!';
            header('Location: product_form.php');
            exit();
        }
    }
}

// Pesan sukses/error
 $error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $edit_mode ? 'Edit Produk' : 'Tambah Produk' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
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
        .preview-img {
            max-width: 200px;
            max-height: 200px;
            object-fit: contain;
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
                            <a class="nav-link" href="admin_dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="products.php">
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
                    <h1 class="h2"><?= $edit_mode ? 'Edit Produk' : 'Tambah Produk' ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="products.php" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-arrow-left me-1"></i> Kembali
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Alert -->
                <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php endif; ?>

                <!-- Form -->
                <div class="card">
                    <div class="card-body">
                        <form method="post" enctype="multipart/form-data">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="sku" class="form-label">SKU <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="sku" name="sku" required 
                                           value="<?= $edit_mode ? htmlspecialchars($product['sku']) : '' ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="nama" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nama" name="nama" required 
                                           value="<?= $edit_mode ? htmlspecialchars($product['nama']) : '' ?>">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="category_id" class="form-label">Kategori</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">-- Pilih Kategori --</option>
                                        <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" 
                                                <?= $edit_mode && $product['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                            <?= $category['nama'] ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="stok" class="form-label">Stok <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="stok" name="stok" min="0" required 
                                           value="<?= $edit_mode ? $product['stok'] : '0' ?>">
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="harga_jual" class="form-label">Harga Jual (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="harga_jual" name="harga_jual" min="0" step="0.01" required 
                                           value="<?= $edit_mode ? $product['harga_jual'] : '' ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                                    <input type="number" class="form-control" id="harga_beli" name="harga_beli" min="0" step="0.01" 
                                           value="<?= $edit_mode ? $product['harga_beli'] : '' ?>">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi" class="form-label">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?= $edit_mode ? htmlspecialchars($product['deskripsi']) : '' ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="gambar" class="form-label">Gambar Produk</label>
                                <input type="file" class="form-control" id="gambar" name="gambar" accept="image/jpeg, image/png">
                                <div class="form-text">Format: JPG/PNG, maksimal 2MB</div>
                                
                                <?php if ($edit_mode && $product['gambar_path']): ?>
                                <div class="mt-2">
                                    <p>Gambar saat ini:</p>
                                    <img src="<?= $product['gambar_path'] ?>" class="preview-img" alt="Preview">
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex justify-content-end">
                                <a href="products.php" class="btn btn-secondary me-2">Batal</a>
                                <button type="submit" class="btn btn-primary"><?= $edit_mode ? 'Update' : 'Simpan' ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>