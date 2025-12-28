<?php
session_start();
include("ketnoidb.php"); 
$tt = new KETNOI();

// ================= XỬ LÝ NÚT HOÀN THÀNH (UPDATE DATABASE) =================
if (isset($_POST['hoanthanh'])) {
    $idDonHang = $_POST['id_don_hang']; 
    $sql_update = "UPDATE don_hang SET TrangThai = 1 WHERE idDonHang = ?";
    $stmt = $tt->db->prepare($sql_update);
    $stmt->bind_param("i", $idDonHang);
    $stmt->execute();
    
    // Tải lại trang để thấy đơn hàng biến mất
    header("Location: donhang.php");
    exit();
}

$donHangHienThi = []; 

$sql_donhang = "SELECT dh.idDonHang, dh.TongTien, b.TenBan, dh.idBan
                FROM don_hang dh
                LEFT JOIN ban_an b ON dh.idBan = b.idBan
                WHERE dh.TrangThai = 0
                ORDER BY dh.idDonHang ASC"; 

$result_donhang = $tt->db->query($sql_donhang);

if ($result_donhang && $result_donhang->num_rows > 0) {
    while ($row_dh = $result_donhang->fetch_assoc()) {
        $idDonHang = $row_dh['idDonHang'];
        $idBan = $row_dh['idBan'];
        $tenBan = $row_dh['TenBan'] ? $row_dh['TenBan'] : 'Mang về'; // Nếu không có bàn
        
        // 2. Lấy chi tiết món ăn cho từng đơn hàng
        $danhSachMon = [];
        $sql_chitiet = "SELECT ctd.SoLuong, ctd.GhiChu, m.TenMon, m.Size 
                        FROM chi_tiet_don ctd
                        JOIN mon_an m ON ctd.idMon = m.idMon
                        WHERE ctd.idDonHang = ?";
        
        $stmt_chitiet = $tt->db->prepare($sql_chitiet);
        $stmt_chitiet->bind_param("i", $idDonHang);
        $stmt_chitiet->execute();
        $result_chitiet = $stmt_chitiet->get_result();
        
        while ($row_mon = $result_chitiet->fetch_assoc()) {
            $danhSachMon[] = $row_mon; // Thêm món vào danh sách
        }

        $donHangHienThi[$idDonHang] = [
            'idDonHang' => $idDonHang, 
            'TenBan'    => $tenBan,
            'TrangThai' => 'Chờ xác nhận',
            'Mon'       => $danhSachMon
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>ĐƠN HÀNG</title>
<style>
    @import url('https://fonts.googleapis.com/css2?family=Quicksand:wght@400;500;700&display=swap');
    body { font-family: 'Quicksand', sans-serif; background-color: #f7f3ef; margin: 0; padding: 24px; }
    .container { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 24px; }
    .order-card { background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06); overflow: hidden; transition: all 0.3s ease; display: flex; flex-direction: column; }
    .order-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1); }
    .order-card h2 { margin: 0; padding: 16px 24px; background-color: #e6f3e6; color: #1a531a; border-bottom: 1px solid #d4e8d4; display: flex; justify-content: space-between; align-items: center; font-size: 1.4em; }
    .status-badge { background-color: #f39c12; color: #fff; padding: 4px 12px; border-radius: 12px; font-size: 0.7em; font-weight: 700; text-transform: uppercase; }
    table { width: 100%; border-collapse: collapse; margin-bottom: auto; }
    th, td { padding: 14px 24px; text-align: left; border-bottom: 1px solid #f0f0f0; }
    th { background-color: #fdfdfd; font-weight: 700; color: #555; font-size: 0.9em; text-transform: uppercase; }
    tr:last-child td { border-bottom: none; }
    table td:nth-child(4) { font-style: italic; color: #777; }
    form { background-color: #fafafa; padding: 16px 24px; border-top: 1px solid #f0f0f0; text-align: right; }
    .hoanthanh { background-color: #28a745; color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-weight: 700; font-family: 'Quicksand', sans-serif; font-size: 1em; transition: background-color 0.2s ease; }
    .hoanthanh:hover { background-color: #218838; }
    .empty { text-align: center; color: #888; font-size: 1.3em; padding: 50px; grid-column: 1 / -1; background-color: #fff; border-radius: 12px; }
</style>
</head>
<body>

    <div class="container">
        <?php if (!empty($donHangHienThi)): ?>
            <?php foreach ($donHangHienThi as $idDon => $data): ?>
                <div class="order-card">
                    <h2>
                        Bàn <?php echo htmlspecialchars($data['TenBan']); ?> 
                        <span class="status-badge"><?php echo $data['TrangThai']; ?></span>
                    </h2>

                    <table>
                        <tr>
                            <th>Tên món</th>
                            <th>Size</th>
                            <th>Số lượng</th>
                            <th>Ghi chú</th>
                        </tr>
                        <?php foreach ($data['Mon'] as $mon): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mon['TenMon']); ?></td>
                                <td><?php echo htmlspecialchars($mon['Size']); ?></td>
                                <td><?php echo htmlspecialchars($mon['SoLuong']); ?></td>
                                <td><?php echo htmlspecialchars($mon['GhiChu']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>

                    <form method="POST">
                        <input type="hidden" name="id_don_hang" value="<?php echo $data['idDonHang']; ?>">
                        <button type="submit" class="hoanthanh" name="hoanthanh">Hoàn thành</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty">Hiện chưa có đơn hàng nào đang chờ.</p>
        <?php endif; ?>
    </div>

</body>
</html>