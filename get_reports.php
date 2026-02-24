<?php
require_once 'config.php';

/**
 * Get Reports API
 * Fetches all historical reports for a profile (for History tab)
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

// Fetch all reports for this profile
// Fetch all reports for this profile
$query = "SELECT report_id, overall_score, summary, recommendations, generated_at 
          FROM reports 
          WHERE profile_id = ? 
          ORDER BY generated_at DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    sendResponse(false, 'Database error: ' . $conn->error);
}
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

$reports = [];
while ($row = $result->fetch_assoc()) {
    $createdAt = new DateTime($row['generated_at']);
    
    // Parse rich data
    $reportData = json_decode($row['recommendations'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $reportData = [];
    }
    
    // Determine risk level
    $dbOverallScore = floatval($row['overall_score']);
    $jsonOverallScore = floatval($reportData['overall_score'] ?? 0);
    $score = ($dbOverallScore > 0) ? $dbOverallScore : $jsonOverallScore;
    
    $riskLevel = $reportData['risk_level'] ?? "Low";
    
    if (empty($reportData['risk_level'])) {
        if ($score >= 85) $riskLevel = "Low";
        else if ($score >= 70) $riskLevel = "Medium";
        else if ($score >= 50) $riskLevel = "High";
        else $riskLevel = "Very High";
    }
    
    $reports[] = [
        'report_id' => intval($row['report_id']),
        'overall_score' => $score,
        'risk_level' => $riskLevel,
        'summary' => $row['summary'],
        'report_date' => $createdAt->format('M d, Y'),
        'report_time' => $createdAt->format('h:i A')
    ];
}

$stmt->close();
$conn->close();

sendResponse(true, 'Reports fetched successfully', [
    'reports' => $reports,
    'total_count' => count($reports)
]);
?>
