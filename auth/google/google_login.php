<?php
// google_login.php
require_once 'google_config.php';

$params = [
    'response_type' => 'code',
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URL,
    'scope' => 'https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile',
    'access_type' => 'online',
    'prompt' => 'select_account'
];

// Tạo URL và chuyển hướng
$url = 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);
header("Location: " . $url);
exit();
