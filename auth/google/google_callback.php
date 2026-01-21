<?php
// google_callback.php
session_start();
require_once '../../config/db.php';
require_once 'google_config.php';

if (isset($_GET['code'])) {
    $code = $_GET['code'];

    // --- BƯỚC 1: ĐỔI CODE LẤY ACCESS TOKEN ---
    $token_url = 'https://oauth2.googleapis.com/token';
    $postData = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URL,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);

    $token_data = json_decode($response, true);
    if (!isset($token_data['access_token'])) {
        exit('Lỗi kết nối Google! Vui lòng kiểm tra lại Client ID/Secret.');
    }
    $access_token = $token_data['access_token'];

    // --- BƯỚC 2: LẤY THÔNG TIN USER TỪ GOOGLE ---
    $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . $access_token;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $user_info_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response_user = curl_exec($ch);
    curl_close($ch);

    $google_user = json_decode($response_user, true);
    if (!isset($google_user['email'])) {
        exit('Không lấy được email người dùng.');
    }

    // Thông tin lấy được
    $email = $google_user['email']; // Dùng để lưu vào cột username
    $name = $google_user['name']; // Dùng để lưu vào cột full_name
    $google_uid = $google_user['id'];

    // --- BƯỚC 3: XỬ LÝ DATABASE (LOGIN HOẶC REGISTER) ---

    // 3.1. KIỂM TRA: Tìm kiếm bằng Email Google (so với cột username trong DB)
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // [TRƯỜNG HỢP 1]: ĐÃ CÓ TÀI KHOẢN -> Cập nhật thông tin Google và Đăng nhập
        $stmt_update = $conn->prepare("
            UPDATE users 
            SET full_name = :name, oauth_uid = :uid, oauth_provider = 'google' 
            WHERE id = :id
        ");
        $stmt_update->execute([
            ':name' => $name, // Cập nhật tên hiển thị
            ':uid' => $google_uid,
            ':id' => $user['id']
        ]);

        // Lưu Session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $name; // Dùng tên vừa cập nhật
        // (Không lưu role hay avatar vì DB không có)

    } else {
        // [TRƯỜNG HỢP 2]: CHƯA CÓ TÀI KHOẢN -> TỰ ĐỘNG ĐĂNG KÝ MỚI

        $new_username = $email; // username chính là email
        $password_fake = password_hash(uniqid(), PASSWORD_DEFAULT); // Tạo password ngẫu nhiên

        $stmt_insert = $conn->prepare("
            INSERT INTO users (full_name, username, password, oauth_uid, oauth_provider) 
            VALUES (:name, :user, :pass, :uid, 'google')
        ");

        $stmt_insert->execute([
            ':name' => $name, // Lưu Tên hiển thị vào full_name
            ':user' => $new_username, // Lưu Email vào username
            ':pass' => $password_fake,
            ':uid' => $google_uid,
        ]);

        // Đăng nhập luôn cho user mới
        $new_user_id = $conn->lastInsertId();
        $_SESSION['user_id'] = $new_user_id;
        $_SESSION['full_name'] = $name;
        // (Không lưu role hay avatar)
    }

    // --- BƯỚC 4: CHUYỂN VỀ TRANG CHỦ ---
    header("Location: ../../index.php");
    exit();
} else {
    // Nếu ai đó cố tình truy cập file này mà không qua Google
    header("Location: ../../login.php");
    exit();
}
