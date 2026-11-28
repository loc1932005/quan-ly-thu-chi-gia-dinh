<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION["ma_nguoi_dung"])) {
    header("Location: auth/login.php");
    exit;
}
