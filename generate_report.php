<?php
require_once 'config.php';

/**
 * AI Report Generation Engine
 * 
 * Scoring Logic:
 * - Vision Test Points: 0-100 scale per test
 * - Right/Left Eye Overall: Weighted average of 5 tests × baseline adjustment
 * - Game Performance: Average of 4 game scores
 * - Overall Eye Health: Average of (right eye + left eye + game performance)
 * 
 * Risk Classification:
 * - >= 75: Low Risk (Healthy)
 * - 40-74: Medium Risk (Needs Monitoring)
 * - < 40: High Risk (Needs Attention)
 */

$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;

if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

$conn = getConnection();

// Get profile info including eye power baselines
$stmt = $conn->prepare("SELECT name, age, gender, right_eye_power, left_eye_power FROM profiles WHERE profile_id = ?");
$stmt->bind_param("i", $profileId);
$stmt->execute();
$profileResult = $stmt->get_result();
$profile = $profileResult->fetch_assoc();
$stmt->close();

if (!$profile) {
    sendResponse(false, 'Profile not found');
}

// Calculate baseline percentages from eye power (6/6 = 100%, 6/60 = 10%)
function eyePowerToPercentage($power) {
    $mapping = [
        '6/6' => 100, '6/9' => 85, '6/12' => 70, '6/18' => 55,
        '6/24' => 45, '6/36' => 35, '6/60' => 20
    ];
    return isset($mapping[$power]) ? $mapping[$power] : 100;
}

// Convert a percentage score back to Snellen notation
function percentageToEyePower($percentage) {
    if ($percentage >= 85) return '6/6';
    if ($percentage >= 70) return '6/9';
    if ($percentage >= 55) return '6/12';
    if ($percentage >= 45) return '6/18';
    if ($percentage >= 35) return '6/24';
    if ($percentage >= 20) return '6/36';
    return '6/60';
}

// Baselines will be computed after fetching Distance Vision test scores
// (set to defaults initially, updated below)
$rightBaseline = 100;
$leftBaseline = 100;

// Get all test results (latest per test)
$query = "
    SELECT 
        ts.test_id,
        vt.test_name,
        vt.category,
        MAX(ts.session_date) as latest_date,
        MAX(CASE WHEN tr.eye = 'right' THEN tr.score END) as right_eye_score,
        MAX(CASE WHEN tr.eye = 'left' THEN tr.score END) as left_eye_score,
        MAX(CASE WHEN tr.eye = 'right' THEN tr.status END) as right_status,
        MAX(CASE WHEN tr.eye = 'left' THEN tr.status END) as left_status
    FROM test_sessions ts
    JOIN vision_tests vt ON ts.test_id = vt.test_id
    LEFT JOIN test_results tr ON ts.session_id = tr.session_id
    WHERE ts.profile_id = ?
    GROUP BY ts.test_id, vt.test_name, vt.category
    ORDER BY ts.test_id
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

$testResults = [];
$visionTestScores = [
    'distance_vision' => ['right' => 0, 'left' => 0],
    'near_vision' => ['right' => 0, 'left' => 0],
    'color_vision' => ['right' => 0, 'left' => 0],
    'astigmatism' => ['right' => 0, 'left' => 0],
    'contrast_sensitivity' => ['right' => 0, 'left' => 0],
    'visual_field' => ['right' => 0, 'left' => 0]
];

// Map test_id to score keys (more reliable than category which may be empty)
$testIdMapping = [
    1 => 'distance_vision',
    2 => 'near_vision',
    3 => 'color_vision',
    4 => 'astigmatism',
    5 => 'contrast_sensitivity',
    6 => 'visual_field'
];

while ($row = $result->fetch_assoc()) {
    $testResults[] = $row;
    
    $testId = intval($row['test_id'] ?? 0);
    if (isset($testIdMapping[$testId])) {
        $key = $testIdMapping[$testId];
        $visionTestScores[$key]['right'] = floatval($row['right_eye_score'] ?? 0);
        $visionTestScores[$key]['left'] = floatval($row['left_eye_score'] ?? 0);
    }
}
$stmt->close();

// Compute baselines from Distance Vision test scores (test_id = 1)
$distRightScore = $visionTestScores['distance_vision']['right'];
$distLeftScore = $visionTestScores['distance_vision']['left'];

$profile['right_eye_power'] = percentageToEyePower($distRightScore);
$profile['left_eye_power'] = percentageToEyePower($distLeftScore);
$rightBaseline = eyePowerToPercentage($profile['right_eye_power']);
$leftBaseline = eyePowerToPercentage($profile['left_eye_power']);

// Save computed baselines to the profiles table
$updateBaselineStmt = $conn->prepare("UPDATE profiles SET right_eye_power = ?, left_eye_power = ? WHERE profile_id = ?");
$updateBaselineStmt->bind_param("ssi", $profile['right_eye_power'], $profile['left_eye_power'], $profileId);
$updateBaselineStmt->execute();
$updateBaselineStmt->close();

// Calculate Right Eye Overall Score (weighted average of 5 tests, excluding color)
// Distance, Near, Astigmatism, Contrast, Visual Field - each weighted equally
$rightEyeTests = [
    $visionTestScores['distance_vision']['right'],
    $visionTestScores['near_vision']['right'],
    $visionTestScores['astigmatism']['right'],
    $visionTestScores['contrast_sensitivity']['right'],
    $visionTestScores['visual_field']['right']
];
$rightEyeRawScore = array_sum($rightEyeTests) / 5;
$rightEyeOverall = round($rightEyeRawScore * ($rightBaseline / 100), 2);

// Calculate Left Eye Overall Score
$leftEyeTests = [
    $visionTestScores['distance_vision']['left'],
    $visionTestScores['near_vision']['left'],
    $visionTestScores['astigmatism']['left'],
    $visionTestScores['contrast_sensitivity']['left'],
    $visionTestScores['visual_field']['left']
];
$leftEyeRawScore = array_sum($leftEyeTests) / 5;
$leftEyeOverall = round($leftEyeRawScore * ($leftBaseline / 100), 2);

// Get game results
$gameQuery = "
    SELECT 
        gl.game_id,
        g.game_name,
        MAX(gl.score) as best_score,
        (SELECT score FROM game_logs WHERE profile_id = ? AND game_id = gl.game_id ORDER BY played_at DESC LIMIT 1) as latest_score,
        MAX(gl.played_at) as last_played
    FROM game_logs gl
    JOIN games g ON gl.game_id = g.game_id
    WHERE gl.profile_id = ?
    GROUP BY gl.game_id, g.game_name
    ORDER BY gl.game_id
";

$stmt = $conn->prepare($gameQuery);
$stmt->bind_param("ii", $profileId, $profileId);
$stmt->execute();
$gameResult = $stmt->get_result();

$gameResults = [];
$gameScores = [
    'focus_tracking' => 0,
    'color_match' => 0,
    'memory_vision' => 0,
    'eye_coordination' => 0
];

$gameMapping = [
    1 => 'focus_tracking',
    2 => 'color_match',
    3 => 'memory_vision',
    4 => 'eye_coordination'
];

while ($row = $gameResult->fetch_assoc()) {
    $gameResults[] = $row;
    $gameId = intval($row['game_id']);
    if (isset($gameMapping[$gameId])) {
        // Normalize game score to 0-100 scale (assuming max 30 taps/matches = 100)
        $rawScore = floatval($row['latest_score'] ?? 0);
        $normalizedScore = min(100, round($rawScore * 100 / 30, 2));
        $gameScores[$gameMapping[$gameId]] = $normalizedScore;
    }
}
$stmt->close();

// Calculate Overall Game Performance Score
$totalGameScore = array_sum(array_values($gameScores));
$gamesPlayed = count(array_filter(array_values($gameScores), function($s) { return $s > 0; }));
$gameOverallScore = $gamesPlayed > 0 ? round($totalGameScore / 4, 2) : 0;

// Calculate Overall Eye Health Score
// = average of (right eye overall + left eye overall + game performance)
$overallEyeHealth = round(($rightEyeOverall + $leftEyeOverall + $gameOverallScore) / 3, 2);

// Risk Classification
$riskLevel = 'Low';
$visionStatus = 'Healthy';
$riskIndicator = 'Green Indicator';

if ($overallEyeHealth < 40) {
    $riskLevel = 'High';
    $visionStatus = 'Needs Attention';
    $riskIndicator = 'Red Indicator';
} elseif ($overallEyeHealth < 75) {
    $riskLevel = 'Medium';
    $visionStatus = 'Needs Monitoring';
    $riskIndicator = 'Orange Indicator';
}

// Generate Nutrition Recommendations based on Risk Level
$nutritionRecommendations = [];
if ($riskLevel === 'Low') {
    $nutritionRecommendations = [
        'Continue consuming Vitamin A rich foods (carrots, sweet potatoes)',
        'Include Vitamin C sources (citrus fruits, bell peppers)',
        'Omega-3 foods (fish, walnuts, flaxseed)',
        'Maintain adequate hydration (8-10 glasses of water daily)'
    ];
} elseif ($riskLevel === 'Medium') {
    $nutritionRecommendations = [
        'Increase Vitamin A intake (leafy greens, eggs, liver)',
        'Boost Vitamin C consumption (oranges, strawberries, broccoli)',
        'Add Vitamin E sources (almonds, sunflower seeds)',
        'Consume Omega-3 fatty acids daily',
        'Include Lutein and Zeaxanthin (spinach, kale, corn)',
        'Zinc-rich foods (oysters, beef, pumpkin seeds)',
        'Stay well hydrated throughout the day'
    ];
} else {
    $nutritionRecommendations = [
        'URGENT: Increase Vitamin A intake significantly',
        'High-dose Vitamin C from natural sources',
        'Daily Omega-3 supplements or fatty fish',
        'Antioxidant-rich berries (blueberries, bilberries)',
        'Lutein supplements or dark leafy greens twice daily',
        'Zinc and Copper for retinal health',
        'Avoid processed foods and excessive sugar',
        'Consult a nutritionist for personalized eye health diet'
    ];
}

// Generate Eye Care Instructions based on Risk Level
$eyeCareInstructions = [];
if ($riskLevel === 'Low') {
    $eyeCareInstructions = [
        'Follow the 20-20-20 rule during screen time',
        'Daily eye relaxation exercises',
        'Maintain proper lighting while reading',
        'Avoid prolonged screen use without breaks',
        'Annual eye examination recommended'
    ];
} elseif ($riskLevel === 'Medium') {
    $eyeCareInstructions = [
        'Strictly follow the 20-20-20 rule',
        'Perform eye exercises twice daily',
        'Use blue light filter on devices',
        'Ensure proper lighting in work areas',
        'Limit screen time to 8 hours maximum',
        'Wear UV-protective sunglasses outdoors',
        'Schedule eye examination within 3 months'
    ];
} else {
    $eyeCareInstructions = [
        'PRIORITY: Schedule professional eye examination immediately',
        'Reduce screen time significantly',
        'Perform prescribed eye exercises 3 times daily',
        'Use artificial tears if experiencing dryness',
        'Wear protective eyewear as recommended',
        'Avoid reading in dim light',
        'Take regular breaks every 20 minutes',
        'Monitor any vision changes and report immediately'
    ];
}

// Generate Summary
$summary = '';
if ($riskLevel === 'Low') {
    $summary = "Your eye health assessment shows excellent results. All vision tests and game performance indicate healthy eye function. Continue maintaining your current eye care routine.";
} elseif ($riskLevel === 'Medium') {
    $summary = "Your eye health assessment indicates moderate results. Some areas may benefit from attention. We recommend following the eye care instructions and scheduling a professional examination.";
} else {
    $summary = "Your eye health assessment indicates areas requiring immediate attention. We strongly recommend consulting an eye care specialist for a comprehensive professional examination.";
}

// Build test_results array with keys that ReportActivity expects (right_score, left_score)
$formattedTestResults = [];
foreach ($testResults as $test) {
    $formattedTestResults[] = [
        'test_id' => intval($test['test_id'] ?? 0),
        'test_name' => $test['test_name'] ?? 'Test',
        'right_score' => round(floatval($test['right_eye_score'] ?? 0), 1),
        'left_score' => round(floatval($test['left_eye_score'] ?? 0), 1),
        'average_score' => round((floatval($test['right_eye_score'] ?? 0) + floatval($test['left_eye_score'] ?? 0)) / 2, 1)
    ];
}

// Build game_results array with 'score' key that ReportActivity expects
$formattedGameResults = [];
foreach ($gameResults as $game) {
    $rawScore = floatval($game['latest_score'] ?? 0);
    $normalizedScore = min(100, round($rawScore * 100 / 30, 1));
    $formattedGameResults[] = [
        'game_id' => intval($game['game_id'] ?? 0),
        'game_name' => $game['game_name'] ?? 'Game',
        'score' => $normalizedScore
    ];
}

// Determine eye status labels for assessment
function scoreToStatus($score) {
    if ($score >= 70) return 'Normal';
    if ($score >= 50) return 'Mild Concern';
    if ($score >= 30) return 'Moderate Concern';
    return 'Severe Concern';
}

$rightEyeStatus = scoreToStatus($rightEyeOverall);
$leftEyeStatus = scoreToStatus($leftEyeOverall);

// Determine suggested action
$suggestedAction = '';
if ($riskLevel === 'High') {
    $suggestedAction = 'Immediate consultation with an eye specialist is strongly recommended.';
} elseif ($riskLevel === 'Medium') {
    $suggestedAction = 'Schedule an appointment with an eye specialist within the next few weeks.';
} else {
    $suggestedAction = 'Continue regular eye check-ups and maintain healthy eye care habits.';
}

// Build required nutrients list for assessment
$requiredNutrients = [];
if ($riskLevel === 'High') {
    $requiredNutrients = ['Omega-3 Fatty Acids', 'Lutein', 'Zeaxanthin', 'Vitamin A', 'Selenium', 'Zinc', 'Vitamin E'];
} elseif ($riskLevel === 'Medium') {
    $requiredNutrients = ['Omega-3 Fatty Acids', 'Lutein', 'Zeaxanthin', 'Vitamin E', 'Zinc'];
} else {
    $requiredNutrients = ['Vitamin A', 'Omega-3 Fatty Acids', 'Lutein'];
}

// Save report to database - store rich JSON so get_report_by_id.php can load it
$richRecommendations = json_encode([
    'test_scores' => $formattedTestResults,
    'game_scores' => $formattedGameResults,
    'risk_level' => $riskLevel,
    'right_eye_status' => $rightEyeStatus,
    'left_eye_status' => $leftEyeStatus,
    'suggested_action' => $suggestedAction,
    'required_nutrients' => $requiredNutrients,
    'avg_right_test_score' => round($rightEyeOverall, 1),
    'avg_left_test_score' => round($leftEyeOverall, 1),
    'avg_game_score' => round($gameOverallScore, 1),
    'overall_score' => round($overallEyeHealth, 1),
    'games_played' => $gamesPlayed > 0,
    'nutrition_recommendations' => $nutritionRecommendations,
    'eye_care_instructions' => $eyeCareInstructions
]);

// Always insert new report to maintain history
$stmt = $conn->prepare("INSERT INTO reports (profile_id, overall_score, summary, recommendations) VALUES (?, ?, ?, ?)");
$stmt->bind_param("idss", $profileId, $overallEyeHealth, $summary, $richRecommendations);
$stmt->execute();
$reportId = $conn->insert_id;
$stmt->close();

// Link tests to report
foreach ($testResults as $test) {
    $interpretation = "Right Eye: " . round($test['right_eye_score'] ?? 0, 1) . "% (" . ($test['right_status'] ?? 'N/A') . "), ";
    $interpretation .= "Left Eye: " . round($test['left_eye_score'] ?? 0, 1) . "% (" . ($test['left_status'] ?? 'N/A') . ")";
    
    $stmt = $conn->prepare("INSERT INTO report_tests (report_id, test_id, interpretation) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $reportId, $test['test_id'], $interpretation);
    $stmt->execute();
    $stmt->close();
}

$conn->close();

// Return comprehensive response matching ReportActivity.java expected format
sendResponse(true, 'Report generated successfully', [
    'report_id' => $reportId,
    
    // Profile Summary
    'profile' => [
        'name' => $profile['name'],
        'age' => $profile['age'],
        'prior_right_sight' => $profile['right_eye_power'],
        'prior_left_sight' => $profile['left_eye_power'],
        'right_baseline_percent' => $rightBaseline,
        'left_baseline_percent' => $leftBaseline
    ],
    
    // Test Results (formatted with right_score/left_score keys)
    'test_results' => $formattedTestResults,
    
    // Game Results (formatted with score key)
    'game_results' => $formattedGameResults,
    
    // Scores object (ReportActivity reads: scores.avg_right_test_score, scores.games_played, etc.)
    'scores' => [
        'avg_right_test_score' => round($rightEyeOverall, 1),
        'avg_left_test_score' => round($leftEyeOverall, 1),
        'avg_game_score' => round($gameOverallScore, 1),
        'games_played' => $gamesPlayed > 0,
        'overall_score' => round($overallEyeHealth, 1)
    ],
    
    // Assessment object (ReportActivity reads: assessment.risk_level, assessment.required_nutrients, etc.)
    'assessment' => [
        'risk_level' => $riskLevel,
        'vision_status' => $visionStatus,
        'risk_indicator' => $riskIndicator,
        'estimated_right_eye_status' => $rightEyeStatus,
        'estimated_left_eye_status' => $leftEyeStatus,
        'suggested_action' => $suggestedAction,
        'required_nutrients' => $requiredNutrients
    ],
    
    // Detailed recommendations (for reference)
    'nutrition_recommendations' => $nutritionRecommendations,
    'eye_care_instructions' => $eyeCareInstructions,
    
    // Summary
    'summary' => $summary
]);
?>

