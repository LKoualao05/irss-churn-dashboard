<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows  = $pdo->query('SELECT snapshot_id, user_id, snapshot_date, sessions_last_30d, avg_session_duration, total_events_last_30d, purchases_last_30d, engagement_score FROM ENGAGEMENT_SNAPSHOT ORDER BY snapshot_id LIMIT 10')->fetchAll();
    $total = (int)$pdo->query('SELECT COUNT(*) FROM ENGAGEMENT_SNAPSHOT')->fetchColumn();
    echo json_encode(['snapshots' => $rows, 'total' => $total]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $required = ['user_id','snapshot_date','sessions_last_30d','avg_session_duration','total_events_last_30d','purchases_last_30d','engagement_score'];
    foreach ($required as $f) {
        if (!isset($data[$f]) || $data[$f] === '') {
            http_response_code(400);
            echo json_encode(['error' => "Missing field: $f"]);
            exit;
        }
    }

    // Upsert on (user_id, snapshot_date) unique key
    $stmt = $pdo->prepare('
        INSERT INTO ENGAGEMENT_SNAPSHOT
            (user_id, snapshot_date, sessions_last_30d, avg_session_duration, total_events_last_30d, purchases_last_30d, engagement_score)
        VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            sessions_last_30d     = VALUES(sessions_last_30d),
            avg_session_duration  = VALUES(avg_session_duration),
            total_events_last_30d = VALUES(total_events_last_30d),
            purchases_last_30d    = VALUES(purchases_last_30d),
            engagement_score      = VALUES(engagement_score)
    ');
    $stmt->execute([
        (int)$data['user_id'],
        $data['snapshot_date'],
        (int)$data['sessions_last_30d'],
        (float)$data['avg_session_duration'],
        (int)$data['total_events_last_30d'],
        (int)$data['purchases_last_30d'],
        (float)$data['engagement_score'],
    ]);
    echo json_encode(['success' => true, 'message' => 'Snapshot saved (upserted) in ENGAGEMENT_SNAPSHOT.']);
}
