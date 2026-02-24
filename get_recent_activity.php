<?php
require_once 'config.php';

// Get recent activity for dashboard
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;
$limit = isset($data['limit']) ? intval($data['limit']) : 10;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

$activities = [];

// Get recent test sessions
$query = "
    SELECT 
        'test' as activity_type,
        vt.test_name as name,
        ts.session_date as performed_at,
        CONCAT(
            ROUND(AVG(tr.score), 1), '%'
        ) as score
    FROM test_sessions ts
    JOIN vision_tests vt ON ts.test_id = vt.test_id
    LEFT JOIN test_results tr ON ts.session_id = tr.session_id
    WHERE ts.profile_id = ?
    GROUP BY ts.session_id, vt.test_name, ts.session_date
    ORDER BY ts.session_date DESC
    LIMIT ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $profileId, $limit);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $activities[] = [
        'type' => 'test',
        'name' => $row['name'],
        'performed_at' => $row['performed_at'],
        'score' => $row['score']
    ];
}
$stmt->close();

// Get recent exercises
$query = "
    SELECT 
        'exercise' as activity_type,
        ee.exercise_name as name,
        el.performed_at
    FROM exercise_logs el
    JOIN eye_exercises ee ON el.exercise_id = ee.exercise_id
    WHERE el.profile_id = ?
    ORDER BY el.performed_at DESC
    LIMIT ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $profileId, $limit);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $activities[] = [
        'type' => 'exercise',
        'name' => $row['name'],
        'performed_at' => $row['performed_at'],
        'score' => null
    ];
}
$stmt->close();

// Get recent games
$query = "
    SELECT 
        'game' as activity_type,
        g.game_name as name,
        gl.played_at as performed_at,
        gl.score
    FROM game_logs gl
    JOIN games g ON gl.game_id = g.game_id
    WHERE gl.profile_id = ?
    ORDER BY gl.played_at DESC
    LIMIT ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $profileId, $limit);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $activities[] = [
        'type' => 'game',
        'name' => $row['name'],
        'performed_at' => $row['performed_at'],
        'score' => $row['score']
    ];
}
$stmt->close();

// Sort all activities by date (most recent first)
usort($activities, function($a, $b) {
    return strtotime($b['performed_at']) - strtotime($a['performed_at']);
});

// Limit to requested number
$activities = array_slice($activities, 0, $limit);

$conn->close();

sendResponse(true, 'Recent activity retrieved', [
    'activities' => $activities,
    'count' => count($activities)
]);
?>
