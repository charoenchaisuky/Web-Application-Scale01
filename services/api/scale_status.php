<?php
header("Content-Type: application/json");

// ================= CONFIG =================
$WEIGH_API        = "http://192.168.1.17/services/api/weigh_reads.php";
$ZERO_WEIGHT      = 0.05;
$DROP_COUNT_NEED  = 3;
$NO_PASS_TIMEOUT  = 5;
$STATE_FILE       = __DIR__ . "/scale_state.json";

// ================= DB =================
$pdo = new PDO(
    "mysql:host=localhost;dbname=scale_db;charset=utf8",
    "admin",
    "1234",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// ================= 1) REALTIME WEIGHT =================
$apiJson = @file_get_contents($WEIGH_API);
$api  = json_decode($apiJson, true);
$data = $api['data'] ?? null;

if (!$data) {
    echo json_encode(["status"=>"READY","weight"=>0]);
    exit;
}

$weight = floatval($data['parsed_weight']);

// ================= 2) LAST SAVED =================
$lastSaved = $pdo->query("
    SELECT id
    FROM weigh_reads
    ORDER BY id DESC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$lastSavedId = $lastSaved ? intval($lastSaved['id']) : 0;

// ================= 3) LOAD STATE =================
$state = [
    "round_active"   => false,   // มีรถในรอบนี้หรือยัง
    "last_saved_id"  => 0,
    "last_weight"    => 0,
    "down_count"     => 0
];

if (file_exists($STATE_FILE)) {
    $state = json_decode(file_get_contents($STATE_FILE), true) ?: $state;
}

// ================= 4) STATE MACHINE =================

// ---- รถยังไม่ขึ้น ----
if ($weight <= $ZERO_WEIGHT) {
    $status = "READY";
    $state = [
        "round_active"   => false,
        "last_saved_id"  => $lastSavedId,
        "last_weight"    => $weight,
        "down_count"     => 0
    ];
}

// ---- รถขึ้นแล้ว ----
else {

    // เริ่มรอบใหม่
    if (!$state['round_active']) {
        $state['round_active'] = true;
        $state['last_saved_id'] = $lastSavedId;
        $state['down_count'] = 0;
    }

    // ===== PASS ต้องมาจาก record ใหม่เท่านั้น =====
    if ($lastSavedId > $state['last_saved_id']) {
        $status = "PASS";
        $state['last_saved_id'] = $lastSavedId;
        $state['down_count'] = 0;
    }
    else {
        // ----- ตรวจแนวโน้มน้ำหนัก -----
        if ($weight < $state['last_weight']) {
            $state['down_count']++;
        }
        else {
            $state['down_count'] = 0;
        }

        // ----- รถออกจริง -----
        if ($state['down_count'] >= $DROP_COUNT_NEED) {
            $status = "READY";
            $state = [
                "round_active"   => false,
                "last_saved_id"  => $lastSavedId,
                "last_weight"    => $weight,
                "down_count"     => 0
            ];
        }
        else {
            $status = "STOP";   // ❗ ไม่มีทาง PASS ตรงนี้
        }
    }

    $state['last_weight'] = $weight;
}

// ================= SAVE =================
file_put_contents($STATE_FILE, json_encode($state));

// ================= OUTPUT =================
echo json_encode([
    "status" => $status,
    "weight" => $weight
]);
