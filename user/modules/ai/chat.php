<?php
require_once __DIR__ . '/../../../includes/ai_service.php';

while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/json; charset=UTF-8');

$sendJson = static function ($statusCode, array $payload) {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $sendJson(405, ['ok' => false, 'error' => 'Phương thức không được hỗ trợ.']);
}

$custId = get_logged_in_customer_id($conn);
if ($custId <= 0) {
    $sendJson(401, [
        'ok' => false,
        'requireLogin' => true,
        'code' => 'UNAUTHORIZED',
        'error' => 'Vui lòng đăng nhập tài khoản để sử dụng chức năng tư vấn AI.',
        'redirect' => 'index.php?mod=customer&act=login',
    ]);
}

$act = $_GET['act'] ?? 'chat';
if ($act === 'reset') {
    unset($_SESSION['ai_chat_history'], $_SESSION['ai_last_req_ts']);
    $sendJson(200, ['ok' => true]);
}

$rawBody = file_get_contents('php://input');
$jsonBody = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
$message = '';
if (is_array($jsonBody) && isset($jsonBody['message'])) {
    $message = trim((string)$jsonBody['message']);
} elseif (isset($_POST['message'])) {
    $message = trim((string)$_POST['message']);
}

if ($message === '') {
    $sendJson(400, ['ok' => false, 'error' => 'Vui lòng nhập câu hỏi cần tư vấn.']);
}

$msgLen = function_exists('mb_strlen') ? mb_strlen($message, 'UTF-8') : strlen($message);
if ($msgLen > 500) {
    $sendJson(400, ['ok' => false, 'error' => 'Câu hỏi tối đa 500 ký tự, vui lòng rút gọn giúp mình nhé.']);
}

$now = time();
$lastTs = (int)($_SESSION['ai_last_req_ts'] ?? 0);
if ($lastTs > 0 && ($now - $lastTs) < (int)AI_RATE_LIMIT_SECONDS) {
    $sendJson(429, ['ok' => false, 'error' => 'Bạn thao tác hơi nhanh, vui lòng đợi một chút rồi thử lại.']);
}
$_SESSION['ai_last_req_ts'] = $now;

$history = isset($_SESSION['ai_chat_history']) && is_array($_SESSION['ai_chat_history'])
    ? $_SESSION['ai_chat_history']
    : [];

$maxMessages = max(2, (int)AI_MAX_HISTORY_TURNS * 2);
if (count($history) > $maxMessages) {
    $history = array_slice($history, -$maxMessages);
}

$result = ai_generate_reply($conn, $history, $message);
if (empty($result['ok'])) {
    $status = (($result['code'] ?? '') === 'NOT_CONFIGURED') ? 503 : 502;
    $sendJson($status, [
        'ok' => false,
        'code' => $result['code'] ?? 'AI_ERROR',
        'error' => $result['error'] ?? 'Không thể kết nối trợ lý AI lúc này.',
    ]);
}

$history[] = ['role' => 'user', 'content' => $message];
$history[] = [
    'role' => 'assistant',
    'content' => $result['reply'],
    'products' => $result['products'] ?? [],
];
if (count($history) > $maxMessages) {
    $history = array_slice($history, -$maxMessages);
}
$_SESSION['ai_chat_history'] = $history;

$sendJson(200, [
    'ok' => true,
    'reply' => $result['reply'],
    'products' => $result['products'] ?? [],
    'provider' => $result['provider'] ?? '',
    'model' => $result['model'] ?? '',
]);
