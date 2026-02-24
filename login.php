<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$email = isset($data['email']) ? trim($data['email']) : '';
$password = isset($data['password']) ? $data['password'] : '';

// Validate inputs
if (empty($email) || empty($password)) {
    sendResponse(false, 'Email and password are required');
}

if (!isValidEmail($email)) {
    sendResponse(false, 'Please enter a valid email address');
}

// Connect to database
$conn = getConnection();

// Check if user exists
$stmt = $conn->prepare("SELECT user_id, full_name, email, password_hash, is_verified FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'Invalid email or password');
}

$user = $result->fetch_assoc();

// Verify password
if (!password_verify($password, $user['password_hash'])) {
    sendResponse(false, 'Invalid email or password');
}

// Note: Email verification is not required for login
// Verification is only required for password reset

// Login successful - get user profiles
$stmt = $conn->prepare("SELECT profile_id, name, age, gender FROM profiles WHERE user_id = ?");
$stmt->bind_param("i", $user['user_id']);
$stmt->execute();
$profileResult = $stmt->get_result();

$profiles = [];
while ($profile = $profileResult->fetch_assoc()) {
    $profiles[] = $profile;
}

$stmt->close();
$conn->close();

// Return user data
sendResponse(true, 'Login successful', [
    'user_id' => $user['user_id'],
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'profiles' => $profiles
]);
?>
