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
$firstName    = trim($_POST['firstName'] ?? '');
$lastName     = trim($_POST['lastName'] ?? '');
$teamName     = trim($_POST['teamName'] ?? '');
$emailAddress = trim($_POST['emailAddress'] ?? '');
$carType      = trim($_POST['carType'] ?? '');
$imageName    = '';

if ($firstName === '' || $lastName === '') {
    http_response_code(400);
    echo json_encode(['error' => 'First name and last name are required.']);
    exit();
}

// Handle optional image upload
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../crew-chief/images/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    if (!in_array($ext, $allowed, true)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid image format.']);
        exit();
    }

    $uniqueBase = uniqid('driver_', true);
    $imageName = $uniqueBase . '.' . $ext;
    $targetPath = $uploadDir . $imageName;

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save uploaded image.']);
        exit();
    }
}

try {
    $query = 'INSERT INTO profiles (user_id, firstName, lastName, teamName, emailAddress, carType, imageName)
              VALUES (:user_id, :firstName, :lastName, :teamName, :emailAddress, :carType, :imageName)';

    $statement = $db->prepare($query);
    $statement->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $statement->bindValue(':firstName', $firstName);
    $statement->bindValue(':lastName', $lastName);
    $statement->bindValue(':teamName', $teamName);
    $statement->bindValue(':emailAddress', $emailAddress);
    $statement->bindValue(':carType', $carType);
    $statement->bindValue(':imageName', $imageName);
    $statement->execute();

    $newId = $db->lastInsertId();
    $statement->closeCursor();

    http_response_code(201);
    echo json_encode([
        'message'      => 'Profile created successfully.',
        'profileID'    => (int)$newId,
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