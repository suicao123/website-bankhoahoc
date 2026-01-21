<?php
session_start();
require_once '../config/db.php';
// Khôi phục lại cấu trúc chuẩn: Key nằm trong config file
// Dù bạn hardcode key trong request, return vẫn cần db.php và config.php nếu có

// 1. Lấy dữ liệu MoMo trả về 
$orderId = $_GET['orderId'] ?? null;
$resultCode = $_GET['resultCode'] ?? 99;
$transId = $_GET['transId'] ?? null;
$message = $_GET['message'] ?? 'Lỗi không xác định.';

// Lấy ID khóa học và User ID từ orderId tạm thời 
$parts = explode('_', $orderId);
$course_id = $parts[2] ?? null;
$user_id = $parts[1] ?? null;

$status_message = '';
$status_type = '';

if ($resultCode == 0) {
    // THANH TOÁN THÀNH CÔNG
    try {
        $conn->beginTransaction();
        $stmt_update = $conn->prepare("
            UPDATE orders 
            SET status = 'completed', 
                transaction_code = :transId 
            WHERE transaction_code = :orderId AND status = 'pending' AND user_id = :user_id
        ");

        $stmt_update->bindParam(':transId', $transId);
        $stmt_update->bindParam(':orderId', $orderId);
        $stmt_update->bindParam(':user_id', $user_id);
        $stmt_update->execute();

        if ($stmt_update->rowCount() > 0) {
            $conn->commit();
            $status_message = "Thanh toán thành công! Khóa học đã được mở khóa.";
            $status_type = 'success';
        } else {
            $conn->rollBack();
            $status_message = "Giao dịch đã được xử lý trước đó.";
            $status_type = 'info';
        }
    } catch (PDOException $e) {
        $conn->rollBack();
        $status_message = "Lỗi hệ thống khi mở khóa khóa học! Vui lòng liên hệ hỗ trợ.";
        $status_type = 'danger';
    }
} else {
    // THANH TOÁN THẤT BẠI HOẶC BỊ HỦY
    $status_message = "Thanh toán thất bại hoặc bị hủy bởi người dùng. Mã lỗi: " . $resultCode . ". Vui lòng thử lại.";
    $status_type = 'warning'; // Dùng warning cho lỗi do user hủy
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kết Quả Thanh Toán</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>
    <div class="container my-5">
        <h1>Kết Quả Giao Dịch MoMo</h1>
        <hr>

        <div class="alert alert-<?php echo $status_type; ?> p-4">
            <h3><?php echo $status_message; ?></h3>
            <p class="mt-3">Mã giao dịch MoMo: <b><?php echo htmlspecialchars($transId ?? 'N/A'); ?></b></p>

            <?php if ($status_type == 'success' && $course_id): ?>
                <a href="../course_detail.php?id=<?php echo $course_id; ?>" class="btn btn-success mt-3 me-2">
                    <i class="fas fa-book-open me-2"></i> Xem Khóa Học Ngay
                </a>
            <?php elseif ($course_id): ?>
                <a href="../course_detail.php?id=<?php echo $course_id; ?>" class="btn btn-warning mt-3 me-2">
                    <i class="fas fa-redo me-2"></i> Quay lại thử thanh toán
                </a>
            <?php endif; ?>

            <a href="../index.php" class="btn btn-secondary mt-3">Quay về Trang Chủ</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>