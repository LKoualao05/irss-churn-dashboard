<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db.php';

$rows  = $pdo->query('SELECT session_id, user_id, session_start, session_end, session_duration, device_os FROM SESSION ORDER BY session_id LIMIT 10')->fetchAll();
$total = (int)$pdo->query('SELECT COUNT(*) FROM SESSION')->fetchColumn();
echo json_encode(['sessions' => $rows, 'total' => $total]);
