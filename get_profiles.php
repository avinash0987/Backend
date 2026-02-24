<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$userId = isset($data['user_id']) ? intval($data['user_id']) : 0;

// Validate user_id
if ($userId <= 0) {
    sendResponse(false, 'Invalid user');
}

// Connect to database
$conn = getConnection();

// Get profiles for user
$stmt = $conn->prepare("
    SELECT 
        p.profile_id,
        p.name,
        p.age,
        p.gender,
        p.relationship,
        p.prior_eye_condition,
        COALESCE(
            (SELECT CONCAT(
                COALESCE(MAX(CASE WHEN tr.eye = 'right' THEN tr.score END), 'N/A'),
                '/',
                COALESCE(MAX(CASE WHEN tr.eye = 'left' THEN tr.score END), 'N/A')
            )
            FROM test_sessions ts
            JOIN test_results tr ON ts.session_id = tr.session_id
            WHERE ts.profile_id = p.profile_id
            ORDER BY ts.session_date DESC
            LIMIT 1), 'N/A') as vision_score
    FROM profiles p
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$profiles = [];
while ($profile = $result->fetch_assoc()) {
    // Get latest vision test results
    $profileId = $profile['profile_id'];
    $visionStmt = $conn->prepare("
        SELECT tr.eye, tr.score 
        FROM test_results tr
        JOIN test_sessions ts ON tr.session_id = ts.session_id
        WHERE ts.profile_id = ?
        ORDER BY ts.session_date DESC
        LIMIT 2
    ");
    $visionStmt->bind_param("i", $profileId);
    $visionStmt->execute();
    $visionResult = $visionStmt->get_result();
    
    $rightEye = "N/A";
    $leftEye = "N/A";
    
    while ($vision = $visionResult->fetch_assoc()) {
        if ($vision['eye'] == 'right') {
            $rightEye = round($vision['score']) . "%";
        } else if ($vision['eye'] == 'left') {
            $leftEye = round($vision['score']) . "%";
        }
    }
    $visionStmt->close();
    
    $profiles[] = [
        'profile_id' => $profile['profile_id'],
        'name' => $profile['name'],
        'age' => $profile['age'],
        'gender' => $profile['gender'],
        'relationship' => $profile['relationship'],
        'right_eye' => $rightEye,
        'left_eye' => $leftEye
    ];
}

$stmt->close();
$conn->close();

sendResponse(true, 'Profiles retrieved successfully', [
    'profiles' => $profiles
]);
?>
