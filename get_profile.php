<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

// Validate inputs
if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

// Connect to database
$conn = getConnection();

// Get profile details with all available columns
$stmt = $conn->prepare("SELECT p.*, u.email as user_email, u.phone as user_phone, u.full_name as user_name
                        FROM profiles p 
                        LEFT JOIN users u ON p.user_id = u.user_id 
                        WHERE p.profile_id = ?");
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $profile = $result->fetch_assoc();
    
    // If profile email/phone is empty, use user's email/phone
    if (empty($profile['email'])) {
        $profile['email'] = $profile['user_email'];
    }
    if (empty($profile['phone'])) {
        $profile['phone'] = $profile['user_phone'];
    }
    
    sendResponse(true, 'Profile retrieved successfully', $profile);
} else {
    sendResponse(false, 'Profile not found');
}

$stmt->close();
$conn->close();
?>
