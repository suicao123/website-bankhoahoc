<?php
// my_courses.php
// session_start();
require_once 'auth.php'; // Bắt buộc đăng nhập
require_once './config/db.php';

$user_id = $_SESSION['user_id'];

// 1. TRUY VẤN CÁC KHÓA HỌC ĐÃ MUA (Status = 'completed')
// Sử dụng INNER JOIN để kết nối bảng orders và courses
$sql = "SELECT c.*, o.created_at as buy_date
        FROM courses c
        JOIN orders o ON c.id = o.course_id
        WHERE o.user_id = :user_id 
        AND o.status = 'completed'
        ORDER BY o.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$my_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khóa học của tôi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .course-card {
            transition: transform 0.2s;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .card-img-top {
            height: 180px;
            object-fit: cover;
        }
    </style>
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php"> Hệ thống E-Learning</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            Xin chào, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a href="profile.php" class="dropdown-item">
                                    Sửa hồ sơ
                                </a>
                            </li>
                            <li><a class="dropdown-item" href="my_courses.php">Khóa học của tôi</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="logout.php">Đăng xuất</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4 text-primary border-bottom pb-2">
            Khóa học của tôi
        </h2>

        <?php if (count($my_courses) > 0): ?>
            <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
                <?php foreach ($my_courses as $course): ?>
                    <div class="col">
                        <div class="card h-100 border-0 shadow-sm course-card">
                            <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" class="card-img-top" alt="Course Thumbnail">

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-truncate" title="<?php echo htmlspecialchars($course['title']); ?>">
                                    <?php echo htmlspecialchars($course['title']); ?>
                                </h5>
                                <p class="card-text small text-muted mb-4">
                                    Đã mua ngày: <?php echo date('d/m/Y', strtotime($course['buy_date'])); ?>
                                </p>

                                <div class="mt-auto">
                                    <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-primary w-100">
                                        <i class="fas fa-play-circle me-2"></i>Vào học ngay
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <img src="https://cdn-icons-png.flaticon.com/512/4076/4076432.png" alt="Empty" style="width: 150px; opacity: 0.5;">
                <h4 class="mt-3 text-muted">Bạn chưa đăng ký khóa học nào.</h4>
                <a href="index.php" class="btn btn-outline-primary mt-3">Xem danh sách khóa học</a>
            </div>
        <?php endif; ?>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>