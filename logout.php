<?php
// logout.php
session_start();
$_SESSION = array(); // Xóa tất cả các biến session
session_destroy(); // Hủy session
header("Location: login.php"); // Quay lại trang đăng nhập
exit();
