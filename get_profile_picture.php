<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

// Connect to database
$conn = getConnection();

// Check if profile_image column exists
$columnsResult = $conn->query("SHOW COLUMNS FROM profiles LIKE 'profile_image'");
if ($columnsResult->num_rows == 0) {
    sendResponse(true, 'No profile picture set', ['profile_image' => null, 'image_url' => null]);
}

// Get profile image
$stmt = $conn->prepare("SELECT profile_image FROM profiles WHERE profile_id = ?");
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $profile = $result->fetch_assoc();
    if (!empty($profile['profile_image'])) {
        $imageUrl = 'profile/' . $profile['profile_image'];
        sendResponse(true, 'Profile picture retrieved successfully', [
            'profile_image' => $profile['profile_image'],
            'image_url' => $imageUrl
        ]);
    } else {
        sendResponse(true, 'No profile picture set', ['profile_image' => null, 'image_url' => null]);
    }
} else {
    sendResponse(false, 'Profile not found');
}

$stmt->close();
$conn->close();
?>
