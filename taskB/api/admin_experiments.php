<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query('
        SELECT experiment_id,
               COUNT(*) AS enrolled,
               MIN(assignment_date) AS start_date,
               GROUP_CONCAT(DISTINCT experiment_group ORDER BY experiment_group SEPARATOR \',\') AS groups
        FROM EXPERIMENT_ASSIGNMENT
        GROUP BY experiment_id
        ORDER BY experiment_id
    ')->fetchAll();
    echo json_encode(['experiments' => $rows]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $required = ['user_id', 'experiment_id', 'experiment_group', 'assignment_date'];
    foreach ($required as $f) {
        if (empty($data[$f])) {
            http_response_code(400);
            echo json_encode(['error' => "Missing field: $f"]);
            exit;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO EXPERIMENT_ASSIGNMENT (experiment_id, user_id, experiment_group, assignment_date) VALUES (?,?,?,?)');
    try {
        $stmt->execute([(int)$data['experiment_id'], (int)$data['user_id'], $data['experiment_group'], $data['assignment_date']]);
        echo json_encode(['success' => true, 'message' => "User #{$data['user_id']} assigned to Experiment #{$data['experiment_id']} ({$data['experiment_group']})."]);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(['error' => "User #{$data['user_id']} is already assigned to Experiment #{$data['experiment_id']}."]);
    }
}
