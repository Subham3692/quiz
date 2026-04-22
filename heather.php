<?php
// quiz/admin/database.php
$host = 'localhost';
$dbname = 'awdsite_quiz';
$username = 'awdsite_quiz';
$password = 'Zb_DLy(S0_?0&NuG';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>