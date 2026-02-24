<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;
$age = isset($data['age']) ? intval($data['age']) : 0;
$wearGlasses = isset($data['wear_glasses']) ? trim($data['wear_glasses']) : '';
$lastExamDate = isset($data['last_exam_date']) ? $data['last_exam_date'] : null;

// New eye power fields from presets
$rightEyePower = isset($data['right_eye_power']) ? trim($data['right_eye_power']) : '';
$leftEyePower = isset($data['left_eye_power']) ? trim($data['left_eye_power']) : '';

// Validate inputs
if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile');
}

// Connect to database
$conn = getConnection();

// Update profile age if provided
if ($age > 0) {
    $stmt = $conn->prepare("UPDATE profiles SET age = ? WHERE profile_id = ?");
    $stmt->bind_param("ii", $age, $profileId);
    $stmt->execute();
    $stmt->close();
}

// Update prior eye condition with glasses info
if (!empty($wearGlasses)) {
    $condition = "Wears: " . $wearGlasses;
    if (!empty($lastExamDate)) {
        $condition .= ", Last exam: " . $lastExamDate;
    }
    
    $stmt = $conn->prepare("UPDATE profiles SET prior_eye_condition = ? WHERE profile_id = ?");
    $stmt->bind_param("si", $condition, $profileId);
    $stmt->execute();
    $stmt->close();
}

// Update eye power if provided
if (!empty($rightEyePower) || !empty($leftEyePower)) {
    // First, check if columns exist, if not add them
    $checkColumn = $conn->query("SHOW COLUMNS FROM profiles LIKE 'right_eye_power'");
    if ($checkColumn->num_rows == 0) {
        $conn->query("ALTER TABLE profiles ADD COLUMN right_eye_power VARCHAR(20) DEFAULT 'Unknown'");
        $conn->query("ALTER TABLE profiles ADD COLUMN left_eye_power VARCHAR(20) DEFAULT 'Unknown'");
    }
    
    $stmt = $conn->prepare("UPDATE profiles SET right_eye_power = ?, left_eye_power = ? WHERE profile_id = ?");
    $stmt->bind_param("ssi", $rightEyePower, $leftEyePower, $profileId);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

sendResponse(true, 'Vision details saved successfully', [
    'profile_id' => $profileId,
    'right_eye_power' => $rightEyePower,
    'left_eye_power' => $leftEyePower
]);
?>
