<?php
// google_config.php
require_once '../../config/env_loader.php';

// Load các biến từ file .env
loadEnv(__DIR__ . '/../../.env');

define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID'));
define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET'));
define('GOOGLE_REDIRECT_URL', getenv('GOOGLE_REDIRECT_URL'));
