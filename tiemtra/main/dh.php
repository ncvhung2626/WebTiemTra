<?php
session_start();
include("ketnoidb.php");
$tt = new KETNOI();

// ================= XỬ LÝ NÚT CẬP NHẬT TRẠNG THÁI =================
if (isset($_POST['capnhat'])) {
    $idDonHang = $_POST['id_don_hang'];

    // Lấy trạng thái hiện tại
    $sql_check = "SELECT TrangThai FROM don_hang WHERE idDonHang = ?";
    $stmt_check = $tt->db->prepare($sql_check);
    $stmt_check->bind_param("i", $idDonHang);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row = $result_check->fetch_assoc();

    if ($row) {
        $trangThai = intval($row['TrangThai']);
        // Logic chuyển trạng thái
        if ($trangThai === 0) {
            $newStatus = 2; // Chờ xác nhận → Đang làm
        } elseif ($trangThai === 2) {
            $newStatus = 1; // Đang làm → Hoàn thành
        } else {
            $newStatus = 1; // Hoàn thành → giữ nguyên
        }

        // Cập nhật database
        $sql_update = "UPDATE don_hang SET TrangThai = ? WHERE idDonHang = ?";
        $stmt_update = $tt->db->prepare($sql_update);
        $stmt_update->bind_param("ii", $newStatus, $idDonHang);
        $stmt_update->execute();
    }

    header("Location: donhang.php");
    exit();
}

// ================= LẤY DANH SÁCH ĐƠN HÀNG =================
$donHangHienThi = [];

$sql_donhang = "SELECT dh.idDonHang, dh.TongTien, dh.TrangThai, b.TenBan, dh.idBan
                FROM don_hang dh
                LEFT JOIN ban_an b ON dh.idBan = b.idBan
                WHERE dh.TrangThai != 1
                ORDER BY dh.idDonHang ASC";

$result_donhang = $tt->db->query($sql_donhang);

if ($result_donhang && $result_donhang->num_rows > 0) {
    while ($row_dh = $result_donhang->fetch_assoc()) {
        $idDonHang = $row_dh['idDonHang'];

        // Lấy chi tiết món
        $sql_chitiet = "SELECT ctd.SoLuong, ctd.GhiChu, m.TenMon, m.Size 
                        FROM chi_tiet_don ctd
                        JOIN mon_an m ON ctd.idMon = m.idMon
                        WHERE ctd.idDonHang = ?";

        $stmt_chitiet = $tt->db->prepare($sql_chitiet);
        $stmt_chitiet->bind_param("i", $idDonHang);
        $stmt_chitiet->execute();
        $result_chitiet = $stmt_chitiet->get_result();

        $dsMon = [];
        while ($row_ct = $result_chitiet->fetch_assoc()) {
            $dsMon[] = $row_ct;
        }

        $donHangHienThi[] = [
            'idDonHang' => $idDonHang,
            'TenBan'    => $row_dh['TenBan'] ?: "Mang về",
            'TrangThai' => intval($row_dh['TrangThai']),
            'Mon'       => $dsMon
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Đơn hàng</title>
<style>
body { font-family: Arial; background:#f5f5f5; padding:20px; }
h1 { text-align:center; color:#4a2e05; }
.donhang { background:#fff; padding:15px; margin-bottom:20px; border-radius:8px; }
.ban { font-size:20px; font-weight:bold; margin-bottom:10px; }
table { width:100%; border-collapse:collapse; margin-bottom:10px; }
table, th, td { border:1px solid #ccc; }
th, td { padding:8px; text-align:left; }
.btn { padding:8px 15px; border:none; border-radius:5px; cursor:pointer; color:#fff; font-weight:600; }
.cho { background:#2ecc71; }
.lam { background:#f1c40f; }
.xong { background:#e74c3c; }
.btn:hover { opacity:0.85; }
.empty { text-align:center; color:#777; padding:15px; }
</style>
</head>
<body>

<h1>Danh sách đơn hàng</h1>

<?php if (!empty($donHangHienThi)): ?>
    <?php foreach ($donHangHienThi as $don): ?>
        <div class="donhang">
            <div class="ban">🍽 Bàn: <?= htmlspecialchars($don['TenBan']) ?> 
                - 
                <?php
                    if ($don['TrangThai'] === 0) echo "<span style='color:#2ecc71;'>Chờ xác nhận</span>";
                    elseif ($don['TrangThai'] === 2) echo "<span style='color:#f1c40f;'>Đang làm</span>";
                ?>
            </div>

            <table>
                <tr>
                    <th>Món</th>
                    <th>Size</th>
                    <th>Số lượng</th>
                    <th>Ghi chú</th>
                </tr>
                <?php foreach ($don['Mon'] as $mon): ?>
                    <tr>
                        <td><?= htmlspecialchars($mon['TenMon']) ?></td>
                        <td><?= htmlspecialchars($mon['Size']) ?></td>
                        <td><?= $mon['SoLuong'] ?></td>
                        <td><?= htmlspecialchars($mon['GhiChu']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <form method="POST" action="donhang.php">
                <input type="hidden" name="id_don_hang" value="<?= $don['idDonHang'] ?>">
                <?php
                    if ($don['TrangThai'] === 0) {
                        $btnClass = 'cho';
                        $btnText = 'Nhận đơn';
                    } elseif ($don['TrangThai'] === 2) {
                        $btnClass = 'lam';
                        $btnText = 'Hoàn thành';
                    }
                ?>
                <button type="submit" name="capnhat" class="btn <?= $btnClass ?>"><?= $btnText ?></button>
            </form>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p class="empty">Hiện chưa có đơn hàng nào.</p>
<?php endif; ?>

</body>
</html>
