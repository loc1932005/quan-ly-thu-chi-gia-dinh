<?php
session_start();
require_once "../config/database.php";
require_once "../includes/functions.php";
if(isset($_SESSION["ma_nguoi_dung"])){header("Location: ../index.php");exit;}
$error="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
    $username=trim($_POST["ten_dang_nhap"]??""); $password=$_POST["mat_khau"]??"";
    $st=$conn->prepare("SELECT * FROM nguoi_dung WHERE ten_dang_nhap=? LIMIT 1");
    $st->bind_param("s",$username);$st->execute();$user=$st->get_result()->fetch_assoc();
    if(!$user) $error="Tên đăng nhập không tồn tại.";
    elseif((int)$user["trang_thai"]!==1) $error="Tài khoản đã bị khóa.";
    elseif(!password_verify($password,$user["mat_khau"])) $error="Mật khẩu không chính xác.";
    else{
        session_regenerate_id(true);
        $_SESSION["ma_nguoi_dung"]=(int)$user["ma_nguoi_dung"];
        $_SESSION["ten_dang_nhap"]=$user["ten_dang_nhap"];
        $_SESSION["ho_ten"]=$user["ho_ten"];
        header("Location: ../index.php");exit;
    }
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng nhập FamilyFinance</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="../assets/css/style.css" rel="stylesheet"></head><body class="auth-page"><div class="auth-card">
<a class="brand" href="../index.php"><span class="brand-mark"> <i class="bi bi-wallet2"></i></span><span>Family<span class="brand-blue">Finance</span></span></a>
<h1>Chào mừng trở lại!</h1><p>Đăng nhập để quản lý tài chính gia đình của bạn.</p>
<?php if($error):?><div class="alert alert-danger py-2 small"><?=e($error)?></div><?php endif;?>
<form method="post"><div class="mb-3"><label class="form-label">Tên đăng nhập</label><input class="form-control" name="ten_dang_nhap" required autofocus></div><div class="mb-3"><label class="form-label">Mật khẩu</label><input class="form-control" type="password" name="mat_khau" required></div><button class="btn btn-primary w-100">Đăng nhập</button></form>
<div class="text-center mt-3 small text-secondary">Chưa có tài khoản? <a class="muted-link" href="register.php">Đăng ký ngay</a></div></div></body></html>
