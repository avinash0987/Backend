<?php
require_once 'config.php';

// Enable error logging
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

// Log incoming request
$requestLog = date('Y-m-d H:i:s') . " - Request received\n";
$requestLog .= "Method: " . $_SERVER['REQUEST_METHOD'] . "\n";
$requestLog .= "Raw data: " . file_get_contents('php://input') . "\n\n";
file_put_contents(__DIR__ . '/request_log.txt', $requestLog, FILE_APPEND);

// Save test result to database
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;
$testId = isset($data['test_id']) ? intval($data['test_id']) : 0;
$rightEyeScore = isset($data['right_eye_score']) ? floatval($data['right_eye_score']) : 0;
$leftEyeScore = isset($data['left_eye_score']) ? floatval($data['left_eye_score']) : 0;
$status = isset($data['status']) ? trim($data['status']) : 'normal';
$rawData = isset($data['raw_data']) ? json_encode($data['raw_data']) : null;

// Log parsed data
$dataLog = date('Y-m-d H:i:s') . " - Parsed data: profile_id=$profileId, test_id=$testId, right=$rightEyeScore, left=$leftEyeScore, status=$status\n";
file_put_contents(__DIR__ . '/request_log.txt', $dataLog, FILE_APPEND);

// Validate inputs
if ($profileId <= 0 || $testId <= 0) {
    file_put_contents(__DIR__ . '/request_log.txt', date('Y-m-d H:i:s') . " - Validation failed: Invalid profile or test ID\n\n", FILE_APPEND);
    sendResponse(false, 'Invalid profile or test ID');
}

// Validate status
$validStatuses = ['normal', 'attention', 'critical'];
if (!in_array($status, $validStatuses)) {
    $status = 'normal';
}

$conn = getConnection();

// Start transaction
$conn->begin_transaction();

try {
    // Create test session
    $stmt = $conn->prepare("INSERT INTO test_sessions (profile_id, test_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $profileId, $testId);
    $stmt->execute();
    $sessionId = $conn->insert_id;
    $stmt->close();
    
    // Save right eye result
    $eye = 'right';
    $stmt = $conn->prepare("INSERT INTO test_results (session_id, eye, score, status, raw_data) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isdss", $sessionId, $eye, $rightEyeScore, $status, $rawData);
    $stmt->execute();
    $stmt->close();
    
    // Save left eye result
    $eye = 'left';
    $stmt = $conn->prepare("INSERT INTO test_results (session_id, eye, score, status, raw_data) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("isdss", $sessionId, $eye, $leftEyeScore, $status, $rawData);
    $stmt->execute();
    $stmt->close();
    
    // Commit transaction
    $conn->commit();
    
    file_put_contents(__DIR__ . '/request_log.txt', date('Y-m-d H:i:s') . " - SUCCESS: session_id=$sessionId\n\n", FILE_APPEND);
    
    sendResponse(true, 'Test result saved successfully', [
        'session_id' => $sessionId,
        'profile_id' => $profileId,
        'test_id' => $testId,
        'right_eye_score' => $rightEyeScore,
        'left_eye_score' => $leftEyeScore
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    file_put_contents(__DIR__ . '/request_log.txt', date('Y-m-d H:i:s') . " - ERROR: " . $e->getMessage() . "\n\n", FILE_APPEND);
    sendResponse(false, 'Error saving test result: ' . $e->getMessage());
}

$conn->close();
?>
