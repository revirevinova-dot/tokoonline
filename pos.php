<?php
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Ambil produk untuk autocomplete
 $products = [];
 $result = $conn->query("SELECT id, sku, nama, harga_jual, stok FROM products WHERE stok > 0 ORDER BY nama");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Ambil pelanggan
 $customers = [];
 $result = $conn->query("SELECT id, nama, email FROM customers ORDER BY nama");
while ($row = $result->fetch_assoc()) {
    $customers[] = $row;
}

// Generate invoice number
function generateInvoice() {
    $date = date('Ymd');
    $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 4));
    return "INV-$date-$random";
}

 $invoice_no = generateInvoice();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir</title>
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
        .product-search {
            position: relative;
        }
        .product-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        .product-suggestion {
            padding: 8px 12px;
            cursor: pointer;
        }
        .product-suggestion:hover {
            background-color: #f8f9fa;
        }
        .cart-item {
            transition: all 0.3s;
        }
        .cart-item:hover {
            background-color: #f8f9fa;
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
                            <a class="nav-link" href="products.php">
                                <i class="bi bi-box-seam me-2"></i> Produk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="pos.php">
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
                    <h1 class="h2">Kasir</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="badge bg-primary">Invoice: <?= $invoice_no ?></span>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <!-- Form Produk -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Tambah Produk</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <div class="product-search">
                                            <label for="product_search" class="form-label">Cari Produk</label>
                                            <input type="text" class="form-control" id="product_search" placeholder="Ketik nama atau SKU produk...">
                                            <div class="product-suggestions" id="product_suggestions"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label for="quantity" class="form-label">Jumlah</label>
                                        <input type="number" class="form-control" id="quantity" min="1" value="1">
                                    </div>
                                </div>
                                <button type="button" class="btn btn-primary" id="add_to_cart">
                                    <i class="bi bi-cart-plus me-1"></i> Tambah ke Keranjang
                                </button>
                            </div>
                        </div>

                        <!-- Keranjang Belanja -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Keranjang Belanja</h5>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="clear_cart">
                                    <i class="bi bi-trash me-1"></i> Kosongkan
                                </button>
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
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="cart_items">
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">Keranjang belanja kosong</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="d-flex justify-content-between mt-3">
                                    <div>
                                        <strong>Total: <span id="cart_total">Rp 0</span></strong>
                                    </div>
                                    <div>
                                        <strong>Total Item: <span id="cart_count">0</span></strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <!-- Form Checkout -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Checkout</h5>
                            </div>
                            <div class="card-body">
                                <form id="checkout_form">
                                    <div class="mb-3">
                                        <label for="customer_id" class="form-label">Pelanggan</label>
                                        <select class="form-select" id="customer_id" name="customer_id">
                                            <option value="">-- Umum --</option>
                                            <?php foreach ($customers as $customer): ?>
                                            <option value="<?= $customer['id'] ?>"><?= $customer['nama'] ?> (<?= $customer['email'] ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="payment_method" class="form-label">Metode Pembayaran</label>
                                        <select class="form-select" id="payment_method" name="payment_method" required>
                                            <option value="">-- Pilih --</option>
                                            <option value="Tunai">Tunai</option>
                                            <option value="Kartu Kredit">Kartu Kredit</option>
                                            <option value="Transfer Bank">Transfer Bank</option>
                                            <option value="E-Wallet">E-Wallet</option>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="paid_amount" class="form-label">Jumlah Dibayar</label>
                                        <input type="number" class="form-control" id="paid_amount" name="paid_amount" min="0" step="0.01">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between">
                                            <span>Total:</span>
                                            <strong id="checkout_total">Rp 0</strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Kembalian:</span>
                                            <strong id="change_amount">Rp 0</strong>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-check-circle me-1"></i> Proses Pembayaran
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Data produk
            let products = <?= json_encode($products) ?>;
            let cart = [];
            
            // Autocomplete produk
            $('#product_search').on('input', function() {
                let query = $(this).val().toLowerCase();
                let suggestions = $('#product_suggestions');
                
                if (query.length < 2) {
                    suggestions.hide();
                    return;
                }
                
                suggestions.empty();
                
                let filtered = products.filter(product => 
                    product.nama.toLowerCase().includes(query) || 
                    product.sku.toLowerCase().includes(query)
                );
                
                if (filtered.length > 0) {
                    filtered.forEach(product => {
                        let item = $('<div class="product-suggestion"></div>');
                        item.text(`${product.nama} (SKU: ${product.sku}) - Stok: ${product.stok}`);
                        item.data('product', product);
                        suggestions.append(item);
                    });
                    suggestions.show();
                } else {
                    suggestions.hide();
                }
            });
            
            // Pilih produk dari suggestions
            $(document).on('click', '.product-suggestion', function() {
                let product = $(this).data('product');
                $('#product_search').val(product.nama);
                $('#product_suggestions').hide();
                
                // Set quantity max based on stock
                $('#quantity').attr('max', product.stok);
            });
            
            // Tambah ke keranjang
            $('#add_to_cart').on('click', function() {
                let productName = $('#product_search').val();
                let quantity = parseInt($('#quantity').val());
                
                if (!productName || quantity <= 0) {
                    alert('Pilih produk dan masukkan jumlah yang valid!');
                    return;
                }
                
                // Cari produk
                let product = products.find(p => p.nama === productName);
                
                if (!product) {
                    alert('Produk tidak ditemukan!');
                    return;
                }
                
                if (quantity > product.stok) {
                    alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                    return;
                }
                
                // Cek apakah produk sudah ada di keranjang
                let existingItem = cart.find(item => item.id === product.id);
                
                if (existingItem) {
                    // Update quantity
                    let newQuantity = existingItem.quantity + quantity;
                    
                    if (newQuantity > product.stok) {
                        alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                        return;
                    }
                    
                    existingItem.quantity = newQuantity;
                    existingItem.subtotal = newQuantity * product.harga_jual;
                } else {
                    // Tambah item baru
                    cart.push({
                        id: product.id,
                        nama: product.nama,
                        harga_jual: product.harga_jual,
                        quantity: quantity,
                        subtotal: quantity * product.harga_jual
                    });
                }
                
                // Update tampilan keranjang
                updateCart();
                
                // Reset form
                $('#product_search').val('');
                $('#quantity').val(1);
            });
            
            // Update tampilan keranjang
            function updateCart() {
                let cartItems = $('#cart_items');
                let cartTotal = $('#cart_total');
                let cartCount = $('#cart_count');
                let checkoutTotal = $('#checkout_total');
                
                if (cart.length === 0) {
                    cartItems.html('<tr><td colspan="5" class="text-center text-muted">Keranjang belanja kosong</td></tr>');
                    cartTotal.text('Rp 0');
                    cartCount.text('0');
                    checkoutTotal.text('Rp 0');
                    return;
                }
                
                cartItems.empty();
                let total = 0;
                let count = 0;
                
                cart.forEach((item, index) => {
                    let row = $('<tr class="cart-item"></tr>');
                    row.html(`
                        <td>${item.nama}</td>
                        <td>Rp ${item.harga_jual.toLocaleString('id-ID')}</td>
                        <td>
                            <div class="input-group input-group-sm">
                                <button class="btn btn-outline-secondary decrease-qty" data-index="${index}">-</button>
                                <input type="number" class="form-control text-center item-quantity" data-index="${index}" value="${item.quantity}" min="1">
                                <button class="btn btn-outline-secondary increase-qty" data-index="${index}">+</button>
                            </div>
                        </td>
                        <td>Rp ${item.subtotal.toLocaleString('id-ID')}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-danger remove-item" data-index="${index}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    `);
                    cartItems.append(row);
                    
                    total += item.subtotal;
                    count += item.quantity;
                });
                
                cartTotal.text(`Rp ${total.toLocaleString('id-ID')}`);
                cartCount.text(count);
                checkoutTotal.text(`Rp ${total.toLocaleString('id-ID')}`);
                
                // Update kembalian
                calculateChange();
            }
            
            // Hapus item dari keranjang
            $(document).on('click', '.remove-item', function() {
                let index = $(this).data('index');
                cart.splice(index, 1);
                updateCart();
            });
            
            // Ubah quantity
            $(document).on('click', '.decrease-qty', function() {
                let index = $(this).data('index');
                if (cart[index].quantity > 1) {
                    cart[index].quantity--;
                    cart[index].subtotal = cart[index].quantity * cart[index].harga_jual;
                    updateCart();
                }
            });
            
            $(document).on('click', '.increase-qty', function() {
                let index = $(this).data('index');
                let product = products.find(p => p.id === cart[index].id);
                
                if (cart[index].quantity < product.stok) {
                    cart[index].quantity++;
                    cart[index].subtotal = cart[index].quantity * cart[index].harga_jual;
                    updateCart();
                } else {
                    alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                }
            });
            
            $(document).on('change', '.item-quantity', function() {
                let index = $(this).data('index');
                let newQuantity = parseInt($(this).val());
                let product = products.find(p => p.id === cart[index].id);
                
                if (newQuantity < 1) {
                    newQuantity = 1;
                }
                
                if (newQuantity > product.stok) {
                    alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                    $(this).val(cart[index].quantity);
                    return;
                }
                
                cart[index].quantity = newQuantity;
                cart[index].subtotal = newQuantity * cart[index].harga_jual;
                updateCart();
            });
            
            // Kosongkan keranjang
            $('#clear_cart').on('click', function() {
                if (confirm('Apakah Anda yakin ingin mengosongkan keranjang?')) {
                    cart = [];
                    updateCart();
                }
            });
            
            // Hitung kembalian
            $('#paid_amount').on('input', calculateChange);
            
            function calculateChange() {
                let total = 0;
                cart.forEach(item => {
                    total += item.subtotal;
                });
                
                let paid = parseFloat($('#paid_amount').val()) || 0;
                let change = paid - total;
                
                $('#change_amount').text(`Rp ${change.toLocaleString('id-ID')}`);
                
                if (change < 0) {
                    $('#change_amount').addClass('text-danger');
                } else {
                    $('#change_amount').removeClass('text-danger');
                }
            }
            
            // Proses checkout
            $('#checkout_form').on('submit', function(e) {
                e.preventDefault();
                
                if (cart.length === 0) {
                    alert('Keranjang belanja kosong!');
                    return;
                }
                
                let paymentMethod = $('#payment_method').val();
                if (!paymentMethod) {
                    alert('Pilih metode pembayaran!');
                    return;
                }
                
                let total = 0;
                cart.forEach(item => {
                    total += item.subtotal;
                });
                
                let paid = parseFloat($('#paid_amount').val()) || 0;
                
                if (paid < total) {
                    alert('Jumlah pembayaran kurang!');
                    return;
                }
                
                // Kirim data ke server
                $.ajax({
                    url: 'process_sale.php',
                    type: 'POST',
                    data: {
                        invoice_no: '<?= $invoice_no ?>',
                        customer_id: $('#customer_id').val(),
                        payment_method: paymentMethod,
                        cart: cart,
                        total_amount: total,
                        total_items: cart.reduce((sum, item) => sum + item.quantity, 0)
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('Transaksi berhasil!');
                            cart = [];
                            updateCart();
                            $('#checkout_form')[0].reset();
                            window.location.href = 'sales_list.php';
                        } else {
                            alert('Terjadi kesalahan: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Terjadi kesalahan saat memproses transaksi!');
                    }
                });
            });
        });
    </script>
</body>
</html>