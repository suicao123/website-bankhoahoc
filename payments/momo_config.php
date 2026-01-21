<?php
// momo_config.php (Đã xác nhận là Key hoạt động)

define('MOMO_PARTNER_CODE', 'MOMO');
define('MOMO_ACCESS_KEY', 'F8BBA842ECF85');
define('MOMO_SECRET_KEY', 'K951B6PE1waDMi640xX08PD3vg6EkVlz');
define('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create');

// Dùng 'captureWallet' cho thanh toán MoMo App/QR
define('MOMO_REQUEST_TYPE', 'captureWallet');

// ⚠️ ĐƯỜNG DẪN TRẢ VỀ CHÍNH XÁC CỦA DỰ ÁN BẠN
define('MOMO_RETURN_URL', 'http://localhost:3000/payments/momo_return.php');
define('MOMO_IPN_URL', 'http://localhost:3000/payments/momo_return.php');
