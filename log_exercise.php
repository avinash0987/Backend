<?php
require_once 'config.php';

// Log completed exercise
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;
$exerciseId = isset($data['exercise_id']) ? intval($data['exercise_id']) : 0;

if ($profileId <= 0 || $exerciseId <= 0) {
    sendResponse(false, 'Invalid profile or exercise ID');
}

$conn = getConnection();

// Verify exercise exists
$stmt = $conn->prepare("SELECT exercise_id FROM eye_exercises WHERE exercise_id = ?");
$stmt->bind_param("i", $exerciseId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'Exercise not found');
}
$stmt->close();

// Log the exercise
$stmt = $conn->prepare("INSERT INTO exercise_logs (profile_id, exercise_id) VALUES (?, ?)");
$stmt->bind_param("ii", $profileId, $exerciseId);

if ($stmt->execute()) {
    $logId = $conn->insert_id;
    $stmt->close();
    $conn->close();
    
    sendResponse(true, 'Exercise logged successfully', [
        'log_id' => $logId,
        'profile_id' => $profileId,
        'exercise_id' => $exerciseId
    ]);
} else {
    sendResponse(false, 'Error logging exercise');
}
?>
