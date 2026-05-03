<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db.php';

$out = [];

// Total users
$out['total_users'] = (int)$pdo->query('SELECT COUNT(*) FROM USER')->fetchColumn();

// Churn rate from CHURN_LABEL
$row = $pdo->query('SELECT SUM(churned_within_30d) AS churned, COUNT(*) AS total FROM CHURN_LABEL')->fetch();
$out['churned_count'] = (int)$row['churned'];
$out['churn_rate']    = $row['total'] > 0 ? round($row['churned'] / $row['total'] * 100, 1) : 0;

// Average engagement score
$out['avg_engagement'] = (float)$pdo->query('SELECT ROUND(AVG(engagement_score),1) FROM ENGAGEMENT_SNAPSHOT')->fetchColumn();

// High-risk users: latest prediction per user with prob > 0.70
$sql = '
    SELECT COUNT(*) FROM MODEL_PREDICTION mp
    INNER JOIN (
        SELECT user_id, MAX(prediction_date) AS max_date
        FROM MODEL_PREDICTION GROUP BY user_id
    ) latest ON mp.user_id = latest.user_id AND mp.prediction_date = latest.max_date
    WHERE mp.predicted_probability > 0.70
';
$out['high_risk_count'] = (int)$pdo->query($sql)->fetchColumn();

// Top 10 high-risk users (latest prediction per user, joined with USER + ENGAGEMENT_SNAPSHOT)
$sql = '
    SELECT mp.user_id,
           u.country,
           u.subscription_type,
           ROUND(es.engagement_score, 1) AS engagement_score,
           mp.predicted_probability
    FROM MODEL_PREDICTION mp
    INNER JOIN (
        SELECT user_id, MAX(prediction_date) AS max_date
        FROM MODEL_PREDICTION GROUP BY user_id
    ) latest ON mp.user_id = latest.user_id AND mp.prediction_date = latest.max_date
    JOIN  USER                u  ON u.user_id  = mp.user_id
    LEFT JOIN ENGAGEMENT_SNAPSHOT es ON es.user_id = mp.user_id
    ORDER BY mp.predicted_probability DESC
    LIMIT 10
';
$out['top_10'] = $pdo->query($sql)->fetchAll();

// Churn trend by evaluation month
$sql = '
    SELECT DATE_FORMAT(evaluation_date, "%b %Y") AS month,
           SUM(churned_within_30d)               AS churned,
           COUNT(*)                              AS total
    FROM CHURN_LABEL
    GROUP BY evaluation_date
    ORDER BY evaluation_date ASC
';
$out['churn_trend'] = $pdo->query($sql)->fetchAll();

echo json_encode($out);
