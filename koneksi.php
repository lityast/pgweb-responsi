<?php
// Konfigurasi koneksi database
$host = "localhost";
$user = "root";
$password = "";
$database = "db_faskes_jogja";

// Membuat koneksi ke database MySQL
$conn = mysqli_connect($host, $user, $password, $database);

// Mengecek apakah koneksi berhasil
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Mengatur karakter encoding agar mendukung teks dengan benar
mysqli_set_charset($conn, "utf8mb4");
?>