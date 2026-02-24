<?php
require_once 'config.php';

// Get POST data
$data = getPostData();

if (!$data) {
    sendResponse(false, 'Invalid request data');
}

$profileId = isset($data['profile_id']) ? intval($data['profile_id']) : 0;
$name = isset($data['name']) ? trim($data['name']) : '';
$email = isset($data['email']) ? trim($data['email']) : '';
$phone = isset($data['phone']) ? trim($data['phone']) : '';
$age = isset($data['age']) ? intval($data['age']) : 0;
$gender = isset($data['gender']) ? trim($data['gender']) : '';
$dateOfBirth = isset($data['date_of_birth']) ? trim($data['date_of_birth']) : null;
$streetAddress = isset($data['street_address']) ? trim($data['street_address']) : null;
$city = isset($data['city']) ? trim($data['city']) : null;
$country = isset($data['country']) ? trim($data['country']) : null;

// Validate inputs
if ($profileId <= 0) {
    sendResponse(false, 'Invalid profile ID');
}

if (empty($name)) {
    sendResponse(false, 'Name is required');
}

// Validate email if provided
if (!empty($email) && !isValidEmail($email)) {
    sendResponse(false, 'Invalid email format');
}

// Connect to database
$conn = getConnection();

// Check if profile exists
$stmt = $conn->prepare("SELECT user_id FROM profiles WHERE profile_id = ?");
$stmt->bind_param("i", $profileId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    sendResponse(false, 'Profile not found');
}

$profile = $result->fetch_assoc();
$userId = $profile['user_id'];
$stmt->close();

// Check what columns exist in the profiles table
$columnsResult = $conn->query("SHOW COLUMNS FROM profiles");
$existingColumns = [];
while ($row = $columnsResult->fetch_assoc()) {
    $existingColumns[] = $row['Field'];
}

// Build dynamic update query based on existing columns
$updateFields = ['name = ?', 'age = ?', 'gender = ?'];
$types = 'sis';
$values = [$name, $age, $gender];

// Add optional fields if columns exist
if (in_array('email', $existingColumns)) {
    $updateFields[] = 'email = ?';
    $types .= 's';
    $values[] = $email;
}

if (in_array('phone', $existingColumns)) {
    $updateFields[] = 'phone = ?';
    $types .= 's';
    $values[] = $phone;
}

if (in_array('date_of_birth', $existingColumns)) {
    $updateFields[] = 'date_of_birth = ?';
    $types .= 's';
    $values[] = $dateOfBirth;
}

if (in_array('street_address', $existingColumns)) {
    $updateFields[] = 'street_address = ?';
    $types .= 's';
    $values[] = $streetAddress;
}

if (in_array('city', $existingColumns)) {
    $updateFields[] = 'city = ?';
    $types .= 's';
    $values[] = $city;
}

if (in_array('country', $existingColumns)) {
    $updateFields[] = 'country = ?';
    $types .= 's';
    $values[] = $country;
}

// Add profile_id to values
$values[] = $profileId;
$types .= 'i';

// Build and execute query
$sql = "UPDATE profiles SET " . implode(', ', $updateFields) . " WHERE profile_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$values);

if ($stmt->execute()) {
    // Get updated profile
    $stmt2 = $conn->prepare("SELECT * FROM profiles WHERE profile_id = ?");
    $stmt2->bind_param("i", $profileId);
    $stmt2->execute();
    $updatedProfile = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
    
    sendResponse(true, 'Profile updated successfully', $updatedProfile);
} else {
    sendResponse(false, 'Failed to update profile: ' . $conn->error);
}

$stmt->close();
$conn->close();
?>
