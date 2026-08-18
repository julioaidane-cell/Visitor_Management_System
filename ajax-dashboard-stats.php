<?php

session_start();
require_once 'config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $todayVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $checkedIn = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'checked_in'")->fetchColumn();
    $totalVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
    $pending = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE status = 'pending'")->fetchColumn();

    $stmt = $pdo->query("SELECT id, full_name, phone, host_name, status, check_in_time, created_at FROM visitors ORDER BY created_at DESC LIMIT 10");
    $recent = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'stats' => [
            'today' => $todayVisitors,
            'checked_in' => $checkedIn,
            'total' => $totalVisitors,
            'pending' => $pending
        ],
        'recent' => $recent
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
