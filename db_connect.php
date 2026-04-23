<?php
// db_connect.php atau di dalam core model-mu

$host = 'localhost';
$db   = 'nama_database_mu'; // Ganti dengan nama database yang sesuai
$user = 'root';             // Ganti dengan username DB
$pass = '';                 // Ganti dengan password DB
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Tangkap error diam-diam di background, jangan lempar ke UI
    error_log($e->getMessage());
    exit('Database connection failed.');
}
?>