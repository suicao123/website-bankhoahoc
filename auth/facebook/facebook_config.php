<?php
// facebook_config.php
require_once '../../config/env_loader.php'; // Gọi bộ đọc file .env

// Load biến môi trường
loadEnv(__DIR__ . '/../../.env');

// Lấy giá trị từ file .env
define('FB_APP_ID', getenv('FB_APP_ID'));
define('FB_APP_SECRET', getenv('FB_APP_SECRET'));
define('FB_REDIRECT_URL', getenv('FB_REDIRECT_URL'));
