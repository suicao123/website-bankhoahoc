<?php
require_once 'auth.php';
require_once './config/db.php';

$user_id = $_SESSION['user_id'];
$course_id = $_GET['id'] ?? null;

if (!$course_id) {
    header("Location: index.php");
    exit("Lỗi: Không tìm thấy ID khóa học.");
}

// 1. Lấy thông tin khóa học
$stmt_course = $conn->prepare("SELECT * FROM courses WHERE id = :id");
$stmt_course->bindParam(':id', $course_id);
$stmt_course->execute();
$course = $stmt_course->fetch(PDO::FETCH_ASSOC);

if (!$course) {
    exit("Khóa học không tồn tại!");
}

// 2. KIỂM TRA TRẠNG THÁI MUA HÀNG (CORE LOGIC)
$stmt_check = $conn->prepare("
    SELECT COUNT(*) 
    FROM orders 
    WHERE user_id = :user_id AND course_id = :course_id AND status = 'completed'
");
$stmt_check->bindParam(':user_id', $user_id);
$stmt_check->bindParam(':course_id', $course_id);
$stmt_check->execute();
$has_access = $stmt_check->fetchColumn() > 0; // True nếu đã mua

// 3. Nếu đã mua, lấy danh sách bài học
$lessons = [];
if ($has_access) {
    $stmt_lessons = $conn->prepare("
        SELECT * FROM lessons 
        WHERE course_id = :course_id 
        ORDER BY sort_order ASC
    ");
    $stmt_lessons->bindParam(':course_id', $course_id);
    $stmt_lessons->execute();
    $lessons = $stmt_lessons->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chi tiết: <?php echo htmlspecialchars($course['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .lesson-list {
            border: 1px solid #eee;
            border-radius: 8px;
            padding: 15px;
        }

        .locked-message {
            background-color: #fcebeb;
            border-left: 5px solid #dc3545;
            color: #dc3545;
        }
    </style>
</head>

<body>
    <div class="container my-5">
        <a href="index.php" class="btn btn-sm btn-outline-secondary mb-4"><i class="fas fa-arrow-left me-2"></i> Quay lại danh sách</a>

        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-3"><?php echo htmlspecialchars($course['title']); ?></h1>
                <p class="lead text-muted"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" class="img-fluid rounded mb-4 shadow-sm" alt="Thumbnail">

                <?php if ($has_access): ?>
                    <div class="alert alert-success mt-4">
                        <i class="fas fa-check-circle me-2"></i> Bạn đã sở hữu khóa học này. Hãy bắt đầu học!
                    </div>

                    <h3>Danh sách Bài học</h3>
                    <div class="lesson-list">
                        <?php if (empty($lessons)): ?>
                            <p class="text-center">Khóa học chưa có bài giảng nào.</p>
                        <?php else: ?>
                            <ul class="list-group">
                                <?php foreach ($lessons as $lesson): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <a href="lesson.php?id=<?php echo $lesson['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($lesson['title']); ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>

                <?php else: ?>
                    <div class="alert locked-message p-4 mt-4 mb-4">
                        <i class="fas fa-lock me-2"></i> Khóa học này đang bị khóa. Bạn cần thanh toán để truy cập toàn bộ nội dung.
                    </div>

                    <div class="course-info bg-white border p-4 rounded shadow-sm">
                        <h2 class="mb-3">Giá: <span class="text-danger fw-bold"><?php echo number_format($course['price'], 0, ',', '.'); ?> VNĐ</span></h2>

                        <form action="./payments/momo_request.php" method="POST">
                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-lg w-100 mt-3">
                                <i class="fas fa-wallet me-2"></i> Thanh toán ngay với MoMo
                            </button>
                        </form>
                    </div>

                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>