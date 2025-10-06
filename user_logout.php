<?php
session_start();
// Hapus session user
unset($_SESSION['user_id']);
unset($_SESSION['user_nama']);
unset($_SESSION['user_email']);
header('Location: index.php');
exit();
?>