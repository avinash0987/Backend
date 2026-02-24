<?php
require_once 'config.php';

// Debug script to check test data
$conn = getConnection();

// Get all profiles
echo "=== PROFILES ===\n";
$result = $conn->query("SELECT profile_id, name FROM profiles");
while ($row = $result->fetch_assoc()) {
    echo "Profile " . $row['profile_id'] . ": " . $row['name'] . "\n";
}

// Get test sessions with results
echo "\n=== TEST SESSIONS WITH RESULTS ===\n";
$query = "
    SELECT 
        ts.session_id,
        ts.profile_id,
        ts.test_id,
        ts.session_date,
        vt.test_name,
        MAX(CASE WHEN tr.eye = 'right' THEN tr.score END) as right_eye_score,
        MAX(CASE WHEN tr.eye = 'left' THEN tr.score END) as left_eye_score
    FROM test_sessions ts
    JOIN vision_tests vt ON ts.test_id = vt.test_id
    LEFT JOIN test_results tr ON ts.session_id = tr.session_id
    GROUP BY ts.session_id, ts.profile_id, ts.test_id, ts.session_date, vt.test_name
    ORDER BY ts.profile_id, ts.test_id
";
$result = $conn->query($query);
while ($row = $result->fetch_assoc()) {
    echo "Profile " . $row['profile_id'] . " | Test " . $row['test_id'] . " (" . $row['test_name'] . ") | R: " . $row['right_eye_score'] . " L: " . $row['left_eye_score'] . " | " . $row['session_date'] . "\n";
}

// Get game logs
echo "\n=== GAME LOGS ===\n";
$result = $conn->query("SELECT gl.profile_id, gl.game_id, g.game_name, gl.score, gl.played_at FROM game_logs gl JOIN games g ON gl.game_id = g.game_id ORDER BY gl.profile_id, gl.game_id");
while ($row = $result->fetch_assoc()) {
    echo "Profile " . $row['profile_id'] . " | Game " . $row['game_id'] . " (" . $row['game_name'] . ") | Score: " . $row['score'] . " | " . $row['played_at'] . "\n";
}

$conn->close();
echo "\nDone!";
?>
