<?php
require_once 'config.php';

// Handle file upload for profile picture
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Invalid request method');
}

$profileId = isset($_POST['profile_id']) ? intval($_POST['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

// Check if file was uploaded
if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
    sendResponse(false, 'No image file uploaded or upload error');
}

$file = $_FILES['profile_image'];

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$fileType = mime_content_type($file['tmp_name']);
if (!in_array($fileType, $allowedTypes)) {
    sendResponse(false, 'Invalid file type. Only JPEG, PNG, GIF, and WebP are allowed');
}

// Validate file size (max 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    sendResponse(false, 'File size too large. Maximum 5MB allowed');
}

// Create profile directory if it doesn't exist
$uploadDir = __DIR__ . '/profile/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'profile_' . $profileId . '_' . time() . '.' . $extension;
$filepath = $uploadDir . $filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    sendResponse(false, 'Failed to save image file');
}

// Connect to database
$conn = getConnection();

// Check if profile_image column exists, add it if not
$columnsResult = $conn->query("SHOW COLUMNS FROM profiles LIKE 'profile_image'");
if ($columnsResult->num_rows == 0) {
    $conn->query("ALTER TABLE profiles ADD COLUMN profile_image VARCHAR(255) DEFAULT NULL");
}

// Delete old profile image if exists
$stmt = $conn->prepare("SELECT profile_image FROM profiles WHERE profile_id = ?");
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $oldProfile = $result->fetch_assoc();
    if (!empty($oldProfile['profile_image'])) {
        $oldFile = $uploadDir . $oldProfile['profile_image'];
        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }
}
$stmt->close();

// Update profile with new image filename
$stmt = $conn->prepare("UPDATE profiles SET profile_image = ? WHERE profile_id = ?");
$stmt->bind_param("si", $filename, $profileId);

if ($stmt->execute()) {
    // Return the image URL
    $imageUrl = 'profile/' . $filename;
    sendResponse(true, 'Profile picture updated successfully', [
        'profile_image' => $filename,
        'image_url' => $imageUrl
    ]);
} else {
    sendResponse(false, 'Failed to update profile: ' . $conn->error);
}

$stmt->close();
$conn->close();
?>
