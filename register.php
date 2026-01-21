<?php
session_start();
require_once './config/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (empty($full_name) || empty($username) || empty($password)) {
        $error = "Vui lòng điền đầy đủ thông tin!";
    } elseif ($password != $confirm_password) {
        $error = "Mật khẩu nhập lại không khớp!";
    } elseif (strlen($password) < 6) {
        $error = "Mật khẩu phải có ít nhất 6 ký tự.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $error = "Tên đăng nhập này đã có người dùng!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (full_name, username, password, oauth_provider) VALUES (:name, :user, :pass, 'local')";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':name', $full_name);
            $stmt->bindParam(':user', $username);
            $stmt->bindParam(':pass', $hashed_password);

            if ($stmt->execute()) {
                $success = "Đăng ký thành công! Bạn có thể đăng nhập ngay.";
            } else {
                $error = "Có lỗi xảy ra, vui lòng thử lại CSDL.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* CSS ĐỒNG BỘ TỪ LOGIN.PHP */
        body {
            background-color: #f8f9fa;
        }

        .register-card {
            max-width: 450px;
            /* Hơi rộng hơn login vì nhiều trường hơn */
            width: 100%;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .btn-google {
            background: #db4437;
            color: white;
        }

        .btn-facebook {
            background: #4267B2;
            color: white;
        }

        .btn-google:hover {
            background: #c33b2c;
            /* Đỏ đậm hơn một chút khi hover */
            color: white;
            opacity: 0.7;
            /* Loại bỏ opacity để màu nền hiển thị rõ */
        }

        .btn-facebook:hover {
            background: #364e83;
            /* Xanh đậm hơn một chút khi hover */
            color: white;
            opacity: 0.7;
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100">

    <div class="register-card">
        <h4 class="text-center mb-4">Đăng Ký Tài Khoản</h4>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?> <a href="login.php">Đăng nhập ngay</a>
            </div>
        <?php else: ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="full_name" class="form-control" required placeholder="Nguyễn Văn A">
                </div>

                <div class="mb-3">
                    <label class="form-label">Tên đăng nhập</label>
                    <input type="text" name="username" class="form-control" required placeholder="tuan123">
                </div>

                <div class="mb-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" required placeholder="Nhập mật khẩu (ít nhất 6 ký tự)">
                </div>

                <div class="mb-4">
                    <label class="form-label">Nhập lại mật khẩu</label>
                    <input type="password" name="confirm_password" class="form-control" required placeholder="Nhập lại mật khẩu">
                </div>

                <button type="submit" class="btn btn-success w-100 py-2">Đăng Ký Tài khoản</button>
            </form>

            <div class="text-center my-3 text-muted small">Hoặc đăng ký bằng</div>

            <div class="row g-2">
                <div class="col-6">
                    <a href="#" class="btn btn-google w-100 btn-sm">
                        <i class="fab fa-google"></i> Google
                    </a>
                </div>
                <div class="col-6">
                    <a href="#" class="btn btn-facebook w-100 btn-sm">
                        <i class="fab fa-facebook-f"></i> Facebook
                    </a>
                </div>
            </div>

            <div class="text-center mt-4">
                Đã có tài khoản? <a href="login.php" class="text-decoration-none">Đăng nhập</a>
            </div>

        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>