<?php
include 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}
// Tambahkan kode ini di bagian atas process_sale.php untuk menangani checkout user
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Cek apakah ini checkout dari user (bukan admin)
    if (isset($_POST['user_id'])) {
        $user_id = (int)$_POST['user_id'];
        $payment_method = $conn->real_escape_string($_POST['pembayaran_method']);
        $total_amount = (float)$_POST['total_amount'];
        $total_items = (int)$_POST['total_items'];
        $cart = json_decode($_POST['cart'], true);
        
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
            $stmt->bind_param("sidis", $invoice_no, $user_id, $total_amount, $total_items, $payment_method);
            $stmt->execute();
            $sale_id = $stmt->insert_id;
            
            // Simpan detail penjualan dan update stok
            foreach ($cart as $item) {
                $product_id = (int)$item['id'];
                $qty = (int)$item['qty'];
                $price = (float)$item['harga_jual'];
                $subtotal = $price * $qty;
                
                // Insert sale item
                $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iidd", $sale_id, $product_id, $qty, $price, $subtotal);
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
            $session_id = $_SESSION['session_id'];
            $conn->query("DELETE FROM cart WHERE session_id = '$session_id'");
            
            // Reset cart count
            $_SESSION['cart_count'] = 0;
            
            // Commit transaction
            $conn->commit();
            
            echo json_encode(['success' => true, 'invoice' => $invoice_no]);
        } catch (Exception $e) {
            // Rollback transaction
            $conn->rollback();
            
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
    
    // Kode existing untuk admin tetap di bawah sini
    // ...
}
// Proses transaksi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $invoice_no = $conn->real_escape_string($_POST['invoice_no']);
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $payment_method = $conn->real_escape_string($_POST['payment_method']);
    $total_amount = (float)$_POST['total_amount'];
    $total_items = (int)$_POST['total_items'];
    $cart = json_decode($_POST['cart'], true);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert sales record
        $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sidis", $invoice_no, $customer_id, $total_amount, $total_items, $payment_method);
        $stmt->execute();
        $sale_id = $stmt->insert_id;
        
        // Insert sale items and update product stock
        foreach ($cart as $item) {
            $product_id = (int)$item['id'];
            $qty = (int)$item['quantity'];
            $price = (float)$item['harga_jual'];
            $subtotal = (float)$item['subtotal'];
            
            // Insert sale item
            $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iidd", $sale_id, $product_id, $qty, $price, $subtotal);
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
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>