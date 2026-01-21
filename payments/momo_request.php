<?php
session_start();
require_once '../auth.php';
require_once '../config/db.php';
require_once 'momo_config.php';

// --- API CALL ---
function execPostRequest($url, $data)
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($data)
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

// ===========================
// XỬ LÝ MUA KHÓA HỌC
// ===========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {

    $user_id   = $_SESSION['user_id'];
    $course_id = $_POST['course_id'];

    // Lấy khóa học
    $stmt = $conn->prepare("SELECT title, price FROM courses WHERE id = :id");
    $stmt->execute([':id' => $course_id]);
    $course = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$course) exit("Khóa học không tồn tại!");

    // ===========================
    // MoMo CONFIG
    // ===========================
    $partnerCode = MOMO_PARTNER_CODE;
    $accessKey   = MOMO_ACCESS_KEY;
    $secretKey   = MOMO_SECRET_KEY;
    $endpoint    = MOMO_ENDPOINT;

    // *** KHÔNG DÙNG QR — MỞ TRANG ATM/MASTER CARD ***
    $requestType = "payWithMethod";

    $redirectUrl = MOMO_RETURN_URL;
    $ipnUrl      = MOMO_IPN_URL;

    $amount    = strval($course['price']);
    $orderInfo = "Thanh toán khóa học: " . $course['title'];
    $extraData = "";

    // Mã giao dịch
    $orderId   = time() . "_" . $user_id . "_" . $course_id;
    $requestId = time() . "_REQ";

    // Tạo signature
    $rawHash =
        "accessKey=$accessKey" .
        "&amount=$amount" .
        "&extraData=$extraData" .
        "&ipnUrl=$ipnUrl" .
        "&orderId=$orderId" .
        "&orderInfo=$orderInfo" .
        "&partnerCode=$partnerCode" .
        "&redirectUrl=$redirectUrl" .
        "&requestId=$requestId" .
        "&requestType=$requestType";

    $signature = hash_hmac("sha256", $rawHash, $secretKey);

    // Lưu đơn pending
    $stmt = $conn->prepare("
        INSERT INTO orders (user_id, course_id, amount, payment_method, transaction_code, status)
        VALUES (:user_id, :course_id, :amount, 'momo', :trans, 'pending')
    ");
    $stmt->execute([
        ':user_id'   => $user_id,
        ':course_id' => $course_id,
        ':amount'    => $amount,
        ':trans'     => $orderId
    ]);

    // Request gửi MoMo
    $data = [
        'partnerCode' => $partnerCode,
        'partnerName' => "ELearning",
        'storeId'     => "MomoTestStore",
        'requestId'   => $requestId,
        'amount'      => $amount,
        'orderId'     => $orderId,
        'orderInfo'   => $orderInfo,
        'redirectUrl' => $redirectUrl,
        'ipnUrl'      => $ipnUrl,
        'lang'        => 'vi',
        'extraData'   => $extraData,
        'requestType' => $requestType,
        'signature'   => $signature
    ];

    // Gửi MoMo
    $result = execPostRequest($endpoint, json_encode($data, JSON_UNESCAPED_UNICODE));
    $jsonResult = json_decode($result, true);

    // Có payUrl thì redirect
    if (!empty($jsonResult['payUrl'])) {
        header("Location: " . $jsonResult['payUrl']);
        exit();
    }

    echo "<h1>Lỗi thanh toán MoMo</h1>";
    echo "<p>" . ($jsonResult['message'] ?? 'Không thể tạo giao dịch') . "</p>";
    exit();
}

header("Location: ../index.php");
exit();
