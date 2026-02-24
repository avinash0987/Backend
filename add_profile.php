<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;
$name = isset($data['name']) ? trim($data['name']) : '';
$age = isset($data['age']) ? intval($data['age']) : 0;
$gender = isset($data['gender']) ? strtolower(trim($data['gender'])) : '';
$relationship = isset($data['relationship']) ? strtolower(trim($data['relationship'])) : 'self';
$email = isset($data['email']) ? trim($data['email']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$dateOfBirth = isset($data['date_of_birth']) ? $data['date_of_birth'] : null;
$priorEyeCondition = isset($data['prior_eye_condition']) ? trim($data['prior_eye_condition']) : '';

// Validate required inputs
if ($userId <= 0) {
    sendResponse(false, 'Invalid user');
}

if (empty($name)) {
    sendResponse(false, 'Name is required');
}

if ($age <= 0 || $age > 120) {
    sendResponse(false, 'Please enter a valid age');
}

// Validate gender
$validGenders = ['male', 'female', 'other'];
if (!empty($gender) && !in_array($gender, $validGenders)) {
    $gender = 'other';
}

// Connect to database
$conn = getConnection();

// Check if user exists
$stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    sendResponse(false, 'User not found');
}

// Insert profile
$stmt = $conn->prepare("INSERT INTO profiles (user_id, name, age, gender, relationship, prior_eye_condition) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param("isisss", $userId, $name, $age, $gender, $relationship, $priorEyeCondition);

if ($stmt->execute()) {
    $profileId = $conn->insert_id;
    
    sendResponse(true, 'Profile created successfully', [
        'profile_id' => $profileId,
        'name' => $name,
        'age' => $age
    ]);
} else {
    sendResponse(false, 'Failed to create profile');
}

$stmt->close();
$conn->close();
?>
