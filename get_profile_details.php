<?php
require_once("cors.php");
session_start();
require_once("database.php");

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$user_id   = $_SESSION['user_id'] ?? 1;
$profileID = filter_input(INPUT_GET, 'profile_id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'profileID', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$profileID) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid profile_id is required.']);
    exit();
}

try {
    $query = 'SELECT profileID, user_id, firstName, lastName, teamName, emailAddress, carType, imageName
              FROM profiles
              WHERE profileID = :profileID AND user_id = :user_id';
    $statement = $db->prepare($query);
    $statement->bindValue(':profileID', $profileID, PDO::PARAM_INT);
    $statement->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $statement->execute();
    $profile = $statement->fetch(PDO::FETCH_ASSOC);
    $statement->closeCursor();

    if (!$profile) {
        http_response_code(404);
        echo json_encode(['error' => 'Profile not found.']);
        exit();
    }

    $profile['profileID'] = (int)$profile['profileID'];
    $profile['user_id'] = (int)$profile['user_id'];

    echo json_encode($profile);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}