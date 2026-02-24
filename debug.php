<?php
require_once 'config.php';

// Debug endpoint to check database connectivity and table status

$conn = getConnection();

$debug = [];

// Check tables exist
$tables = ['vision_tests', 'eye_exercises', 'games', 'test_sessions', 'test_results', 'profiles'];
foreach ($tables as $table) {
    $result = $conn->query("SELECT COUNT(*) as cnt FROM $table");
    if ($result) {
        $debug[$table] = $result->fetch_assoc()['cnt'];
    } else {
        $debug[$table] = 'ERROR: ' . $conn->error;
    }
}

// Show profiles
$profiles = $conn->query("SELECT profile_id, name FROM profiles ORDER BY profile_id");
$profileList = [];
while ($row = $profiles->fetch_assoc()) {
    $profileList[] = $row;
}
$debug['profiles_list'] = $profileList;

// Show vision tests
$tests = $conn->query("SELECT * FROM vision_tests ORDER BY test_id");
$testList = [];
while ($row = $tests->fetch_assoc()) {
    $testList[] = $row;
}
$debug['vision_tests_list'] = $testList;

// Show recent test sessions
$sessions = $conn->query("SELECT ts.session_id, ts.profile_id, ts.test_id, ts.session_date, vt.test_name 
                          FROM test_sessions ts 
                          LEFT JOIN vision_tests vt ON ts.test_id = vt.test_id 
                          ORDER BY ts.session_id DESC LIMIT 10");
$sessionList = [];
while ($row = $sessions->fetch_assoc()) {
    $sessionList[] = $row;
}
$debug['recent_sessions'] = $sessionList;

$conn->close();

sendResponse(true, 'Debug info retrieved', $debug);
?>
