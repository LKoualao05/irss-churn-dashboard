<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Return first 10 users for the admin sample table
    $rows = $pdo->query('SELECT user_id, country, device_type, subscription_type, signup_date, acquisition_channel FROM USER ORDER BY user_id LIMIT 10')->fetchAll();
    echo json_encode(['users' => $rows]);
    exit;
}

if ($method === 'POST') {
    $data   = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = $data['action'] ?? '';

    if ($action === 'insert') {
        $required = ['country','device_type','subscription_type','signup_date'];
        foreach ($required as $f) {
            if (empty($data[$f])) {
                http_response_code(400);
                echo json_encode(['error' => "Missing field: $f"]);
                exit;
            }
        }
        $stmt = $pdo->prepare('INSERT INTO USER (signup_date, country, device_type, acquisition_channel, subscription_type) VALUES (?,?,?,?,?)');
        $stmt->execute([
            $data['signup_date'],
            $data['country'],
            $data['device_type'],
            $data['acquisition_channel'] ?? null,
            $data['subscription_type'],
        ]);
        $newId = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'user_id' => $newId, 'message' => "User #$newId inserted."]);
        exit;
    }

    if ($action === 'update_subscription') {
        if (empty($data['user_id']) || empty($data['subscription_type'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing user_id or subscription_type.']);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE USER SET subscription_type = ? WHERE user_id = ?');
        $stmt->execute([$data['subscription_type'], (int)$data['user_id']]);
        if ($stmt->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['error' => 'User not found or no change.']);
            exit;
        }
        echo json_encode(['success' => true, 'message' => "Subscription updated for User #{$data['user_id']}."]);
        exit;
    }

    if ($action === 'delete') {
        if (empty($data['user_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing user_id.']);
            exit;
        }
        $uid = (int)$data['user_id'];
        // Verify exists first
        $exists = $pdo->query("SELECT COUNT(*) FROM USER WHERE user_id = $uid")->fetchColumn();
        if (!$exists) {
            http_response_code(404);
            echo json_encode(['error' => "User #$uid not found."]);
            exit;
        }
        $pdo->prepare('DELETE FROM USER WHERE user_id = ?')->execute([$uid]);
        echo json_encode(['success' => true, 'message' => "User #$uid and all dependent records deleted."]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action.']);
}
