<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;
$currentPassword = isset($data['current_password']) ? $data['current_password'] : '';
$newPassword = isset($data['new_password']) ? $data['new_password'] : '';
$confirmPassword = isset($data['confirm_password']) ? $data['confirm_password'] : '';

// Validate inputs
if ($userId <= 0) {
    sendResponse(false, 'Invalid user');
}

if (empty($currentPassword)) {
    sendResponse(false, 'Current password is required');
}

if (empty($newPassword)) {
    sendResponse(false, 'New password is required');
}

// Password strength validation
if (strlen($newPassword) < 8) {
    sendResponse(false, 'Password must be at least 8 characters');
}

if (!preg_match('/[A-Z]/', $newPassword)) {
    sendResponse(false, 'Password must contain at least one uppercase letter');
}

if (!preg_match('/[a-z]/', $newPassword)) {
    sendResponse(false, 'Password must contain at least one lowercase letter');
}

if (!preg_match('/[0-9]/', $newPassword)) {
    sendResponse(false, 'Password must contain at least one number');
}

if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $newPassword)) {
    sendResponse(false, 'Password must contain at least one special character');
}

if ($newPassword !== $confirmPassword) {
    sendResponse(false, 'Passwords do not match');
}

// Connect to database
$conn = getConnection();

// Get current password hash
$stmt = $conn->prepare("SELECT password_hash FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    sendResponse(false, 'User not found');
}

$user = $result->fetch_assoc();
$stmt->close();

// Verify current password
if (!password_verify($currentPassword, $user['password_hash'])) {
    sendResponse(false, 'Current password is incorrect');
}

// Hash new password
$newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

// Update password
$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
$stmt->bind_param("si", $newPasswordHash, $userId);

if ($stmt->execute()) {
    sendResponse(true, 'Password changed successfully');
} else {
    sendResponse(false, 'Failed to change password');
}

$stmt->close();
$conn->close();
?>
