<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db.php';

$uid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($uid < 1) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing or invalid id parameter.']);
    exit;
}

// Fetch user profile
$stmt = $pdo->prepare('SELECT user_id, country, subscription_type, signup_date, device_type, acquisition_channel FROM USER WHERE user_id = ?');
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['error' => "User #$uid not found."]);
    exit;
}

// Engagement snapshot (most recent)
$stmt = $pdo->prepare('SELECT engagement_score, sessions_last_30d, total_events_last_30d, purchases_last_30d, snapshot_date FROM ENGAGEMENT_SNAPSHOT WHERE user_id = ? ORDER BY snapshot_date DESC LIMIT 1');
$stmt->execute([$uid]);
$snap = $stmt->fetch();

// Latest model prediction
$stmt = $pdo->prepare('SELECT predicted_probability, predicted_label, model_version, prediction_date FROM MODEL_PREDICTION WHERE user_id = ? ORDER BY prediction_date DESC LIMIT 1');
$stmt->execute([$uid]);
$pred = $stmt->fetch();

// Churn label
$stmt = $pdo->prepare('SELECT churned_within_30d, evaluation_date FROM CHURN_LABEL WHERE user_id = ? ORDER BY evaluation_date DESC LIMIT 1');
$stmt->execute([$uid]);
$label = $stmt->fetch();

echo json_encode([
    'user_id'              => $user['user_id'],
    'country'              => $user['country'],
    'subscription_type'    => $user['subscription_type'],
    'signup_date'          => $user['signup_date'],
    'device_type'          => $user['device_type'],
    'acquisition_channel'  => $user['acquisition_channel'],
    'engagement_score'     => $snap ? (float)$snap['engagement_score'] : null,
    'sessions_last_30d'    => $snap ? (int)$snap['sessions_last_30d']  : null,
    'total_events_last_30d'=> $snap ? (int)$snap['total_events_last_30d'] : null,
    'purchases_last_30d'   => $snap ? (int)$snap['purchases_last_30d']  : null,
    'snapshot_date'        => $snap ? $snap['snapshot_date'] : null,
    'predicted_probability'=> $pred ? (float)$pred['predicted_probability'] : null,
    'predicted_label'      => $pred ? (bool)$pred['predicted_label'] : null,
    'model_version'        => $pred ? $pred['model_version'] : null,
    'prediction_date'      => $pred ? $pred['prediction_date'] : null,
    'churned_within_30d'   => $label ? (bool)$label['churned_within_30d'] : null,
    'evaluation_date'      => $label ? $label['evaluation_date'] : null,
]);
