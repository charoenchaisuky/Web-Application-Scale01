<?php
// lib.php - helpers (CLEAN VERSION)
require_once __DIR__ . '/config.php';

/**
 * Allow CORS for all API endpoints
 */
function allow_cors() {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    
    // Preflight requests
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

/**
 * Send a JSON success response
 */
function send_json($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');

    if (!isset($data['success'])) {
        $data = array_merge(['success' => true], $data);
    }

    // เรียกผ่าน API key: ตัดชื่อ/ลายเซ็นพนักงานออก (ดู api_key_auth.php)
    if (!empty($GLOBALS['API_KEY_CLIENT'])) {
        $data = apikey_strip_private($data);
    }

    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Send a JSON error response
 */
function send_error($message, $status = 400) {
    send_json(['success' => false, 'error' => $message], $status);
}

/**
 * Read JSON input safely
 * - Returns [] if no body
 * - Returns null if invalid JSON
 */
function get_json_input() {
    $raw = file_get_contents('php://input');

    if ($raw === false || trim($raw) === '') {
        return []; // no JSON sent
    }

    $data = json_decode($raw, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        return null; // invalid JSON
    }

    return $data;
}

/**
 * Get database connection (and stop API if fails)
 */
function require_db() {
    require_once __DIR__ . '/database.php';
    $conn = getDbConnection();
    
    if (!$conn) {
        send_error("Database connection failed.", 500); // 🔥 stop API immediately
    }

    return $conn;
}

/**
 * Sanitize string input
 */
function sanitize_string($s) {
    if ($s === null) return null;
    return trim(strip_tags($s));
}

/**
 * Validate required fields; returns missing list
 */
function validate_required($data, $fields) {
    $missing = [];
    foreach ($fields as $f) {
        if (!isset($data[$f]) || $data[$f] === '') {
            $missing[] = $f;
        }
    }
    return $missing;
}
