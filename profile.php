<?php
// profile.php
session_start();
require_once './config/db.php';

// 1. Kiểm tra đăng nhập (Chưa đăng nhập thì đá về login)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// 2. Xử lý khi người dùng bấm nút "Lưu thay đổi"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_name = trim($_POST['full_name']);

    if (empty($new_name)) {
        $error = "Vui lòng không để trống tên hiển thị.";
    } else {
        // Cập nhật vào Database
        $stmt = $conn->prepare("UPDATE users SET full_name = :name WHERE id = :id");
        $result = $stmt->execute([
            ':name' => $new_name,
            ':id' => $user_id
        ]);

        if ($result) {
            // QUAN TRỌNG: Cập nhật lại Session để tên mới hiện ngay trên menu
            $_SESSION['full_name'] = $new_name;
            $message = "Cập nhật tên thành công!";
        } else {
            $error = "Có lỗi xảy ra, vui lòng thử lại.";
        }
    }
}

// 3. Lấy thông tin user mới nhất từ DB để hiển thị
$stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Không tìm thấy tài khoản.");
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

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
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Thông tin cá nhân</h4>
                    </div>
                    <div class="card-body">

                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label text-muted">Email / Tên đăng nhập</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly disabled style="background-color: #e9ecef;">
                                <small class="text-muted">Bạn không thể thay đổi email đăng nhập.</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Tên hiển thị</label>
                                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label text-muted">Liên kết tài khoản</label>
                                <div>
                                    <?php if ($user['oauth_provider'] == 'google'): ?>
                                        <span class="badge bg-danger">Google</span>
                                    <?php elseif ($user['oauth_provider'] == 'facebook'): ?>
                                        <span class="badge bg-primary">Facebook</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Tài khoản thường</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">
                                    Lưu thay đổi
                                </button>
                                <a href="index.php" class="btn btn-outline-secondary">Hủy bỏ</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>