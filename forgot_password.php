<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$email = isset($data['email']) ? trim($data['email']) : '';

// Validate email
if (empty($email)) {
    sendResponse(false, 'Email is required');
}

if (!isValidEmail($email)) {
    sendResponse(false, 'Please enter a valid email address');
}

// Connect to database
$conn = getConnection();

// Check if user exists
$stmt = $conn->prepare("SELECT user_id, full_name FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(false, 'No account found with this email');
}

$user = $result->fetch_assoc();

// Generate OTP
$otp = generateOTP();
$expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

// Store OTP
$stmt = $conn->prepare("INSERT INTO verification_codes (user_id, code, expiry, type) VALUES (?, ?, ?, 'password_reset') ON DUPLICATE KEY UPDATE code = ?, expiry = ?");
$stmt->bind_param("issss", $user['user_id'], $otp, $expiry, $otp, $expiry);
$stmt->execute();

// Send password reset email
$emailBody = "
<html>
<body style='font-family: Arial, sans-serif;'>
    <h2>Password Reset Request</h2>
    <p>Hi " . $user['full_name'] . ",</p>
    <p>We received a request to reset your password. Your verification code is:</p>
    <h1 style='color: #3B82F6; letter-spacing: 5px;'>$otp</h1>
    <p>This code will expire in 10 minutes.</p>
    <p>If you didn't request a password reset, please ignore this email or contact support if you have concerns.</p>
    <br>
    <p>Best regards,</p>
    <p>The OptoVision Team</p>
</body>
</html>
";

$emailSent = sendEmail($email, 'Reset Your OptoVision Password', $emailBody);

$stmt->close();
$conn->close();

if ($emailSent) {
    sendResponse(true, 'Password reset code sent to your email', [
        'email' => $email,
        'user_id' => $user['user_id']
    ]);
} else {
    // TEMPORARY: Include OTP in response for testing (remove in production!)
    sendResponse(true, 'Reset code generated. Check app for code.', [
        'email' => $email,
        'user_id' => $user['user_id'],
        'otp' => $otp  // TEMPORARY FOR TESTING
    ]);
}
?>
