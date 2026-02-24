<?php
require_once 'config.php';

/**
 * Get Latest Report API
 * Fetches the most recent report for a profile (for Dashboard display)
 */

// Suppress HTML error output
error_reporting(0);
ini_set('display_errors', 0);

$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

// Ensure reports table exists
$createTableQuery = "
CREATE TABLE IF NOT EXISTS reports (
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    overall_score DECIMAL(5,2) DEFAULT 0,
    risk_level VARCHAR(50) DEFAULT 'Unknown',
    summary TEXT,
    right_eye_status VARCHAR(50),
    left_eye_status VARCHAR(50),
    suggested_action TEXT,
    nutrition_recommendations TEXT,
    test_scores TEXT,
    game_scores TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profile_id) REFERENCES profiles(profile_id) ON DELETE CASCADE
)";
$conn->query($createTableQuery);

// Fetch the latest report
// Fetch the latest report
$query = "SELECT report_id, overall_score, summary, recommendations, generated_at 
          FROM reports 
          WHERE profile_id = ? 
          ORDER BY generated_at DESC 
          LIMIT 1";

$stmt = $conn->prepare($query);
if (!$stmt) {
    sendResponse(false, 'Database error: ' . $conn->error);
}
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    sendResponse(true, 'No reports found', [
        'has_report' => false,
        'overall_score' => 0,
        'risk_level' => 'Unknown',
        'vision_status' => 'Take tests first'
    ]);
}

$report = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Parse rich data from recommendations
$reportData = json_decode($report['recommendations'], true);
if (json_last_error() !== JSON_ERROR_NONE) {
    $reportData = [];
}

// Generate vision status text & risk level
$dbOverallScore = floatval($report['overall_score']);
$jsonOverallScore = floatval($reportData['overall_score'] ?? 0);
$overallScore = ($dbOverallScore > 0) ? $dbOverallScore : $jsonOverallScore;

$visionStatus = "Good";
$riskLevel = $reportData['risk_level'] ?? "Low"; // Use saved risk level if available

if ($overallScore >= 85) {
    $visionStatus = "Excellent";
    if (empty($reportData['risk_level'])) $riskLevel = "Low";
} else if ($overallScore >= 70) {
    $visionStatus = "Good";
    if (empty($reportData['risk_level'])) $riskLevel = "Medium";
} else if ($overallScore >= 50) {
    $visionStatus = "Fair";
    if (empty($reportData['risk_level'])) $riskLevel = "High";
} else {
    $visionStatus = "Needs Attention";
    if (empty($reportData['risk_level'])) $riskLevel = "Very High";
}

sendResponse(true, 'Latest report fetched', [
    'has_report' => true,
    'report_id' => intval($report['report_id']),
    'overall_score' => $overallScore,
    'risk_level' => $riskLevel,
    'right_eye_status' => $reportData['right_eye_status'] ?? 'See Report',
    'left_eye_status' => $reportData['left_eye_status'] ?? 'See Report',
    'vision_status' => $visionStatus,
    'report_date' => date('M d, Y', strtotime($report['generated_at']))
]);
?>
