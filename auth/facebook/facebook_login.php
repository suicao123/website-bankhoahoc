<?php
// facebook_login.php
session_start();
require_once 'facebook_config.php';

// Tạo chuỗi ngẫu nhiên để bảo mật
$_SESSION['fb_state'] = bin2hex(random_bytes(16));

// Yêu cầu quyền lấy email
$permissions = ['email'];

$loginUrl = 'https://www.facebook.com/v19.0/dialog/oauth?' . http_build_query([
    'client_id' => FB_APP_ID,
    'redirect_uri' => FB_REDIRECT_URL,
    'state' => $_SESSION['fb_state'],
    'scope' => implode(',', $permissions),
    'response_type' => 'code'
]);

header("Location: " . $loginUrl);
exit();
