<?php
// config/db.php
$host = "localhost";
$db   = "kerja_bapak";
$user = "root";
$pass = ""; // default XAMPP biasanya kosong

try {
  $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Exception $e) {
  die("Koneksi DB gagal: " . $e->getMessage());
}