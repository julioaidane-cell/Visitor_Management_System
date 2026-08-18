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
    $checkedIn = $pdo->query("SELECT id, full_name, check_in_time, badge_number FROM visitors WHERE status = 'checked_in' ORDER BY check_in_time DESC")->fetchAll();
    $recentCheckins = $pdo->query("SELECT id, full_name, check_in_time, badge_number FROM visitors WHERE status = 'checked_in' ORDER BY check_in_time DESC LIMIT 10")->fetchAll();
    $recentCheckouts = $pdo->query("SELECT id, full_name, check_out_time, badge_number FROM visitors WHERE status = 'checked_out' ORDER BY check_out_time DESC LIMIT 10")->fetchAll();

    echo json_encode([
        'success' => true,
        'checked_in_count' => count($checkedIn),
        'checked_in_visitors' => $checkedIn,
        'recent_checkins' => $recentCheckins,
        'recent_checkouts' => $recentCheckouts
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
