<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');
require_once __DIR__ . '/../Config.PHP';

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    http_response_code(400);
    die(json_encode(['error' => 'Invalid request body']));
}

// ---- CSRF check -------------------------------------------------------
// vote.php issues this token when the page renders; it must be echoed
// back here so a third-party page can't silently POST votes on a
// logged-in kiosk session.
$csrfToken = $data['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string) $csrfToken)) {
    http_response_code(403);
    die(json_encode(['error' => 'Invalid or expired session. Please refresh and try again.']));
}

// ---- Validate employee_id against the DB, not a silent default --------
$employee_id = isset($data['employee_id']) && ctype_digit((string) $data['employee_id'])
    ? (int) $data['employee_id']
    : null;

if ($employee_id === null) {
    http_response_code(400);
    die(json_encode(['error' => 'A valid employee_id is required']));
}

$empCheck = $conn->prepare("SELECT id FROM employees WHERE id = ?");
$empCheck->bind_param("i", $employee_id);
$empCheck->execute();
if (!$empCheck->get_result()->fetch_assoc()) {
    http_response_code(404);
    die(json_encode(['error' => 'Employee not found']));
}

// ---- Validate score -----------------------------------------------------
$score = isset($data['score']) ? (int) $data['score'] : 0;
if ($score < 1 || $score > 5) {
    http_response_code(400);
    die(json_encode(['error' => 'Score must be between 1 and 5']));
}

// ---- Comment: stored exactly as written, including blank. --------------
// Never rewritten into invented praise — that would put words in a
// customer's mouth that they didn't say.
$comment = isset($data['comment']) ? trim((string) $data['comment']) : '';
if (mb_strlen($comment) > 500) {
    http_response_code(400);
    die(json_encode(['error' => 'Comment must be 500 characters or fewer']));
}

// ---- Tags: enforce an allow-list, silently drop anything else ----------
// Covers every tag across all 5 rating tiers (script.js's TAG_SETS) since
// the chip set shown to the customer depends on which star rating they picked.
// Stored without the emoji prefix shown in the UI — emoji live in the
// front end only, so the allow-list stays plain text.
$allowedTags = [
    // 1 star — Terrible / Very Poor
    'Rude Behavior', 'Extremely Slow', 'Unprofessional', 'Unsafe', 'Unclean',
    // 2 stars — Could Be Better
    'Late Arrival', 'Unresponsive', 'Missing Items', 'Disorganized', 'Needs Improvement',
    // 3 stars — Average / Okay
    'Standard Service', 'Done on Time', 'Just Okay', 'Fair Attitude', 'Average Quality',
    // 4 stars — Good / Satisfied
    'Friendly', 'Fast', 'Reliable', 'Clean', 'Helpful',
    // 5 stars — Excellent / Outstanding
    'Exceptional', 'Super Fast', 'Highly Professional', 'Spotless', 'Extremely Helpful',
];
$rawTags = (isset($data['tags']) && is_array($data['tags'])) ? $data['tags'] : [];
$safeTags = array_values(array_intersect($allowedTags, $rawTags));
$tags = implode(',', $safeTags);

$client = 'Anonymous Customer';

$stmt = $conn->prepare("INSERT INTO reviews (employee_id, score, comment, tags, client_name) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iisss", $employee_id, $score, $comment, $tags, $client);

if ($stmt->execute()) {
    // Rotate the token so this session can't replay the same POST.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    echo json_encode([
        'success'    => true,
        'id'         => $stmt->insert_id,
        'csrf_token' => $_SESSION['csrf_token'],
    ]);
} else {
    // Log the real DB error server-side; never hand the client raw
    // engine/schema details.
    error_log('submit_feedback insert failed: ' . $stmt->error);
    http_response_code(500);
    echo json_encode(['error' => 'Could not save feedback. Please try again.']);
}

$conn->close();