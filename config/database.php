<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$host = "localhost";
$username = "root";
$password = "";
$database = "quan_ly_thu_chi_gia_dinh";

try {
    $conn = new mysqli($host, $username, $password, $database);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Không thể kết nối cơ sở dữ liệu. Hãy kiểm tra config/database.php và MySQL trong XAMPP. Chi tiết: " . htmlspecialchars($e->getMessage()));
}
