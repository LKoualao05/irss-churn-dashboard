<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db.php';

$out = [];

// Feature distribution stats from ENGAGEMENT_SNAPSHOT
$row = $pdo->query('
    SELECT
        ROUND(AVG(sessions_last_30d),    2) AS avg_sessions,
        ROUND(STDDEV(sessions_last_30d), 2) AS sd_sessions,
        MAX(sessions_last_30d)              AS max_sessions,
        ROUND(AVG(avg_session_duration), 2) AS avg_duration,
        ROUND(STDDEV(avg_session_duration),2) AS sd_duration,
        MAX(avg_session_duration)           AS max_duration,
        ROUND(AVG(total_events_last_30d),2) AS avg_events,
        ROUND(STDDEV(total_events_last_30d),2) AS sd_events,
        MAX(total_events_last_30d)          AS max_events,
        ROUND(AVG(purchases_last_30d),   2) AS avg_purchases,
        ROUND(STDDEV(purchases_last_30d),2) AS sd_purchases,
        MAX(purchases_last_30d)             AS max_purchases
    FROM ENGAGEMENT_SNAPSHOT
')->fetch();
$out['feature_stats'] = $row;

// Engagement score histogram (6 bins)
$bins = [
    ['label' => '0 – 10',  'min' => 0,  'max' => 10],
    ['label' => '10 – 20', 'min' => 10, 'max' => 20],
    ['label' => '20 – 40', 'min' => 20, 'max' => 40],
    ['label' => '40 – 60', 'min' => 40, 'max' => 60],
    ['label' => '60 – 80', 'min' => 60, 'max' => 80],
    ['label' => '80 – 100','min' => 80, 'max' => 100],
];
$histogram = [];
foreach ($bins as $b) {
    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM ENGAGEMENT_SNAPSHOT WHERE engagement_score >= {$b['min']} AND engagement_score < {$b['max']}")->fetchColumn();
    $histogram[] = ['label' => $b['label'], 'count' => $cnt];
}
$out['histogram'] = $histogram;

// Churn rate by subscription: JOIN CHURN_LABEL × USER × ENGAGEMENT_SNAPSHOT × latest MODEL_PREDICTION
$sql = '
    SELECT
        u.subscription_type,
        COUNT(*)                                          AS total_users,
        SUM(cl.churned_within_30d)                        AS churned,
        ROUND(AVG(es.engagement_score), 1)                AS avg_score,
        ROUND(AVG(mp.predicted_probability), 2)           AS avg_pred_prob
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    LEFT JOIN ENGAGEMENT_SNAPSHOT es ON es.user_id = u.user_id
    LEFT JOIN MODEL_PREDICTION mp
        ON mp.user_id = u.user_id
        AND mp.prediction_date = (
            SELECT MAX(prediction_date) FROM MODEL_PREDICTION WHERE user_id = u.user_id
        )
    GROUP BY u.subscription_type
    ORDER BY FIELD(u.subscription_type, \'free\', \'basic\', \'premium\')
';
$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['churn_rate'] = $r['total_users'] > 0
        ? round($r['churned'] / $r['total_users'] * 100, 1)
        : 0;
}
$out['churn_by_subscription'] = $rows;

// Churn by country
$sql = '
    SELECT u.country,
           COUNT(*)                        AS total_users,
           SUM(cl.churned_within_30d)      AS churned
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    GROUP BY u.country
    ORDER BY churned/COUNT(*) DESC
';
$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['churn_rate'] = round($r['churned'] / $r['total_users'] * 100, 1);
}
$out['churn_by_country'] = $rows;

// Churn by acquisition channel
$sql = '
    SELECT u.acquisition_channel,
           COUNT(*)                        AS total_users,
           SUM(cl.churned_within_30d)      AS churned
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    GROUP BY u.acquisition_channel
    ORDER BY churned/COUNT(*) DESC
';
$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['churn_rate'] = round($r['churned'] / $r['total_users'] * 100, 1);
}
$out['churn_by_channel'] = $rows;

echo json_encode($out);
