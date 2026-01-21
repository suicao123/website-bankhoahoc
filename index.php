<?php
// Bật Auth.php để đảm bảo user đã đăng nhập. Nếu chưa, sẽ bị đá về login.php
require_once 'auth.php';
require_once './config/db.php';

// Lấy danh sách khóa học từ database
$stmt = $conn->prepare("SELECT * FROM courses ORDER BY id ASC");
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thông tin user đã đăng nhập
$user_name = $_SESSION['full_name'] ?? $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang chủ - Danh sách khóa học</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-5">
        <div class="container">
            <a class="navbar-brand" href="index.php"> Hệ thống E-Learning</a>

            <div class="d-flex">
                <div class="dropdown">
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
                                <li>
                                    <a class="dropdown-item" href="my_courses.php">
                                        Khóa học của tôi
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item text-danger" href="logout.php">
                                        Đăng xuất
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container">
        <h2 class="text-center mb-5">Các Khóa Học Hiện Có</h2>

        <div class="row">
            <?php if (empty($courses)): ?>
                <div class="alert alert-info text-center">Chưa có khóa học nào được tạo. Vui lòng thêm dữ liệu.</div>
            <?php endif; ?>

            <?php foreach ($courses as $course): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <img src="<?php echo htmlspecialchars($course['thumbnail']); ?>" class="card-img-top" alt="Course Image">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($course['title']); ?></h5>
                            <p class="card-text text-muted"><?php echo nl2br(htmlspecialchars($course['description'])); ?></p>
                            <h6 class="text-primary fw-bold"><?php echo number_format($course['price'], 0, ',', '.'); ?> VNĐ</h6>
                        </div>
                        <div class="card-footer bg-white border-top-0 d-grid">
                            <a href="course_detail.php?id=<?php echo $course['id']; ?>" class="btn btn-outline-primary">
                                Chi tiết & Mua khóa học
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>