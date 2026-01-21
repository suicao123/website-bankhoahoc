<?php
session_start();

// Nếu session user_id không tồn tại, đá về trang login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
