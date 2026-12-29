<?php
function ws_push($data) {
    $json = json_encode($data);
    // ส่ง message ผ่าน HTTP → WebSocket Server
    @file_get_contents("http://192.168.1.17:8081/?msg=" . urlencode($json));
}
