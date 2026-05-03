<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query('SELECT event_id, session_id, user_id, event_type, event_timestamp, event_value FROM EVENT_LOG ORDER BY event_timestamp DESC LIMIT 10')->fetchAll();
    $total = (int)$pdo->query('SELECT COUNT(*) FROM EVENT_LOG')->fetchColumn();
    echo json_encode(['events' => $rows, 'total' => $total]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $required = ['user_id', 'session_id', 'event_type', 'event_timestamp'];
    foreach ($required as $f) {
        if (empty($data[$f])) {
            http_response_code(400);
            echo json_encode(['error' => "Missing field: $f"]);
            exit;
        }
    }

    // Verify user exists
    $exists = $pdo->query("SELECT COUNT(*) FROM USER WHERE user_id = " . (int)$data['user_id'])->fetchColumn();
    if (!$exists) {
        http_response_code(400);
        echo json_encode(['error' => "User #{$data['user_id']} does not exist."]);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO EVENT_LOG (session_id, user_id, event_type, event_timestamp, event_value) VALUES (?,?,?,?,?)');
    $stmt->execute([
        (int)$data['session_id'],
        (int)$data['user_id'],
        $data['event_type'],
        $data['event_timestamp'],
        isset($data['event_value']) && $data['event_value'] !== '' ? (float)$data['event_value'] : null,
    ]);
    $newId = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'event_id' => $newId, 'message' => "Event #$newId logged in EVENT_LOG."]);
}
