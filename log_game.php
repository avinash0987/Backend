<?php
require_once 'config.php';

// Log game score
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;
$gameId = isset($data['game_id']) ? intval($data['game_id']) : 0;
$score = isset($data['score']) ? intval($data['score']) : 0;

if ($profileId <= 0 || $gameId <= 0) {
    sendResponse(false, 'Invalid profile or game ID');
}

$conn = getConnection();

// Verify game exists
$stmt = $conn->prepare("SELECT game_id FROM games WHERE game_id = ?");
$stmt->bind_param("i", $gameId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'Game not found');
}
$stmt->close();

// Log the game
$stmt = $conn->prepare("INSERT INTO game_logs (profile_id, game_id, score) VALUES (?, ?, ?)");
$stmt->bind_param("iii", $profileId, $gameId, $score);

if ($stmt->execute()) {
    $logId = $conn->insert_id;
    $stmt->close();
    
    // Get high score for this game
    $stmt = $conn->prepare("SELECT MAX(score) as high_score FROM game_logs WHERE profile_id = ? AND game_id = ?");
    $stmt->bind_param("ii", $profileId, $gameId);
    $stmt->execute();
    $result = $stmt->get_result();
    $highScore = $result->fetch_assoc()['high_score'];
    $stmt->close();
    
    $conn->close();
    
    sendResponse(true, 'Game score saved', [
        'log_id' => $logId,
        'profile_id' => $profileId,
        'game_id' => $gameId,
        'score' => $score,
        'high_score' => $highScore
    ]);
} else {
    sendResponse(false, 'Error saving game score');
}
?>
