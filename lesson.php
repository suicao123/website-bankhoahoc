<?php
require_once 'auth.php';
require_once './config/db.php';

$user_id = $_SESSION['user_id'];
$lesson_id = $_GET['id'] ?? null;

if (!$lesson_id) {
    header("Location: index.php");
    exit();
}

// 1. Lấy thông tin bài học
$stmt_lesson = $conn->prepare("SELECT * FROM lessons WHERE id = :id");
$stmt_lesson->bindParam(':id', $lesson_id);
$stmt_lesson->execute();
$lesson = $stmt_lesson->fetch(PDO::FETCH_ASSOC);

if (!$lesson) {
    exit("Bài học không tồn tại!");
}

$course_id = $lesson['course_id'];

// 2. KIỂM TRA QUYỀN TRUY CẬP (Phải mua khóa học mẹ)
// Đây là lớp bảo vệ thứ 2, ngăn chặn truy cập trực tiếp bằng URL
$stmt_check = $conn->prepare("
    SELECT COUNT(*) 
    FROM orders 
    WHERE user_id = :user_id AND course_id = :course_id AND status = 'completed'
");
$stmt_check->bindParam(':user_id', $user_id);
$stmt_check->bindParam(':course_id', $course_id);
$stmt_check->execute();
$has_access = $stmt_check->fetchColumn() > 0;

if (!$has_access) {
    // Nếu chưa mua -> Đá về trang chi tiết khóa học (Bắt buộc mua)
    header("Location: course_detail.php?id=" . $course_id);
    exit("Bạn chưa mua khóa học này.");
}

// Lấy tên khóa học mẹ (chỉ để hiển thị Navbar)
$stmt_course = $conn->prepare("SELECT title FROM courses WHERE id = :id");
$stmt_course->bindParam(':id', $course_id);
$stmt_course->execute();
$course = $stmt_course->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bài <?php echo $lesson['sort_order']; ?>: <?php echo htmlspecialchars($lesson['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
        <div class="container">
            <a class="navbar-brand small" href="course_detail.php?id=<?php echo $course_id; ?>">
                <i class="fas fa-arrow-left me-2"></i> <?php echo htmlspecialchars($course['title']); ?>
            </a>
            <span class="navbar-text small">
                Học viên: <?php echo htmlspecialchars($_SESSION['full_name']); ?>
            </span>
        </div>
    </nav>

    <div class="container my-5">
        <h1 class="mb-3 text-primary"><?php echo htmlspecialchars($lesson['title']); ?></h1>
        <hr>

        <?php if (!empty($lesson['video_url'])): ?>
            <div class="ratio ratio-16x9 mb-5 shadow-sm" style="border-radius: 10px; overflow: hidden; border: 1px solid #e9ecef;">
                <iframe
                    src="<?php echo htmlspecialchars($lesson['video_url']); ?>"
                    title="Video bài học"
                    allowfullscreen>
                </iframe>
            </div>
        <?php endif; ?>

        <div class="lesson-content lead">
            <?php
            // Vì nội dung là text thuần, dùng nl2br để xuống dòng hiển thị đúng
            echo nl2br(htmlspecialchars($lesson['content']));
            ?>
        </div>

        <div class="mt-5 pt-3 border-top">
            <a href="course_detail.php?id=<?php echo $course_id; ?>" class="btn btn-secondary">Hoàn thành bài học</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>