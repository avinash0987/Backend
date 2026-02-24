<?php
require_once 'config.php';

// Clear all test results for a profile (for Retake Tests feature)
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

// Validate inputs
if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

try {
    // Delete test sessions for this profile
    // test_results will cascade delete due to foreign key constraint
    $stmt = $conn->prepare("DELETE FROM test_sessions WHERE profile_id = ?");
    $stmt->bind_param("i", $profileId);
    $stmt->execute();
    
    $deletedCount = $stmt->affected_rows;
    $stmt->close();
    
    sendResponse(true, 'Test results cleared successfully', [
        'profile_id' => $profileId,
        'tests_cleared' => $deletedCount
    ]);
    
} catch (Exception $e) {
    sendResponse(false, 'Error clearing test results: ' . $e->getMessage());
}

$conn->close();
?>
