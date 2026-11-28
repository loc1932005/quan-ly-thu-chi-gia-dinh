
<?php
require_once "config/database.php";
require_once "includes/functions.php";
require_once "includes/auth.php";

$userId = (int)$_SESSION["ma_nguoi_dung"];
$familyId = current_family_id($conn, $userId);

$page = $_GET["page"] ?? "dashboard";
$allowed = ["dashboard","transactions","wallets","categories","family","alerts","reports"];
if (!in_array($page, $allowed, true)) $page = "dashboard";

$titles = [
    "dashboard" => "Tổng quan",
    "transactions" => "Quản lý giao dịch",
    "wallets" => "Quản lý ví tiền",
    "categories" => "Danh mục thu chi",
    "family" => "Gia đình & thành viên",
    "alerts" => "Trung tâm cảnh báo",
    "reports" => "Thống kê báo cáo"
];

$activePage = $page;
$pageTitle = $titles[$page];
$success = "";
$error = "";

function go(string $page) {
    header("Location: index.php?page=" . $page);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    try {
        if ($action === "create_family") {
            $name = trim($_POST["ten_gia_dinh"] ?? "");
            $desc = trim($_POST["mo_ta"] ?? "");

            if ($name === "") throw new Exception("Vui lòng nhập tên gia đình.");

            $conn->begin_transaction();

            $st = $conn->prepare("INSERT INTO gia_dinh(ten_gia_dinh,mo_ta,ma_nguoi_tao) VALUES(?,?,?)");
            $st->bind_param("ssi", $name, $desc, $userId);
            $st->execute();

            $fid = $conn->insert_id;

            $st = $conn->prepare("INSERT INTO thanh_vien_gia_dinh(ma_gia_dinh,ma_nguoi_dung,vai_tro,trang_thai) VALUES(?,?,'Admin','Hoat dong')");
            $st->bind_param("ii", $fid, $userId);
            $st->execute();

            $conn->commit();

            $_SESSION["flash"] = "Tạo gia đình thành công.";
            go("family");
        }

        if ($action === "add_wallet") {
            $name = trim($_POST["ten_vi"] ?? "");
            $type = $_POST["loai_vi"] ?? "Ca nhan";
            $balance = (float)($_POST["so_du"] ?? 0);

            if ($name === "") throw new Exception("Vui lòng nhập tên ví.");
            if ($type === "Chung" && !$familyId) {
                throw new Exception("Bạn cần tạo gia đình trước khi tạo ví chung.");
            }

            $fid = $type === "Chung" ? $familyId : null;

            $st = $conn->prepare("INSERT INTO vi_tien(ma_gia_dinh,ma_nguoi_dung,ten_vi,loai_vi,so_du) VALUES(?,?,?,?,?)");
            $st->bind_param("iissd", $fid, $userId, $name, $type, $balance);
            $st->execute();

            $_SESSION["flash"] = "Thêm ví tiền thành công.";
            go("wallets");
        }

        if ($action === "update_wallet") {
            $id = (int)($_POST["ma_vi"] ?? 0);
            $name = trim($_POST["ten_vi"] ?? "");

            if ($id <= 0 || $name === "") {
                throw new Exception("Vui lòng nhập tên ví hợp lệ.");
            }

            $st = $conn->prepare("UPDATE vi_tien SET ten_vi=? WHERE ma_vi=? AND ma_nguoi_dung=?");
            $st->bind_param("sii", $name, $id, $userId);
            $st->execute();

            if ($st->affected_rows === 0) {
                $ck = $conn->prepare("SELECT ma_vi FROM vi_tien WHERE ma_vi=? AND ma_nguoi_dung=?");
                $ck->bind_param("ii", $id, $userId);
                $ck->execute();

                if (!$ck->get_result()->fetch_assoc()) {
                    throw new Exception("Bạn không có quyền sửa ví này.");
                }
            }

            $_SESSION["flash"] = "Cập nhật tên ví thành công.";
            go("wallets");
        }

        if ($action === "delete_wallet") {
            $id = (int)($_POST["ma_vi"] ?? 0);

            if ($id <= 0) throw new Exception("Mã ví không hợp lệ.");

            $st = $conn->prepare("SELECT ma_vi FROM vi_tien WHERE ma_vi=? AND ma_nguoi_dung=?");
            $st->bind_param("ii", $id, $userId);
            $st->execute();

            if (!$st->get_result()->fetch_assoc()) {
                throw new Exception("Bạn không có quyền xóa ví này.");
            }

            $st = $conn->prepare("SELECT COUNT(*) AS total FROM giao_dich_thu_chi WHERE ma_vi=?");
            $st->bind_param("i", $id);
            $st->execute();

            $count = (int)$st->get_result()->fetch_assoc()["total"];

            if ($count > 0) {
                throw new Exception("Không thể xóa ví vì đã có giao dịch.");
            }

            $st = $conn->prepare("DELETE FROM vi_tien WHERE ma_vi=? AND ma_nguoi_dung=?");
            $st->bind_param("ii", $id, $userId);
            $st->execute();

            $_SESSION["flash"] = "Đã xóa ví tiền.";
            go("wallets");
        }

        if ($action === "add_category") {
            if (!$familyId) {
                throw new Exception("Bạn cần tạo gia đình trước khi thêm danh mục.");
            }

            $name = trim($_POST["ten_danh_muc"] ?? "");
            $type = $_POST["loai_danh_muc"] ?? "Chi";
            $desc = trim($_POST["mo_ta"] ?? "");

            if ($name === "") throw new Exception("Vui lòng nhập tên danh mục.");
            if (!in_array($type, ["Thu", "Chi"], true)) {
                throw new Exception("Loại danh mục không hợp lệ.");
            }

            $st = $conn->prepare("INSERT INTO danh_muc_thu_chi(ma_gia_dinh,ten_danh_muc,loai_danh_muc,mo_ta) VALUES(?,?,?,?)");
            $st->bind_param("isss", $familyId, $name, $type, $desc);
            $st->execute();

            $_SESSION["flash"] = "Thêm danh mục thành công.";
            go("categories");
        }

        if ($action === "update_category") {
            if (!$familyId) throw new Exception("Bạn chưa có gia đình.");

            $id = (int)($_POST["ma_danh_muc"] ?? 0);
            $name = trim($_POST["ten_danh_muc"] ?? "");
            $desc = trim($_POST["mo_ta"] ?? "");

            if ($id <= 0 || $name === "") {
                throw new Exception("Vui lòng nhập tên danh mục hợp lệ.");
            }

            $st = $conn->prepare("UPDATE danh_muc_thu_chi SET ten_danh_muc=?,mo_ta=? WHERE ma_danh_muc=? AND ma_gia_dinh=?");
            $st->bind_param("ssii", $name, $desc, $id, $familyId);
            $st->execute();

            if ($st->affected_rows === 0) {
                $ck = $conn->prepare("SELECT ma_danh_muc FROM danh_muc_thu_chi WHERE ma_danh_muc=? AND ma_gia_dinh=?");
                $ck->bind_param("ii", $id, $familyId);
                $ck->execute();

                if (!$ck->get_result()->fetch_assoc()) {
                    throw new Exception("Không tìm thấy danh mục hoặc bạn không có quyền sửa.");
                }
            }

            $_SESSION["flash"] = "Cập nhật danh mục thành công.";
            go("categories");
        }

        if ($action === "delete_category") {
            if (!$familyId) throw new Exception("Bạn chưa có gia đình.");

            $id = (int)($_POST["ma_danh_muc"] ?? 0);
            if ($id <= 0) throw new Exception("Mã danh mục không hợp lệ.");

            $st = $conn->prepare("SELECT ma_danh_muc FROM danh_muc_thu_chi WHERE ma_danh_muc=? AND ma_gia_dinh=?");
            $st->bind_param("ii", $id, $familyId);
            $st->execute();

            if (!$st->get_result()->fetch_assoc()) {
                throw new Exception("Không tìm thấy danh mục hoặc bạn không có quyền xóa.");
            }

            $st = $conn->prepare("SELECT COUNT(*) AS total FROM giao_dich_thu_chi WHERE ma_danh_muc=?");
            $st->bind_param("i", $id);
            $st->execute();

            $total = (int)$st->get_result()->fetch_assoc()["total"];

            if ($total > 0) {
                throw new Exception("Không thể xóa danh mục vì đã có giao dịch sử dụng.");
            }

            $st = $conn->prepare("DELETE FROM danh_muc_thu_chi WHERE ma_danh_muc=? AND ma_gia_dinh=?");
            $st->bind_param("ii", $id, $familyId);
            $st->execute();

            $_SESSION["flash"] = "Đã xóa danh mục.";
            go("categories");
        }

        if ($action === "add_transaction") {
            $wallet = (int)($_POST["ma_vi"] ?? 0);
            $category = (int)($_POST["ma_danh_muc"] ?? 0);
            $type = $_POST["loai_giao_dich"] ?? "Chi";
            $amount = (float)($_POST["so_tien"] ?? 0);
            $title = trim($_POST["tieu_de"] ?? "");
            $desc = trim($_POST["mo_ta"] ?? "");
            $date = $_POST["ngay_giao_dich"] ?? date("Y-m-d\TH:i");

            if ($wallet <= 0 || $category <= 0 || $amount <= 0 || $title === "") {
                throw new Exception("Vui lòng nhập đầy đủ thông tin giao dịch hợp lệ.");
            }

            $st = $conn->prepare("SELECT ma_gia_dinh FROM vi_tien WHERE ma_vi=? AND (ma_nguoi_dung=? OR (? IS NOT NULL AND ma_gia_dinh=?))");
            $st->bind_param("iiii", $wallet, $userId, $familyId, $familyId);
            $st->execute();
            $wr = $st->get_result()->fetch_assoc();

            if (!$wr) throw new Exception("Ví tiền không hợp lệ hoặc bạn không có quyền sử dụng.");

            $st = $conn->prepare("SELECT ma_gia_dinh,loai_danh_muc FROM danh_muc_thu_chi WHERE ma_danh_muc=?");
            $st->bind_param("i", $category);
            $st->execute();
            $cr = $st->get_result()->fetch_assoc();

            if (!$cr || $cr["loai_danh_muc"] !== $type) {
                throw new Exception("Danh mục không khớp với loại giao dịch.");
            }

            $fid = $wr["ma_gia_dinh"] ? (int)$wr["ma_gia_dinh"] : null;

            if ($fid !== null && (int)$cr["ma_gia_dinh"] !== $fid) {
                throw new Exception("Danh mục không thuộc gia đình của ví.");
            }

            $dt = str_replace("T", " ", $date);
            if (strlen($dt) === 16) $dt .= ":00";

            $st = $conn->prepare("INSERT INTO giao_dich_thu_chi(ma_gia_dinh,ma_vi,ma_nguoi_dung,ma_danh_muc,loai_giao_dich,so_tien,tieu_de,mo_ta,ngay_giao_dich) VALUES(?,?,?,?,?,?,?,?,?)");
            $st->bind_param("iiiisdsss", $fid, $wallet, $userId, $category, $type, $amount, $title, $desc, $dt);
            $st->execute();

            $delta = $type === "Thu" ? $amount : -$amount;
            $st = $conn->prepare("UPDATE vi_tien SET so_du=so_du+? WHERE ma_vi=?");
            $st->bind_param("di", $delta, $wallet);
            $st->execute();

            $_SESSION["flash"] = "Đã lưu giao dịch và cập nhật số dư ví.";
            go("transactions");
        }

        if ($action === "update_transaction") {
            $id = (int)($_POST["ma_giao_dich"] ?? 0);
            $wallet = (int)($_POST["ma_vi"] ?? 0);
            $category = (int)($_POST["ma_danh_muc"] ?? 0);
            $type = $_POST["loai_giao_dich"] ?? "Chi";
            $amount = (float)($_POST["so_tien"] ?? 0);
            $title = trim($_POST["tieu_de"] ?? "");
            $desc = trim($_POST["mo_ta"] ?? "");
            $date = $_POST["ngay_giao_dich"] ?? "";

            if ($id <= 0 || $wallet <= 0 || $category <= 0 || $amount <= 0 || $title === "" || !in_array($type, ["Thu", "Chi"], true)) {
                throw new Exception("Thông tin giao dịch không hợp lệ.");
            }

            $conn->begin_transaction();

            $st = $conn->prepare("SELECT * FROM giao_dich_thu_chi WHERE ma_giao_dich=? AND ma_nguoi_dung=? FOR UPDATE");
            $st->bind_param("ii", $id, $userId);
            $st->execute();
            $old = $st->get_result()->fetch_assoc();

            if (!$old) throw new Exception("Không tìm thấy giao dịch hoặc bạn không có quyền sửa.");

            $st = $conn->prepare("SELECT ma_gia_dinh FROM vi_tien WHERE ma_vi=? AND (ma_nguoi_dung=? OR (? IS NOT NULL AND ma_gia_dinh=?))");
            $st->bind_param("iiii", $wallet, $userId, $familyId, $familyId);
            $st->execute();
            $wr = $st->get_result()->fetch_assoc();

            if (!$wr) throw new Exception("Ví tiền không hợp lệ hoặc bạn không có quyền sử dụng.");

            $st = $conn->prepare("SELECT ma_gia_dinh,loai_danh_muc FROM danh_muc_thu_chi WHERE ma_danh_muc=?");
            $st->bind_param("i", $category);
            $st->execute();
            $cr = $st->get_result()->fetch_assoc();

            if (!$cr || $cr["loai_danh_muc"] !== $type) {
                throw new Exception("Danh mục không khớp với loại giao dịch.");
            }

            $newFid = $wr["ma_gia_dinh"] ? (int)$wr["ma_gia_dinh"] : null;

            if ($newFid !== null && (int)$cr["ma_gia_dinh"] !== $newFid) {
                throw new Exception("Danh mục không thuộc gia đình của ví.");
            }

            $oldDelta = $old["loai_giao_dich"] === "Thu" ? (float)$old["so_tien"] : -(float)$old["so_tien"];
            $reverse = -$oldDelta;

            $st = $conn->prepare("UPDATE vi_tien SET so_du=so_du+? WHERE ma_vi=?");
            $st->bind_param("di", $reverse, $old["ma_vi"]);
            $st->execute();

            $newDelta = $type === "Thu" ? $amount : -$amount;

            $st = $conn->prepare("UPDATE vi_tien SET so_du=so_du+? WHERE ma_vi=?");
            $st->bind_param("di", $newDelta, $wallet);
            $st->execute();

            $dt = str_replace("T", " ", $date);
            if (strlen($dt) === 16) $dt .= ":00";

            $newFidParam = $newFid ?? 0;

            $st = $conn->prepare("UPDATE giao_dich_thu_chi SET ma_gia_dinh=NULLIF(?,0),ma_vi=?,ma_danh_muc=?,loai_giao_dich=?,so_tien=?,tieu_de=?,mo_ta=?,ngay_giao_dich=? WHERE ma_giao_dich=? AND ma_nguoi_dung=?");
            $st->bind_param("iiisdsssii", $newFidParam, $wallet, $category, $type, $amount, $title, $desc, $dt, $id, $userId);
            $st->execute();

            $conn->commit();

            $_SESSION["flash"] = "Đã cập nhật giao dịch và số dư ví.";
            go("transactions");
        }

        if ($action === "delete_transaction") {
            $id = (int)($_POST["ma_giao_dich"] ?? 0);
            if ($id <= 0) throw new Exception("Mã giao dịch không hợp lệ.");

            $conn->begin_transaction();

            $st = $conn->prepare("SELECT * FROM giao_dich_thu_chi WHERE ma_giao_dich=? AND ma_nguoi_dung=? FOR UPDATE");
            $st->bind_param("ii", $id, $userId);
            $st->execute();
            $tx = $st->get_result()->fetch_assoc();

            if (!$tx) throw new Exception("Không tìm thấy giao dịch hoặc bạn không có quyền xóa.");

            $delta = $tx["loai_giao_dich"] === "Thu" ? -(float)$tx["so_tien"] : (float)$tx["so_tien"];

            $st = $conn->prepare("UPDATE vi_tien SET so_du=so_du+? WHERE ma_vi=?");
            $st->bind_param("di", $delta, $tx["ma_vi"]);
            $st->execute();

            $st = $conn->prepare("DELETE FROM giao_dich_thu_chi WHERE ma_giao_dich=? AND ma_nguoi_dung=?");
            $st->bind_param("ii", $id, $userId);
            $st->execute();

            $conn->commit();

            $_SESSION["flash"] = "Đã xóa giao dịch và hoàn điều chỉnh số dư ví.";
            go("transactions");
        }

        if ($action === "mark_read") {
            $id = (int)($_POST["ma_canh_bao"] ?? 0);

            $st = $conn->prepare("UPDATE canh_bao SET da_doc=1 WHERE ma_canh_bao=? AND ma_nguoi_dung=?");
            $st->bind_param("ii", $id, $userId);
            $st->execute();

            $_SESSION["flash"] = "Đã đánh dấu cảnh báo đã đọc.";
            go("alerts");
        }

    } catch (Throwable $ex) {
        if ($conn->errno || $conn->connect_errno) {
            // Giữ nguyên lỗi để hiển thị bên dưới.
        }
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        $error = $ex->getMessage();
    }
}

if (isset($_SESSION["flash"])) {
    $success = $_SESSION["flash"];
    unset($_SESSION["flash"]);
}

require "includes/header.php";
?>

<?php if ($success): ?>
<div class="alert alert-success py-2 small"><?=e($success)?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger py-2 small"><?=e($error)?></div>
<?php endif; ?>

<?php

if ($page === "dashboard"):

    $scopeSql = $familyId
        ? "(ma_gia_dinh=? OR ma_nguoi_dung=?)"
        : "ma_nguoi_dung=?";

    $st = $conn->prepare("SELECT
        COALESCE(SUM(CASE WHEN loai_giao_dich='Thu' THEN so_tien ELSE 0 END),0) thu,
        COALESCE(SUM(CASE WHEN loai_giao_dich='Chi' THEN so_tien ELSE 0 END),0) chi
        FROM giao_dich_thu_chi WHERE ".$scopeSql);

    if ($familyId) {
        $st->bind_param("ii", $familyId, $userId);
    } else {
        $st->bind_param("i", $userId);
    }

    $st->execute();
    $tot = $st->get_result()->fetch_assoc();

    $st = $conn->prepare("SELECT COALESCE(SUM(so_du),0) tong
        FROM vi_tien
        WHERE ma_nguoi_dung=? OR (ma_gia_dinh IS NOT NULL AND ma_gia_dinh=?)");
    $st->bind_param("ii", $userId, $familyId);
    $st->execute();
    $balance = (float)$st->get_result()->fetch_assoc()["tong"];

    $st = $conn->prepare("SELECT gd.*,dm.ten_danh_muc,vt.ten_vi
        FROM giao_dich_thu_chi gd
        JOIN danh_muc_thu_chi dm ON gd.ma_danh_muc=dm.ma_danh_muc
        JOIN vi_tien vt ON gd.ma_vi=vt.ma_vi
        WHERE gd.ma_nguoi_dung=? OR (? IS NOT NULL AND gd.ma_gia_dinh=?)
        ORDER BY gd.ngay_giao_dich DESC LIMIT 6");
    $st->bind_param("iii", $userId, $familyId, $familyId);
    $st->execute();
    $recent = $st->get_result();

    $st = $conn->prepare("SELECT ten_vi,loai_vi,so_du
        FROM vi_tien
        WHERE ma_nguoi_dung=? OR (? IS NOT NULL AND ma_gia_dinh=?)
        ORDER BY loai_vi DESC");
    $st->bind_param("iii", $userId, $familyId, $familyId);
    $st->execute();
    $wallets = $st->get_result();

    $st = $conn->prepare("SELECT cb.*,l.ten_loai_canh_bao
        FROM canh_bao cb
        JOIN loai_canh_bao l ON cb.ma_loai_canh_bao=l.ma_loai_canh_bao
        WHERE cb.ma_nguoi_dung=?
        ORDER BY cb.ngay_tao DESC LIMIT 3");
    $st->bind_param("i", $userId);
    $st->execute();
    $alerts = $st->get_result();

    $net = (float)$tot["thu"] - (float)$tot["chi"];
?>

<div class="welcome-row">
    <div>
        <h2>Xin chào, <?=e($_SESSION["ho_ten"])?> 👋</h2>
        <p>Dưới đây là tình hình tài chính của bạn<?= $familyId ? " và gia đình." : "." ?></p>
    </div>
    <a class="btn btn-primary" href="index.php?page=transactions">
        <i class="bi bi-plus-lg me-1"></i>Thêm giao dịch
    </a>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">Tổng số dư
                <span class="stat-icon icon-blue"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="stat-value"><?=money($balance)?></div>
            <div class="stat-foot">Tổng số dư các ví đang hiển thị</div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">Tổng thu
                <span class="stat-icon icon-green"><i class="bi bi-arrow-down-left"></i></span>
            </div>
            <div class="stat-value"><?=money($tot["thu"])?></div>
            <div class="stat-foot">Thu nhập theo dữ liệu đã ghi nhận</div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">Tổng chi
                <span class="stat-icon icon-red"><i class="bi bi-arrow-up-right"></i></span>
            </div>
            <div class="stat-value"><?=money($tot["chi"])?></div>
            <div class="stat-foot">Chi tiêu theo dữ liệu đã ghi nhận</div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-top">Chênh lệch thu chi
                <span class="stat-icon icon-violet"><i class="bi bi-piggy-bank"></i></span>
            </div>
            <div class="stat-value"><?=money($net)?></div>
            <div class="stat-foot">Tổng thu trừ tổng chi</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-xl-8">
        <div class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Tổng quan thu & chi</h3>
                    <p>So sánh thu nhập và chi tiêu theo dữ liệu hiện có</p>
                </div>
                <span class="pill pill-blue">Tất cả giao dịch</span>
            </div>
            <div class="chart-wrap">
                <canvas id="incomeExpenseChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Ví tiền của tôi</h3>
                    <p>Số dư theo từng ví</p>
                </div>
                <a href="index.php?page=wallets">Xem tất cả</a>
            </div>

            <?php if ($wallets->num_rows): ?>
                <?php while ($w = $wallets->fetch_assoc()): ?>
                    <div class="wallet-item">
                        <div class="wallet-left">
                            <span class="wallet-icon"><i class="bi bi-wallet2"></i></span>
                            <div>
                                <strong><?=e($w["ten_vi"])?></strong>
                                <small><?=$w["loai_vi"] === "Chung" ? "Ví chung" : "Ví cá nhân"?></small>
                            </div>
                        </div>
                        <div class="wallet-amount"><?=money($w["so_du"])?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-wallet"></i>Chưa có ví tiền
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-8">
        <div class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Giao dịch gần đây</h3>
                    <p>Các khoản thu chi mới nhất</p>
                </div>
                <a href="index.php?page=transactions">Xem tất cả</a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nội dung</th>
                            <th>Danh mục</th>
                            <th>Ngày</th>
                            <th>Số tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($recent->num_rows): ?>
                        <?php while ($r = $recent->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="tx-title"><?=e($r["tieu_de"])?></div>
                                    <div class="tx-sub"><?=e($r["ten_vi"])?></div>
                                </td>
                                <td><?=e($r["ten_danh_muc"])?></td>
                                <td><?=date("d/m/Y", strtotime($r["ngay_giao_dich"]))?></td>
                                <td class="<?=$r["loai_giao_dich"] === "Thu" ? "positive" : "negative"?>">
                                    <?=$r["loai_giao_dich"] === "Thu" ? "+" : "-"?><?=money($r["so_tien"])?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-4">
                                Chưa có giao dịch nào.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4">
        <div class="panel">
            <div class="panel-heading">
                <div>
                    <h3>Cảnh báo gần đây</h3>
                    <p>Thông tin cần bạn chú ý</p>
                </div>
                <a href="index.php?page=alerts">Xem tất cả</a>
            </div>

            <?php if ($alerts->num_rows): ?>
                <?php while ($a = $alerts->fetch_assoc()): ?>
                    <div class="alert-item">
                        <span class="alert-symbol"><i class="bi bi-exclamation-triangle"></i></span>
                        <div>
                            <strong><?=e($a["tieu_de"])?></strong>
                            <small>
                                <?=e($a["ten_loai_canh_bao"])?> ·
                                <?=date("d/m/Y", strtotime($a["ngay_tao"]))?>
                            </small>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-check-circle"></i>Chưa có cảnh báo
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('incomeExpenseChart'), {
    type: 'bar',
    data: {
        labels: ['Tổng quan'],
        datasets: [
            {
                label: 'Thu',
                data: [<?=json_encode((float)$tot["thu"])?>],
                backgroundColor: '#27b77a',
                borderRadius: 8
            },
            {
                label: 'Chi',
                data: [<?=json_encode((float)$tot["chi"])?>],
                backgroundColor: '#f07883',
                borderRadius: 8
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    boxWidth: 7,
                    font: {family: 'Be Vietnam Pro', size: 10}
                }
            }
        },
        scales: {
            x: {grid: {display: false}},
            y: {
                beginAtZero: true,
                grid: {color: '#f0f3f8'},
                ticks: {
                    callback: v => new Intl.NumberFormat('vi-VN', {
                        notation: 'compact'
                    }).format(v)
                }
            }
        }
    }
});
</script>

<?php
elseif ($page === "family"):

    $st = $conn->prepare("SELECT gd.*,tv.vai_tro
        FROM gia_dinh gd
        JOIN thanh_vien_gia_dinh tv ON gd.ma_gia_dinh=tv.ma_gia_dinh
        WHERE tv.ma_nguoi_dung=? AND tv.trang_thai='Hoat dong'
        ORDER BY gd.ma_gia_dinh DESC");
    $st->bind_param("i", $userId);
    $st->execute();
    $families = $st->get_result();
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h2 class="page-title">Gia đình & thành viên</h2>
        <div class="page-subtitle">Tạo gia đình và theo dõi thành viên đang tham gia.</div>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#familyModal">
        <i class="bi bi-plus-lg me-1"></i>Tạo gia đình
    </button>
</div>

<div class="row g-3">
<?php if ($families->num_rows): ?>
    <?php while ($f = $families->fetch_assoc()): ?>
        <?php
        $fid = (int)$f["ma_gia_dinh"];

        $st2 = $conn->prepare("SELECT nd.ho_ten,nd.email,tv.vai_tro,tv.trang_thai
            FROM thanh_vien_gia_dinh tv
            JOIN nguoi_dung nd ON tv.ma_nguoi_dung=nd.ma_nguoi_dung
            WHERE tv.ma_gia_dinh=?
            ORDER BY tv.vai_tro");
        $st2->bind_param("i", $fid);
        $st2->execute();
        $members = $st2->get_result();
        ?>

        <div class="col-12 col-xl-6">
            <div class="panel">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <span class="stat-icon icon-blue mb-3">
                            <i class="bi bi-house-heart"></i>
                        </span>
                        <h3 class="h6 fw-bold mb-1"><?=e($f["ten_gia_dinh"])?></h3>
                        <p class="text-secondary small mb-2"><?=e($f["mo_ta"])?></p>
                    </div>
                    <span class="pill pill-blue"><?=e($f["vai_tro"])?></span>
                </div>

                <div class="border-top pt-3 mt-2">
                    <div class="small fw-bold mb-2">Thành viên</div>

                    <?php while ($m = $members->fetch_assoc()): ?>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <div>
                                <strong class="small"><?=e($m["ho_ten"])?></strong>
                                <div class="text-secondary" style="font-size:10px">
                                    <?=e($m["email"])?>
                                </div>
                            </div>
                            <span class="pill <?=$m["vai_tro"] === "Admin" ? "pill-blue" : "pill-gray"?>">
                                <?=e($m["vai_tro"])?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <div class="col-12">
        <div class="panel empty-state">
            <i class="bi bi-people"></i>
            <strong>Bạn chưa tham gia gia đình nào</strong>
            <p class="small">Tạo gia đình để bắt đầu quản lý tài chính chung.</p>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#familyModal">
                Tạo gia đình đầu tiên
            </button>
        </div>
    </div>
<?php endif; ?>
</div>

<div class="modal fade" id="familyModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <input type="hidden" name="action" value="create_family">

            <div class="modal-header">
                <h5 class="modal-title fs-6 fw-bold">Tạo gia đình mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <label class="form-label">Tên gia đình *</label>
                <input class="form-control mb-3" name="ten_gia_dinh" required>

                <label class="form-label">Mô tả</label>
                <textarea class="form-control" name="mo_ta" rows="3"></textarea>
            </div>

            <div class="modal-footer">
                <button class="btn btn-light" data-bs-dismiss="modal" type="button">Hủy</button>
                <button class="btn btn-primary">Tạo gia đình</button>
            </div>
        </form>
    </div>
</div>

<?php
elseif ($page === "wallets"):

    $st = $conn->prepare("SELECT *
        FROM vi_tien
        WHERE ma_nguoi_dung=? OR (? IS NOT NULL AND ma_gia_dinh=?)
        ORDER BY ma_vi DESC");
    $st->bind_param("iii", $userId, $familyId, $familyId);
    $st->execute();
    $walletRows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h2 class="page-title">Ví tiền</h2>
        <div class="page-subtitle">Theo dõi số dư ví chung và ví cá nhân.</div>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#walletModal">
        <i class="bi bi-plus-lg me-1"></i>Thêm ví
    </button>
</div>

<div class="row g-3">
<?php if (count($walletRows)): ?>
    <?php foreach ($walletRows as $w): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <div class="panel">
                <div class="d-flex justify-content-between">
                    <span class="stat-icon icon-blue"><i class="bi bi-wallet2"></i></span>
                    <span class="pill <?=$w["loai_vi"] === "Chung" ? "pill-blue" : "pill-gray"?>">
                        <?=$w["loai_vi"] === "Chung" ? "Ví chung" : "Ví cá nhân"?>
                    </span>
                </div>

                <div class="mt-3 text-secondary small"><?=e($w["ten_vi"])?></div>
                <div class="stat-value"><?=money($w["so_du"])?></div>
                <div class="stat-foot">
                    Ngày tạo: <?=date("d/m/Y", strtotime($w["ngay_tao"]))?>
                </div>

                <?php if ((int)$w["ma_nguoi_dung"] === $userId): ?>
                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-sm btn-outline-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#editWallet<?=$w["ma_vi"]?>">
                            Sửa tên ví
                        </button>

                        <form method="post"
                            onsubmit="return confirm('Bạn có chắc muốn xóa ví này? Chỉ xóa được khi ví chưa có giao dịch.');">
                            <input type="hidden" name="action" value="delete_wallet">
                            <input type="hidden" name="ma_vi" value="<?=$w["ma_vi"]?>">
                            <button class="btn btn-sm btn-outline-danger">Xóa ví</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="col-12">
        <div class="panel empty-state">
            <i class="bi bi-wallet"></i>Chưa có ví tiền. Hãy thêm ví đầu tiên.
        </div>
    </div>
<?php endif; ?>
</div>

<?php foreach ($walletRows as $w): ?>
    <?php if ((int)$w["ma_nguoi_dung"] === $userId): ?>
        <div class="modal fade" id="editWallet<?=$w["ma_vi"]?>" tabindex="-1">
            <div class="modal-dialog">
                <form class="modal-content" method="post">
                    <input type="hidden" name="action" value="update_wallet">
                    <input type="hidden" name="ma_vi" value="<?=$w["ma_vi"]?>">

                    <div class="modal-header">
                        <h5 class="modal-title fs-6 fw-bold">Sửa tên ví</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body">
                        <label class="form-label">Tên ví *</label>
                        <input class="form-control" name="ten_vi"
                            value="<?=e($w["ten_vi"])?>" required maxlength="100">
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                        <button class="btn btn-primary">Lưu thay đổi</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<div class="modal fade" id="walletModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <input type="hidden" name="action" value="add_wallet">

            <div class="modal-header">
                <h5 class="modal-title fs-6 fw-bold">Thêm ví tiền</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <label class="form-label">Tên ví *</label>
                <input class="form-control mb-3" name="ten_vi" required>

                <label class="form-label">Loại ví</label>
                <select class="form-select mb-3" name="loai_vi">
                    <option value="Ca nhan">Cá nhân</option>
                    <option value="Chung" <?=$familyId ? "" : "disabled"?>>
                        Chung <?=$familyId ? "" : "(cần tạo gia đình trước)"?>
                    </option>
                </select>

                <label class="form-label">Số dư ban đầu</label>
                <input class="form-control" type="number" min="0" step="1000"
                    name="so_du" value="0">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-primary">Lưu ví</button>
            </div>
        </form>
    </div>
</div>

<?php
elseif ($page === "categories"):

    if ($familyId) {
        $st = $conn->prepare("SELECT *
            FROM danh_muc_thu_chi
            WHERE ma_gia_dinh=?
            ORDER BY loai_danh_muc,ten_danh_muc");
        $st->bind_param("i", $familyId);
        $st->execute();
        $categoryRows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $categoryRows = [];
    }
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h2 class="page-title">Danh mục thu chi</h2>
        <div class="page-subtitle">
            Phân loại các khoản thu nhập và chi tiêu của gia đình.
        </div>
    </div>

    <button class="btn btn-primary" data-bs-toggle="modal"
        data-bs-target="#categoryModal" <?=$familyId ? "" : "disabled"?>>
        <i class="bi bi-plus-lg me-1"></i>Thêm danh mục
    </button>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tên danh mục</th>
                    <th>Loại</th>
                    <th>Mô tả</th>
                    <th>Phạm vi</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($categoryRows)): ?>
                <?php foreach ($categoryRows as $c): ?>
                    <tr>
                        <td class="tx-title"><?=e($c["ten_danh_muc"])?></td>
                        <td>
                            <span class="pill <?=$c["loai_danh_muc"] === "Thu" ? "pill-income" : "pill-expense"?>">
                                <?=e($c["loai_danh_muc"])?>
                            </span>
                        </td>
                        <td><?=e($c["mo_ta"])?></td>
                        <td>Gia đình</td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editCategory<?=$c["ma_danh_muc"]?>">
                                    Sửa
                                </button>

                                <form method="post"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này? Chỉ xóa được khi danh mục chưa được sử dụng trong giao dịch.');">
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="ma_danh_muc" value="<?=$c["ma_danh_muc"]?>">
                                    <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center text-secondary py-4">
                        Chưa có danh mục hoặc bạn chưa tạo gia đình.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($categoryRows as $c): ?>
    <div class="modal fade" id="editCategory<?=$c["ma_danh_muc"]?>" tabindex="-1">
        <div class="modal-dialog">
            <form class="modal-content" method="post">
                <input type="hidden" name="action" value="update_category">
                <input type="hidden" name="ma_danh_muc" value="<?=$c["ma_danh_muc"]?>">

                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Sửa danh mục</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <label class="form-label">Tên danh mục *</label>
                    <input type="text" class="form-control mb-3"
                        name="ten_danh_muc"
                        value="<?=e($c["ten_danh_muc"])?>"
                        required maxlength="100">

                    <label class="form-label">Loại danh mục</label>
                    <input type="text" class="form-control mb-3"
                        value="<?=e($c["loai_danh_muc"])?>" readonly>

                    <label class="form-label">Mô tả</label>
                    <textarea class="form-control" name="mo_ta" rows="3"><?=e($c["mo_ta"])?></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <input type="hidden" name="action" value="add_category">

            <div class="modal-header">
                <h5 class="modal-title fs-6 fw-bold">Thêm danh mục</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <label class="form-label">Tên danh mục *</label>
                <input class="form-control mb-3" name="ten_danh_muc" required>

                <label class="form-label">Loại danh mục</label>
                <select class="form-select mb-3" name="loai_danh_muc">
                    <option value="Thu">Thu</option>
                    <option value="Chi">Chi</option>
                </select>

                <label class="form-label">Mô tả</label>
                <textarea class="form-control" name="mo_ta" rows="3"></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-primary">Lưu danh mục</button>
            </div>
        </form>
    </div>
</div>

<?php

elseif ($page === "transactions"):

    $walletSt = $conn->prepare("SELECT ma_vi,ten_vi
        FROM vi_tien
        WHERE ma_nguoi_dung=? OR (? IS NOT NULL AND ma_gia_dinh=?)
        ORDER BY ten_vi");
    $walletSt->bind_param("iii", $userId, $familyId, $familyId);
    $walletSt->execute();
    $walletOptions = $walletSt->get_result()->fetch_all(MYSQLI_ASSOC);

    if ($familyId) {
        $categorySt = $conn->prepare("SELECT ma_danh_muc,ten_danh_muc,loai_danh_muc
            FROM danh_muc_thu_chi
            WHERE ma_gia_dinh=?
            ORDER BY ten_danh_muc");
        $categorySt->bind_param("i", $familyId);
        $categorySt->execute();
        $categoryOptions = $categorySt->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $categoryOptions = [];
    }

    $st = $conn->prepare("SELECT gd.*,dm.ten_danh_muc,vt.ten_vi
        FROM giao_dich_thu_chi gd
        JOIN danh_muc_thu_chi dm ON gd.ma_danh_muc=dm.ma_danh_muc
        JOIN vi_tien vt ON gd.ma_vi=vt.ma_vi
        WHERE gd.ma_nguoi_dung=? OR (? IS NOT NULL AND gd.ma_gia_dinh=?)
        ORDER BY gd.ngay_giao_dich DESC,gd.ma_giao_dich DESC");
    $st->bind_param("iii", $userId, $familyId, $familyId);
    $st->execute();
    $transactionRows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h2 class="page-title">Giao dịch thu chi</h2>
        <div class="page-subtitle">Quản lý các khoản thu nhập và chi tiêu.</div>
    </div>

    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#transactionModal">
        <i class="bi bi-plus-lg me-1"></i>Thêm giao dịch
    </button>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Tiêu đề</th>
                    <th>Loại</th>
                    <th>Danh mục</th>
                    <th>Ví tiền</th>
                    <th>Ngày giao dịch</th>
                    <th>Số tiền</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($transactionRows)): ?>
                <?php foreach ($transactionRows as $t): ?>
                    <tr>
                        <td>
                            <div class="tx-title"><?=e($t["tieu_de"])?></div>
                            <div class="tx-sub"><?=e($t["mo_ta"])?></div>
                        </td>

                        <td>
                            <span class="pill <?=$t["loai_giao_dich"] === "Thu" ? "pill-income" : "pill-expense"?>">
                                <?=e($t["loai_giao_dich"])?>
                            </span>
                        </td>

                        <td><?=e($t["ten_danh_muc"])?></td>
                        <td><?=e($t["ten_vi"])?></td>
                        <td><?=date("d/m/Y", strtotime($t["ngay_giao_dich"]))?></td>

                        <td class="<?=$t["loai_giao_dich"] === "Thu" ? "positive" : "negative"?>">
                            <?=$t["loai_giao_dich"] === "Thu" ? "+" : "-"?><?=money($t["so_tien"])?>
                        </td>

                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editTransaction<?=$t["ma_giao_dich"]?>">
                                    Sửa
                                </button>

                                <form method="post"
                                    onsubmit="return confirm('Bạn có chắc muốn xóa giao dịch này?');">
                                    <input type="hidden" name="action" value="delete_transaction">
                                    <input type="hidden" name="ma_giao_dich" value="<?=$t["ma_giao_dich"]?>">
                                    <button class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center text-secondary py-4">
                        Chưa có giao dịch nào.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($transactionRows as $t): ?>
    <div class="modal fade" id="editTransaction<?=$t["ma_giao_dich"]?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form class="modal-content" method="post">
                <input type="hidden" name="action" value="update_transaction">
                <input type="hidden" name="ma_giao_dich" value="<?=$t["ma_giao_dich"]?>">

                <div class="modal-header">
                    <h5 class="modal-title fs-6 fw-bold">Sửa giao dịch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Tiêu đề *</label>
                            <input class="form-control" name="tieu_de"
                                value="<?=e($t["tieu_de"])?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Loại giao dịch</label>
                            <select class="form-select transaction-type"
                                name="loai_giao_dich" required>
                                <option value="Thu" <?=$t["loai_giao_dich"] === "Thu" ? "selected" : ""?>>Thu</option>
                                <option value="Chi" <?=$t["loai_giao_dich"] === "Chi" ? "selected" : ""?>>Chi</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Danh mục *</label>
                            <select class="form-select" name="ma_danh_muc" required>
                                <?php foreach ($categoryOptions as $c): ?>
                                    <?php if ($c["loai_danh_muc"] === $t["loai_giao_dich"]): ?>
                                        <option value="<?=$c["ma_danh_muc"]?>"
                                            <?=$c["ma_danh_muc"] == $t["ma_danh_muc"] ? "selected" : ""?>>
                                            <?=e($c["ten_danh_muc"])?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ví tiền *</label>
                            <select class="form-select" name="ma_vi" required>
                                <?php foreach ($walletOptions as $w): ?>
                                    <option value="<?=$w["ma_vi"]?>"
                                        <?=$w["ma_vi"] == $t["ma_vi"] ? "selected" : ""?>>
                                        <?=e($w["ten_vi"])?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Số tiền *</label>
                            <input class="form-control" type="number" name="so_tien"
                                min="1" step="1" value="<?=$t["so_tien"]?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Ngày giao dịch *</label>
                            <input class="form-control" type="date" name="ngay_giao_dich"
                                value="<?=date("Y-m-d", strtotime($t["ngay_giao_dich"]))?>" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Mô tả</label>
                            <textarea class="form-control" name="mo_ta" rows="3"><?=e($t["mo_ta"])?></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                    <button class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<div class="modal fade" id="transactionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="post">
            <input type="hidden" name="action" value="add_transaction">

            <div class="modal-header">
                <h5 class="modal-title fs-6 fw-bold">Thêm giao dịch mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <?php if (!$familyId): ?>
                    <div class="alert alert-warning">
                        Bạn cần tạo gia đình trước khi thêm giao dịch vì danh mục thu chi đang được quản lý theo gia đình.
                    </div>
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Tiêu đề *</label>
                        <input class="form-control" name="tieu_de" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Loại giao dịch *</label>
                        <select class="form-select" name="loai_giao_dich" id="newTransactionType" required>
                            <option value="Thu">Thu</option>
                            <option value="Chi">Chi</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Danh mục *</label>
                        <select class="form-select" name="ma_danh_muc" id="newTransactionCategory" required>
                            <option value="">-- Chọn danh mục --</option>
                            <?php foreach ($categoryOptions as $c): ?>
                                <option value="<?=$c["ma_danh_muc"]?>"
                                    data-type="<?=e($c["loai_danh_muc"])?>">
                                    <?=e($c["ten_danh_muc"])?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ví tiền *</label>
                        <select class="form-select" name="ma_vi" required>
                            <option value="">-- Chọn ví --</option>
                            <?php foreach ($walletOptions as $w): ?>
                                <option value="<?=$w["ma_vi"]?>"><?=e($w["ten_vi"])?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Số tiền *</label>
                        <input class="form-control" type="number" name="so_tien"
                            min="1" step="1" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ngày giao dịch *</label>
                        <input class="form-control" type="date" name="ngay_giao_dich"
                            value="<?=date("Y-m-d")?>" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Mô tả</label>
                        <textarea class="form-control" name="mo_ta" rows="3"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-primary" <?=$familyId ? "" : "disabled"?>>Lưu giao dịch</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    const typeSelect = document.getElementById('newTransactionType');
    const categorySelect = document.getElementById('newTransactionCategory');

    if (typeSelect && categorySelect) {
        function filterCategories() {
            const selectedType = typeSelect.value;
            let firstAvailable = '';

            Array.from(categorySelect.options).forEach(option => {
                if (!option.value) return;

                const matched = option.dataset.type === selectedType;
                option.hidden = !matched;
                option.disabled = !matched;

                if (matched && !firstAvailable) {
                    firstAvailable = option.value;
                }
            });

            const current = categorySelect.selectedOptions[0];

            if (!current || current.disabled) {
                categorySelect.value = firstAvailable;
            }
        }

        typeSelect.addEventListener('change', filterCategories);
        filterCategories();
    }
})();
</script>

<?php
elseif ($page === "alerts"):

    $st = $conn->prepare("SELECT cb.*,l.ten_loai_canh_bao
        FROM canh_bao cb
        JOIN loai_canh_bao l ON cb.ma_loai_canh_bao=l.ma_loai_canh_bao
        WHERE cb.ma_nguoi_dung=?
        ORDER BY cb.ngay_tao DESC");
    $st->bind_param("i", $userId);
    $st->execute();
    $alertRows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-3">
    <h2 class="page-title">Cảnh báo</h2>
    <div class="page-subtitle">Theo dõi các cảnh báo liên quan đến tình hình thu chi.</div>
</div>

<div class="panel">
    <?php if (count($alertRows)): ?>
        <?php foreach ($alertRows as $a): ?>
            <div class="alert-item border-bottom py-3">
                <span class="alert-symbol">
                    <i class="bi bi-exclamation-triangle"></i>
                </span>

                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between flex-wrap gap-2">
                        <strong><?=e($a["tieu_de"])?></strong>
                        <small class="text-secondary">
                            <?=date("d/m/Y H:i", strtotime($a["ngay_tao"]))?>
                        </small>
                    </div>

                    <div class="small text-secondary mt-1">
                        <?=e($a["ten_loai_canh_bao"])?>
                    </div>

                    <p class="mb-0 mt-2"><?=e($a["noi_dung"])?></p>
                </div>

                <?php if (empty($a["da_doc"])): ?>
                    <form method="post">
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="ma_canh_bao" value="<?=$a["ma_canh_bao"]?>">
                        <button class="btn btn-sm btn-outline-primary">Đánh dấu đã đọc</button>
                    </form>
                <?php else: ?>
                    <span class="pill pill-gray">Đã đọc</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-check-circle"></i>
            <strong>Chưa có cảnh báo</strong>
            <p class="small">Hệ thống chưa ghi nhận cảnh báo nào.</p>
        </div>
    <?php endif; ?>
</div>

<?php
elseif ($page === "reports"):

    $st = $conn->prepare("SELECT
        COALESCE(SUM(CASE WHEN loai_giao_dich='Thu' THEN so_tien ELSE 0 END),0) thu,
        COALESCE(SUM(CASE WHEN loai_giao_dich='Chi' THEN so_tien ELSE 0 END),0) chi
        FROM giao_dich_thu_chi
        WHERE ma_nguoi_dung=? OR (? IS NOT NULL AND ma_gia_dinh=?)");
    $st->bind_param("iii", $userId, $familyId, $familyId);
    $st->execute();
    $reportTotal = $st->get_result()->fetch_assoc();

    $st = $conn->prepare("SELECT
        dm.ten_danh_muc,
        gd.loai_giao_dich,
        SUM(gd.so_tien) tong
        FROM giao_dich_thu_chi gd
        JOIN danh_muc_thu_chi dm ON gd.ma_danh_muc=dm.ma_danh_muc
        WHERE gd.ma_nguoi_dung=? OR (? IS NOT NULL AND gd.ma_gia_dinh=?)
        GROUP BY dm.ma_danh_muc,dm.ten_danh_muc,gd.loai_giao_dich
        ORDER BY gd.loai_giao_dich, tong DESC");
    $st->bind_param("iii", $userId, $familyId, $familyId);
    $st->execute();
    $reportRows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<div class="mb-3">
    <h2 class="page-title">Thống kê báo cáo</h2>
    <div class="page-subtitle">Tổng hợp tình hình thu nhập và chi tiêu.</div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-top">Tổng thu</div>
            <div class="stat-value positive"><?=money($reportTotal["thu"])?></div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-top">Tổng chi</div>
            <div class="stat-value negative"><?=money($reportTotal["chi"])?></div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="stat-card">
            <div class="stat-top">Chênh lệch</div>
            <div class="stat-value">
                <?=money((float)$reportTotal["thu"] - (float)$reportTotal["chi"])?>
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <div>
            <h3>Thống kê theo danh mục</h3>
            <p>Tổng số tiền theo từng danh mục thu chi.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Danh mục</th>
                    <th>Loại giao dịch</th>
                    <th>Tổng số tiền</th>
                </tr>
            </thead>

            <tbody>
            <?php if (count($reportRows)): ?>
                <?php foreach ($reportRows as $r): ?>
                    <tr>
                        <td><?=e($r["ten_danh_muc"])?></td>
                        <td>
                            <span class="pill <?=$r["loai_giao_dich"] === "Thu" ? "pill-income" : "pill-expense"?>">
                                <?=e($r["loai_giao_dich"])?>
                            </span>
                        </td>
                        <td class="<?=$r["loai_giao_dich"] === "Thu" ? "positive" : "negative"?>">
                            <?=money($r["tong"])?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="text-center text-secondary py-4">
                        Chưa có dữ liệu thống kê.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
else:
?>
<div class="panel empty-state">
    <i class="bi bi-exclamation-circle"></i>
    <strong>Không tìm thấy trang</strong>
    <p class="small">Trang bạn đang truy cập không tồn tại.</p>
    <a href="index.php" class="btn btn-primary">Quay về tổng quan</a>
</div>
<?php
endif;

require "includes/footer.php";
?>
