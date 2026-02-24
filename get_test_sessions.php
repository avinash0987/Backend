<?php
require_once 'config.php';

// Get test sessions with summary (grouped by date)
// Returns ONE entry per test session date (when all 6 tests are taken together)

$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

// Group test sessions by date (all tests taken on the same day are ONE session)
// Get the session date and count of tests taken, plus average scores
$query = "
    SELECT 
        DATE(ts.session_date) as session_date_key,
        DATE_FORMAT(ts.session_date, '%b %d, %Y') as session_date,
        COUNT(DISTINCT ts.test_id) as tests_completed,
        ROUND(AVG(CASE WHEN tr.eye = 'right' THEN tr.score END), 1) as avg_right_score,
        ROUND(AVG(CASE WHEN tr.eye = 'left' THEN tr.score END), 1) as avg_left_score,
        CASE 
            WHEN AVG(tr.score) >= 70 THEN 'normal'
            WHEN AVG(tr.score) >= 50 THEN 'attention'
            ELSE 'critical'
        END as overall_status
    FROM test_sessions ts
    LEFT JOIN test_results tr ON ts.session_id = tr.session_id
    WHERE ts.profile_id = ?
    GROUP BY DATE(ts.session_date)
    ORDER BY session_date_key DESC
    LIMIT 20
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

$sessions = [];

while ($row = $result->fetch_assoc()) {
    $sessions[] = [
        'session_date_key' => $row['session_date_key'],
        'session_date' => $row['session_date'],
        'tests_completed' => intval($row['tests_completed']),
        'avg_right_score' => floatval($row['avg_right_score'] ?? 0),
        'avg_left_score' => floatval($row['avg_left_score'] ?? 0),
        'overall_status' => $row['overall_status'] ?? 'normal'
    ];
}

$stmt->close();
$conn->close();

sendResponse(true, 'Test sessions retrieved', [
    'sessions' => $sessions,
    'total_sessions' => count($sessions),
    'profile_id' => $profileId
]);
?>
