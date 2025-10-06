<?php
include 'koneksi.php';

// Generate session ID jika belum ada
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = session_id();
}

 $session_id = $_SESSION['session_id'];

if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    
    // Cek produk
    $result = $conn->query("SELECT * FROM products WHERE id = $product_id");
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        // Cek stok
        if ($product['stok'] > 0) {
            // Cek apakah produk sudah ada di keranjang
            $result = $conn->query("SELECT * FROM cart WHERE session_id = '$session_id' AND product_id = $product_id");
            
            if ($result->num_rows > 0) {
                // Update quantity
                $cart_item = $result->fetch_assoc();
                $new_qty = $cart_item['qty'] + 1;
                
                // Cek stok lagi
                if ($new_qty <= $product['stok']) {
                    $conn->query("UPDATE cart SET qty = $new_qty WHERE id = " . $cart_item['id']);
                }
            } else {
                // Tambah item baru
                $conn->query("INSERT INTO cart (session_id, product_id, qty, price) VALUES ('$session_id', $product_id, 1, " . $product['harga_jual'] . ")");
            }
            
            // Update cart count
            $result = $conn->query("SELECT SUM(qty) as total FROM cart WHERE session_id = '$session_id'");
            $row = $result->fetch_assoc();
            $_SESSION['cart_count'] = $row['total'] ?: 0;
        }
    }
}

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit();
?>