<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db.php';

$out = [];

// Summary stats
$out['total_users']  = (int)$pdo->query('SELECT COUNT(*) FROM USER')->fetchColumn();

$row = $pdo->query('SELECT SUM(churned_within_30d) AS c, COUNT(*) AS t FROM CHURN_LABEL')->fetch();
$out['churn_rate']   = $row['t'] > 0 ? round($row['c'] / $row['t'] * 100, 1) : 0;

$sql = '
    SELECT COUNT(*) FROM MODEL_PREDICTION mp
    INNER JOIN (SELECT user_id, MAX(prediction_date) AS md FROM MODEL_PREDICTION GROUP BY user_id) l
        ON mp.user_id = l.user_id AND mp.prediction_date = l.md
    WHERE mp.predicted_probability > 0.70
';
$out['high_risk_count'] = (int)$pdo->query($sql)->fetchColumn();

// Total users with any prediction
$out['scored_users'] = (int)$pdo->query('SELECT COUNT(DISTINCT user_id) FROM MODEL_PREDICTION')->fetchColumn();

// Churn by country (sorted desc by churn rate)
$sql = '
    SELECT u.country,
           COUNT(*) AS total,
           SUM(cl.churned_within_30d) AS churned
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    GROUP BY u.country
    ORDER BY (SUM(cl.churned_within_30d)/COUNT(*)) DESC
';
$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['churn_rate'] = round($r['churned'] / $r['total'] * 100, 1);
}
$out['by_country'] = $rows;

// Churn by subscription
$sql = '
    SELECT u.subscription_type,
           COUNT(*) AS total,
           SUM(cl.churned_within_30d) AS churned
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    GROUP BY u.subscription_type
    ORDER BY FIELD(u.subscription_type, \'free\', \'basic\', \'premium\')
';
$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['churn_rate'] = round($r['churned'] / $r['total'] * 100, 1);
}
$out['by_subscription'] = $rows;

// Churn by acquisition channel
$sql = '
    SELECT u.acquisition_channel,
           COUNT(*) AS total,
           SUM(cl.churned_within_30d) AS churned
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    GROUP BY u.acquisition_channel
    ORDER BY (SUM(cl.churned_within_30d)/COUNT(*)) DESC
';
$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['churn_rate'] = round($r['churned'] / $r['total'] * 100, 1);
}
$out['by_channel'] = $rows;

// Predicted probabilities for threshold slider (all latest predictions)
$sql = '
    SELECT mp.user_id, mp.predicted_probability
    FROM MODEL_PREDICTION mp
    INNER JOIN (SELECT user_id, MAX(prediction_date) AS md FROM MODEL_PREDICTION GROUP BY user_id) l
        ON mp.user_id = l.user_id AND mp.prediction_date = l.md
    ORDER BY mp.predicted_probability DESC
';
$out['predictions'] = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN, 1);

// Retention curve (% users not churned at day N from signup, Jan cohort only)
$sql = '
    SELECT u.user_id, u.signup_date, cl.churned_within_30d
    FROM USER u
    JOIN CHURN_LABEL cl ON cl.user_id = u.user_id
    WHERE cl.evaluation_date = \'2024-01-31\'
';
$cohort = $pdo->query($sql)->fetchAll();
$total  = count($cohort);
$retained = array_sum(array_column($cohort, 'churned_within_30d'));
$pctRetained = $total > 0 ? round(($total - $retained) / $total * 100, 1) : 0;
$out['jan_cohort_retention_30d'] = $pctRetained;
$out['jan_cohort_size']          = $total;

echo json_encode($out);
