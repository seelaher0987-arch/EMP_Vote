<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../Config.PHP';

// No silent default here — a missing/invalid employee_id is an error,
// not "assume employee 1". A caller bug should surface, not misattribute data.
if (!isset($_GET['employee_id']) || !ctype_digit((string) $_GET['employee_id'])) {
    http_response_code(400);
    die(json_encode(['error' => 'A valid employee_id is required']));
}
$employee_id = (int) $_GET['employee_id'];

$empStmt = $conn->prepare("SELECT id, name, role, avatar_path FROM employees WHERE id = ?");
$empStmt->bind_param("i", $employee_id);
$empStmt->execute();
$employee = $empStmt->get_result()->fetch_assoc();

if (!$employee) {
    http_response_code(404);
    die(json_encode(['error' => 'Employee not found']));
}

$statsStmt = $conn->prepare("SELECT COUNT(*) AS count, COALESCE(AVG(score),0) AS avg_score FROM reviews WHERE employee_id = ?");
$statsStmt->bind_param("i", $employee_id);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();

$reviewsStmt = $conn->prepare("SELECT score, comment, tags, client_name, created_at FROM reviews WHERE employee_id = ? ORDER BY created_at DESC LIMIT 20");
$reviewsStmt->bind_param("i", $employee_id);
$reviewsStmt->execute();
$result = $reviewsStmt->get_result();

function time_ago($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    return floor($diff / 86400) . ' days ago';
}

$reviews = [];
while ($row = $result->fetch_assoc()) {
    $reviews[] = [
        'score'   => (int) $row['score'],
        // Empty stays empty — the front end decides how to display "no comment".
        'comment' => $row['comment'],
        'tags'    => $row['tags'] ? explode(',', $row['tags']) : [],
        'client'  => $row['client_name'],
        'time'    => time_ago($row['created_at']),
    ];
}

echo json_encode([
    'employee' => $employee,
    'average'  => round((float) $stats['avg_score'], 1),
    'count'    => (int) $stats['count'],
    'reviews'  => $reviews,
]);

$conn->close();