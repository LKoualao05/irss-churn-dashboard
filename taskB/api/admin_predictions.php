<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

require_once __DIR__ . '/../db.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Active model stats
    $row = $pdo->query("SELECT MAX(prediction_date) AS last_run, model_version FROM MODEL_PREDICTION WHERE model_version = 'v2.0' GROUP BY model_version")->fetch();
    $scored = (int)$pdo->query("SELECT COUNT(DISTINCT user_id) FROM MODEL_PREDICTION WHERE model_version = 'v2.0'")->fetchColumn();
    $highRisk = (int)$pdo->query("SELECT COUNT(*) FROM MODEL_PREDICTION mp INNER JOIN (SELECT user_id, MAX(prediction_date) AS md FROM MODEL_PREDICTION GROUP BY user_id) l ON mp.user_id = l.user_id AND mp.prediction_date = l.md WHERE mp.predicted_probability > 0.70")->fetchColumn();
    $rows = $pdo->query('SELECT prediction_id, user_id, prediction_date, predicted_probability, predicted_label, model_version FROM MODEL_PREDICTION ORDER BY prediction_id LIMIT 10')->fetchAll();
    $total = (int)$pdo->query('SELECT COUNT(*) FROM MODEL_PREDICTION')->fetchColumn();
    echo json_encode([
        'active_version' => $row ? $row['model_version'] : 'v2.0',
        'last_run_date'  => $row ? $row['last_run'] : null,
        'users_scored'   => $scored,
        'high_risk_count'=> $highRisk,
        'predictions'    => $rows,
        'total'          => $total,
    ]);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    $required = ['user_id', 'prediction_date', 'predicted_probability', 'model_version'];
    foreach ($required as $f) {
        if (!isset($data[$f]) || $data[$f] === '') {
            http_response_code(400);
            echo json_encode(['error' => "Missing field: $f"]);
            exit;
        }
    }

    $prob  = (float)$data['predicted_probability'];
    $label = $prob >= 0.5 ? 1 : 0;

    $stmt = $pdo->prepare('INSERT INTO MODEL_PREDICTION (user_id, prediction_date, predicted_probability, predicted_label, model_version) VALUES (?,?,?,?,?)');
    try {
        $stmt->execute([(int)$data['user_id'], $data['prediction_date'], $prob, $label, $data['model_version']]);
        $newId = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'prediction_id' => $newId, 'message' => "Prediction #$newId logged in MODEL_PREDICTION."]);
    } catch (PDOException $e) {
        http_response_code(409);
        echo json_encode(['error' => 'Duplicate entry: a prediction for this user/date/version already exists.']);
    }
}
