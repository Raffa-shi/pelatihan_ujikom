<?php
// Database Configuration
$db_host = '127.0.0.1'; // Using 127.0.0.1 for faster DNS resolution on localhost
$db_user = 'root';
$db_pass = '';
$db_name = 'db_penggajian';

// Establish Connection
$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check Connection
if (!$conn) {
    die("<div style='font-family: Poppins, sans-serif; padding: 20px; background: #fff5f5; color: #e53e3e; border: 1px solid #fed7d7; border-radius: 8px; margin: 20px auto; max-width: 600px;'>
            <h3 style='margin-top: 0;'>Koneksi Database Gagal!</h3>
            <p>Error: " . mysqli_connect_error() . "</p>
         </div>");
}
?>
