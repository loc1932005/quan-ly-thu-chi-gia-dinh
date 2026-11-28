<?php
session_start();
require_once "../config/database.php";
require_once "../includes/functions.php";
if(isset($_SESSION["ma_nguoi_dung"])){header("Location: ../index.php");exit;}
$error="";$success="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
 $username=trim($_POST["ten_dang_nhap"]??"");$password=$_POST["mat_khau"]??"";$name=trim($_POST["ho_ten"]??"");$email=trim($_POST["email"]??"");$phone=trim($_POST["so_dien_thoai"]??"");
 if($username===""||$password===""||$name==="")$error="Vui lòng nhập các trường bắt buộc.";
 elseif(strlen($password)<6)$error="Mật khẩu phải có ít nhất 6 ký tự.";
 else{
  $st=$conn->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE ten_dang_nhap=? OR (email=? AND ?<>'') LIMIT 1");$st->bind_param("sss",$username,$email,$email);$st->execute();
  if($st->get_result()->num_rows)$error="Tên đăng nhập hoặc email đã tồn tại.";
  else{$hash=password_hash($password,PASSWORD_DEFAULT);$st=$conn->prepare("INSERT INTO nguoi_dung(ten_dang_nhap,mat_khau,ho_ten,email,so_dien_thoai,trang_thai) VALUES(?,?,?,?,?,1)");$st->bind_param("sssss",$username,$hash,$name,$email,$phone);$st->execute();$success="Đăng ký thành công. Bạn có thể đăng nhập.";}
 }
}
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng ký FamilyFinance</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="../assets/css/style.css" rel="stylesheet"></head><body class="auth-page"><div class="auth-card">
<a class="brand" href="../index.php"><span class="brand-mark"><i class="bi bi-wallet2"></i></span><span>Family<span class="brand-blue">Finance</span></span></a><h1>Tạo tài khoản mới</h1><p>Bắt đầu quản lý thu chi một cách khoa học.</p>
<?php if($error):?><div class="alert alert-danger py-2 small"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="alert alert-success py-2 small"><?=e($success)?></div><?php endif;?>
<form method="post"><div class="mb-2"><label class="form-label">Họ tên *</label><input class="form-control" name="ho_ten" required></div><div class="mb-2"><label class="form-label">Tên đăng nhập *</label><input class="form-control" name="ten_dang_nhap" required></div><div class="mb-2"><label class="form-label">Mật khẩu *</label><input class="form-control" type="password" name="mat_khau" minlength="6" required></div><div class="mb-2"><label class="form-label">Email</label><input class="form-control" type="email" name="email"></div><div class="mb-3"><label class="form-label">Số điện thoại</label><input class="form-control" name="so_dien_thoai"></div><button class="btn btn-primary w-100">Đăng ký</button></form><div class="text-center mt-3 small text-secondary">Đã có tài khoản? <a class="muted-link" href="login.php">Đăng nhập</a></div></div></body></html>
