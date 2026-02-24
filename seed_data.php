<?php
require_once 'config.php';

// Seed data for vision_tests, eye_exercises, and games tables
// This only adds definition data - it does NOT delete any existing test results/history

$conn = getConnection();

// ========== Vision Tests (Definition Only - No Data Deletion) ==========
$vision_tests = [
    [1, 'Distance Vision Test', 'Test your ability to see distant objects clearly using the Snellen chart.', 'distance'],
    [2, 'Near Vision Test', 'Test your ability to read and see objects at close range.', 'near'],
    [3, 'Color Vision Test', 'Ishihara color blindness test to check color perception.', 'color'],
    [4, 'Astigmatism Test', 'Detect irregular curvature of the cornea or lens.', 'astigmatism'],
    [5, 'Contrast Sensitivity Test', 'Measure your ability to distinguish between light and dark.', 'contrast'],
    [6, 'Visual Field Test', 'Test your peripheral vision and visual field range.', 'visual_field']
];

$testsInserted = 0;
foreach ($vision_tests as $test) {
    // Use REPLACE to upsert - this updates or inserts without deleting related data
    $stmt = $conn->prepare("INSERT INTO vision_tests (test_id, test_name, description, category) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE test_name=VALUES(test_name), description=VALUES(description), category=VALUES(category)");
    $stmt->bind_param("isss", $test[0], $test[1], $test[2], $test[3]);
    if ($stmt->execute()) {
        $testsInserted++;
    }
    $stmt->close();
}

// ========== Eye Exercises (Definition Only - No Data Deletion) ==========
$exercises = [
    [1, 'Palming', 300, 'Cover your eyes with your palms and relax in complete darkness for 5 minutes.'],
    [2, 'Eye Rolling', 120, 'Roll your eyes clockwise and counter-clockwise to improve muscle flexibility.'],
    [3, 'Focus Shifting', 180, 'Shift your focus between near and far objects to improve accommodation.'],
    [4, 'Blinking', 60, 'Blink rapidly for 60 seconds to refresh and lubricate your eyes.'],
    [5, 'Figure 8', 120, 'Trace a figure 8 pattern with your eyes to improve eye muscle control.'],
    [6, '20-20-20 Rule', 20, 'Every 20 minutes, look at something 20 feet away for 20 seconds.'],
    [7, 'Near-Far Focus', 180, 'Alternate focus between your thumb (near) and a distant object.'],
    [8, 'Eye Massage', 120, 'Gently massage around your eyes to improve circulation.']
];

$exercisesInserted = 0;
foreach ($exercises as $exercise) {
    $stmt = $conn->prepare("INSERT INTO eye_exercises (exercise_id, exercise_name, duration_seconds, description) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE exercise_name=VALUES(exercise_name), duration_seconds=VALUES(duration_seconds), description=VALUES(description)");
    $stmt->bind_param("isis", $exercise[0], $exercise[1], $exercise[2], $exercise[3]);
    if ($stmt->execute()) {
        $exercisesInserted++;
    }
    $stmt->close();
}

// ========== Games (Definition Only - No Data Deletion) ==========
$games = [
    [1, 'Color Match', 'Match colors quickly to improve color recognition and reaction time.'],
    [2, 'Find the Difference', 'Spot differences between two images to sharpen visual attention.'],
    [3, 'Memory Cards', 'Flip and match pairs to improve visual memory.'],
    [4, 'Focus Trainer', 'Track moving objects to improve focus and eye coordination.']
];

$gamesInserted = 0;
foreach ($games as $game) {
    $stmt = $conn->prepare("INSERT INTO games (game_id, game_name, description) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE game_name=VALUES(game_name), description=VALUES(description)");
    $stmt->bind_param("iss", $game[0], $game[1], $game[2]);
    if ($stmt->execute()) {
        $gamesInserted++;
    }
    $stmt->close();
}

// Verify counts
$testCount = $conn->query("SELECT COUNT(*) as cnt FROM vision_tests")->fetch_assoc()['cnt'];
$exerciseCount = $conn->query("SELECT COUNT(*) as cnt FROM eye_exercises")->fetch_assoc()['cnt'];
$gameCount = $conn->query("SELECT COUNT(*) as cnt FROM games")->fetch_assoc()['cnt'];

// Also show test history counts to confirm they're preserved
$sessionCount = $conn->query("SELECT COUNT(*) as cnt FROM test_sessions")->fetch_assoc()['cnt'];
$resultCount = $conn->query("SELECT COUNT(*) as cnt FROM test_results")->fetch_assoc()['cnt'];

$conn->close();

sendResponse(true, 'Database seeded successfully (test history preserved)', [
    'vision_tests_total' => $testCount,
    'exercises_total' => $exerciseCount,
    'games_total' => $gameCount,
    'test_sessions_preserved' => $sessionCount,
    'test_results_preserved' => $resultCount
]);
?>
