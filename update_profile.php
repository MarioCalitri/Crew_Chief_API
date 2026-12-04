<?php
require_once("cors.php");
session_start();
require_once("database.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$user_id      = $_SESSION['user_id'] ?? 1;
$profileID    = filter_input(INPUT_POST, 'profileID', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'profile_id', FILTER_VALIDATE_INT);
$firstName    = trim($_POST['firstName'] ?? '');
$lastName     = trim($_POST['lastName'] ?? '');
$teamName     = trim($_POST['teamName'] ?? '');
$emailAddress = trim($_POST['emailAddress'] ?? '');
$carType      = trim($_POST['carType'] ?? '');

if (!$profileID || $firstName === '' || $lastName === '') {
    http_response_code(400);
    echo json_encode(['error' => 'profileID, firstName, and lastName are required.']);
    exit();
}

// Verify profile exists and belongs to the active user, and grab current imageName
$checkStmt = $db->prepare('SELECT imageName FROM profiles WHERE profileID = :profileID AND user_id = :user_id');
$checkStmt->bindValue(':profileID', $profileID, PDO::PARAM_INT);
$checkStmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$checkStmt->execute();
$existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
$checkStmt->closeCursor();

if (!$existing) {
    http_response_code(404);
    echo json_encode(['error' => 'Profile not found.']);
    exit();
}

$imageName = $existing['imageName'] ?? '';

// Handle optional image upload ('profileImage' from Angular form, or 'image' fallback)
$uploadedFile = $_FILES['profileImage'] ?? ($_FILES['image'] ?? null);

if ($uploadedFile && $uploadedFile['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../crew-chief/images/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0777, true)) {
        http_response_code(500);
        echo json_encode(['error' => 'Unable to create upload directory.']);
        exit();
    }

    $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($ext, $allowed, true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid image format.']);
        exit();
    }

    $newImageName = uniqid('driver_', true) . '.' . $ext;
    $targetPath = $uploadDir . $newImageName;

    if (!move_uploaded_file($uploadedFile['tmp_name'], $targetPath)) {
        $lastErr = error_get_last()['message'] ?? 'Unknown move_uploaded_file error';
        http_response_code(500);
        echo json_encode([
            'error' => 'Failed to save uploaded image.',
            'detail' => $lastErr,
            'targetPath' => $targetPath
        ]);
        exit();
    }

    if ($imageName !== '' && file_exists($uploadDir . $imageName)) {
        @unlink($uploadDir . $imageName);
    }

    $imageName = $newImageName;
}

try {
    $query = 'UPDATE profiles
              SET firstName = :firstName,
                  lastName = :lastName,
                  teamName = :teamName,
                  emailAddress = :emailAddress,
                  carType = :carType,
                  imageName = :imageName
              WHERE profileID = :profileID AND user_id = :user_id';

    $statement = $db->prepare($query);
    $statement->bindValue(':firstName', $firstName);
    $statement->bindValue(':lastName', $lastName);
    $statement->bindValue(':teamName', $teamName);
    $statement->bindValue(':emailAddress', $emailAddress);
    $statement->bindValue(':carType', $carType);
    $statement->bindValue(':imageName', $imageName);
    $statement->bindValue(':profileID', $profileID, PDO::PARAM_INT);
    $statement->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $statement->execute();
    $statement->closeCursor();

    echo json_encode([
        'message'      => 'Profile updated successfully.',
        'profileID'    => (int)$profileID,
        'user_id'      => (int)$user_id,
        'firstName'    => $firstName,
        'lastName'     => $lastName,
        'teamName'     => $teamName,
        'emailAddress' => $emailAddress,
        'carType'      => $carType,
        'imageName'    => $imageName
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}