<?php
function e($value): string {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
function money($value): string {
    return number_format((float)$value, 0, ",", ".") . " đ";
}
function current_family_id(mysqli $conn, int $userId): ?int {
    $sql = "SELECT ma_gia_dinh FROM thanh_vien_gia_dinh
            WHERE ma_nguoi_dung=? AND trang_thai='Hoat dong'
            ORDER BY ma_thanh_vien DESC LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param("i", $userId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    return $r ? (int)$r["ma_gia_dinh"] : null;
}
function active_family_role(mysqli $conn, int $userId, int $familyId): ?string {
    $st = $conn->prepare("SELECT vai_tro FROM thanh_vien_gia_dinh WHERE ma_nguoi_dung=? AND ma_gia_dinh=? AND trang_thai='Hoat dong' LIMIT 1");
    $st->bind_param("ii", $userId, $familyId);
    $st->execute();
    $r = $st->get_result()->fetch_assoc();
    return $r["vai_tro"] ?? null;
}
