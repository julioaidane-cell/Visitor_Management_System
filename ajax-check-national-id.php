<?php

session_start();
require_once 'config/db.php';
require_once 'src/services/visitor-service.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['exists' => false, 'message' => 'Unauthorized']);
    exit;
}

$nationalId = $_GET['national_id'] ?? '';
$visitorId = $_GET['visitor_id'] ?? '';

if (empty($nationalId)) {
    echo json_encode(['exists' => false]);
    exit;
}

$exists = checkDuplicateNationalId($pdo, $nationalId, $visitorId ?: null);

if ($exists) {
    echo json_encode(['exists' => true, 'message' => 'This National ID / Passport is already registered to another visitor.']);
} else {
    echo json_encode(['exists' => false]);
}
