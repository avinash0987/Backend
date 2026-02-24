<?php
require_once 'config.php';

// Get all test results for a profile
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

// Get all test results with test names
// Use aliases that match what the Android app expects
$query = "
    SELECT 
        ts.session_id,
        ts.test_id,
        vt.test_name,
        vt.category,
        DATE_FORMAT(ts.session_date, '%b %d, %Y %H:%i') as session_date,
        COALESCE(MAX(CASE WHEN tr.eye = 'right' THEN ROUND(tr.score, 1) END), 0) as right_score,
        COALESCE(MAX(CASE WHEN tr.eye = 'left' THEN ROUND(tr.score, 1) END), 0) as left_score,
        COALESCE(MAX(tr.status), 'normal') as status
    FROM test_sessions ts
    JOIN vision_tests vt ON ts.test_id = vt.test_id
    LEFT JOIN test_results tr ON ts.session_id = tr.session_id
    WHERE ts.profile_id = ?
    GROUP BY ts.session_id, ts.test_id, vt.test_name, vt.category, ts.session_date
    ORDER BY ts.session_date DESC
    LIMIT 50
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

$testResults = [];
$completedTests = [];

while ($row = $result->fetch_assoc()) {
    $testResults[] = $row;
    
    // Track which tests are completed (take latest result per test)
    if (!isset($completedTests[$row['test_id']])) {
        $completedTests[$row['test_id']] = true;
    }
}

$stmt->close();
$conn->close();

sendResponse(true, 'Test results retrieved', [
    'results' => $testResults,
    'completed_tests' => array_keys($completedTests),
    'total_completed' => count($completedTests),
    'profile_id' => $profileId
]);
?>
