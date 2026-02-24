<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$fullName = isset($data['full_name']) ? trim($data['full_name']) : '';
$email = isset($data['email']) ? trim($data['email']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$password = isset($data['password']) ? $data['password'] : '';
$confirmPassword = isset($data['confirm_password']) ? $data['confirm_password'] : '';

// Validate inputs
if (empty($fullName) || empty($email) || empty($password)) {
    sendResponse(false, 'Full name, email, and password are required');
}

if (!isValidEmail($email)) {
    sendResponse(false, 'Please enter a valid email address');
}

if (strlen($password) < 6) {
    sendResponse(false, 'Password must be at least 6 characters');
}

if ($password !== $confirmPassword) {
    sendResponse(false, 'Passwords do not match');
}

// Connect to database
$conn = getConnection();

// Check if email already exists
$stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    sendResponse(false, 'Email already registered');
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Generate verification OTP
$otp = generateOTP();

// Insert user (unverified)
$stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, is_verified) VALUES (?, ?, ?, 0)");
$stmt->bind_param("sss", $fullName, $email, $passwordHash);

if (!$stmt->execute()) {
    sendResponse(false, 'Registration failed. Please try again.');
}

$userId = $conn->insert_id;

// Store OTP in session/cache (temporary table or memory)
// For simplicity, we'll use a verification_codes table
$expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
$stmt = $conn->prepare("INSERT INTO verification_codes (user_id, code, expiry) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE code = ?, expiry = ?");
$stmt->bind_param("issss", $userId, $otp, $expiry, $otp, $expiry);
$stmt->execute();

// Send verification email
$emailBody = "
<html>
<body style='font-family: Arial, sans-serif;'>
    <h2>Welcome to OptoVision!</h2>
    <p>Hi $fullName,</p>
    <p>Your verification code is:</p>
    <h1 style='color: #3B82F6; letter-spacing: 5px;'>$otp</h1>
    <p>This code will expire in 10 minutes.</p>
    <p>If you didn't create an account, please ignore this email.</p>
</body>
</html>
";

sendEmail($email, 'Verify Your OptoVision Account', $emailBody);

$stmt->close();
$conn->close();

sendResponse(true, 'Registration successful. Please verify your email.', [
    'user_id' => $userId,
    'email' => $email
]);
?>
