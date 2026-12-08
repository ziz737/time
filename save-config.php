<?php
/**
 * save-config.php — مثل طريقة hoody: JSON في data/ (صلاحيات المجلد 755 فقط، بلا 666)
 * - POST ببدي JSON: كتابة ذرّية في data/schedule-config.json
 * - GET ?action=get_config: قراءة data/schedule-config.json (الشاشة الرئيسية)
 * يناسب Hostinger: لا حاجة لصلاحيات 666 على الملف، فقط 755 على data/
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// CORS مفتوح لـ APK (WebView/Capacitor، وOrigin الخاص به localhost/file) وللمتصفح على حد سواء.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Max-Age: 86400');

ob_start();
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200);
    exit();
}
function respond($success, $message = '', $data = null) {
    ob_end_clean();
    $out = array('success' => $success, 'message' => $message);
    if ($data !== null) $out['data'] = $data;
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}
function read_json($file) {
    if (!file_exists($file)) return array();
    $content = file_get_contents($file);
    if ($content === false) return array();
    if (substr($content, 0, 3) === "\xEF\xBB\xBF") $content = substr($content, 3);
    $data = json_decode($content, true);
    return is_array($data) ? $data : array();
}
function write_json($file, $data) {
    $dir = dirname($file);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true)) respond(false, 'لا يمكن إنشاء مجلد data/ - صلاحيات الخادم');
    }
    if (!is_writable($dir)) respond(false, 'لا صلاحية كتابة على data/ - اجعلها 755');
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) respond(false, 'فشل ترميز JSON');
    $result = file_put_contents($file, $json, LOCK_EX);
    if ($result === false) respond(false, 'فشل حفظ البيانات - تحقق من صلاحيات data/');
    return true;
}

$action = isset($_GET['action']) ? trim($_GET['action']) : '';
// فحص خفيف لوجود ملف الخادم على هذا النطاق (يستخدمه «فحص الاتصال» في setup)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'ping') {
    $has = file_exists(__DIR__ . '/data/schedule-config.json') || file_exists(__DIR__ . '/schedule-config.json');
    respond(true, 'pong', array('server' => 'ok', 'hasData' => $has));
}
// قراءة الإعدادات للشاشة الرئيسية
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_config') {
    $data = read_json(__DIR__ . '/data/schedule-config.json');
    // توافق خلفي: إن وجد القديم في الجذر اقرأه أيضًا
    if (empty($data) && file_exists(__DIR__ . '/schedule-config.json')) {
        $data = read_json(__DIR__ . '/schedule-config.json');
    }
    if (empty($data)) respond(false, 'لا توجد بيانات بعد');
    respond(true, '', $data);
}
// حفظ الإعدادات من لوحة التحكم
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') respond(false, 'جسم فارغ');
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data) || !isset($data['schedules'])) {
        respond(false, 'JSON غير صالح - schedules مطلوبة');
    }
    if (empty($data['updatedAt'])) $data['updatedAt'] = gmdate('c');
    if (empty($data['version'])) $data['version'] = 3;
    write_json(__DIR__ . '/data/schedule-config.json', $data);
    respond(true, 'تم الحفظ بنجاح');
}
respond(false, 'إجراء غير معروف');
?>
