<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;
$newPassword = isset($data['new_password']) ? $data['new_password'] : '';
$confirmPassword = isset($data['confirm_password']) ? $data['confirm_password'] : '';

// Validate inputs
if ($userId <= 0) {
    sendResponse(false, 'Invalid user');
}

if (empty($newPassword)) {
    sendResponse(false, 'New password is required');
}

if (strlen($newPassword) < 6) {
    sendResponse(false, 'Password must be at least 6 characters');
}

if ($newPassword !== $confirmPassword) {
    sendResponse(false, 'Passwords do not match');
}

// Connect to database
$conn = getConnection();

// Hash new password
$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

// Update password
$stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
$stmt->bind_param("si", $passwordHash, $userId);

if ($stmt->execute()) {
    // Delete verification codes for this user
    $stmt = $conn->prepare("DELETE FROM verification_codes WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    
    sendResponse(true, 'Password reset successfully');
} else {
    sendResponse(false, 'Failed to reset password');
}

$stmt->close();
$conn->close();
?>
