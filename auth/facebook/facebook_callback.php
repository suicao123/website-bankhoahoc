<?php
// facebook_callback.php
session_start();
require_once '../../config/db.php';
require_once 'facebook_config.php';

// Kiểm tra lỗi từ Facebook
if (isset($_GET['error'])) {
    exit('Lỗi đăng nhập: ' . htmlspecialchars($_GET['error_description']));
}

if (isset($_GET['code'])) {
    // BƯỚC 1: Đổi Code lấy Token
    $token_url = "https://graph.facebook.com/v19.0/oauth/access_token?" . http_build_query([
        'client_id' => FB_APP_ID,
        'client_secret' => FB_APP_SECRET,
        'redirect_uri' => FB_REDIRECT_URL,
        'code' => $_GET['code']
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);
    if (!isset($token_data['access_token'])) {
        exit('Lỗi: Không lấy được Token. Kiểm tra lại App ID/Secret.');
    }

    // BƯỚC 2: Lấy thông tin User
    $user_info_url = "https://graph.facebook.com/me?fields=id,name,email&access_token=" . $token_data['access_token'];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $user_info_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response_user = curl_exec($ch);
    curl_close($ch);

    $fb_user = json_decode($response_user, true);

    if (!isset($fb_user['email'])) {
        exit('Lỗi: Tài khoản Facebook này không có email (hoặc đăng ký bằng SĐT). Hệ thống cần email để đăng nhập.');
    }

    $email = $fb_user['email'];    // Lưu vào username
    $name = $fb_user['name'];      // Lưu vào full_name
    $fb_uid = $fb_user['id'];      // Lưu vào oauth_uid

    // BƯỚC 3: Xử lý Database

    // Kiểm tra xem email này đã tồn tại chưa
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // [TRƯỜNG HỢP 1]: Đã có tài khoản -> Cập nhật Facebook ID vào oauth_uid
        $stmt_update = $conn->prepare("
            UPDATE users 
            SET oauth_uid = :uid, oauth_provider = 'facebook', full_name = :name 
            WHERE id = :id
        ");
        $stmt_update->execute([
            ':uid' => $fb_uid,
            ':name' => $name,
            ':id' => $user['id']
        ]);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $name;
    } else {
        // [TRƯỜNG HỢP 2]: Chưa có -> Tạo mới, lưu Facebook ID vào oauth_uid
        $password_fake = password_hash(uniqid(), PASSWORD_DEFAULT);

        $stmt_insert = $conn->prepare("
            INSERT INTO users (full_name, username, password, oauth_uid, oauth_provider) 
            VALUES (:name, :email, :pass, :uid, 'facebook')
        ");

        $stmt_insert->execute([
            ':name' => $name,
            ':email' => $email, // Username là email
            ':pass' => $password_fake,
            ':uid' => $fb_uid   // Lưu ID Facebook vào đây
        ]);

        $_SESSION['user_id'] = $conn->lastInsertId();
        $_SESSION['full_name'] = $name;
    }

    // Về trang chủ
    header("Location: ../../index.php");
    exit();
} else {
    header("Location: ../../login.php");
    exit();
}
