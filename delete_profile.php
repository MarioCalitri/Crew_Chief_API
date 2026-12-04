<?php
require_once("cors.php");
session_start();
require_once("database.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$user_id   = $_SESSION['user_id'] ?? 1;
$input     = json_decode(file_get_contents('php://input'), true);
$profileID = filter_var($input['profileID'] ?? ($_POST['profileID'] ?? null), FILTER_VALIDATE_INT);

if (!$profileID) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid profileID is required.']);
    exit();
}

try {
    // Clean up image file if one exists
    $imgStmt = $db->prepare('SELECT imageName FROM profiles WHERE profileID = :profileID AND user_id = :user_id');
    $imgStmt->bindValue(':profileID', $profileID, PDO::PARAM_INT);
    $imgStmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $imgStmt->execute();
    $row = $imgStmt->fetch(PDO::FETCH_ASSOC);
    $imgStmt->closeCursor();

    $query = 'DELETE FROM profiles WHERE profileID = :profileID AND user_id = :user_id';
    $statement = $db->prepare($query);
    $statement->bindValue(':profileID', $profileID, PDO::PARAM_INT);
    $statement->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $statement->execute();
    $deletedCount = $statement->rowCount();
    $statement->closeCursor();

    if ($deletedCount === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Profile not found or already deleted.']);
        exit();
    }

    if (!empty($row['imageName'])) {
        $filePath = __DIR__ . '/../crew-chief/images/' . $row['imageName'];
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    echo json_encode(['message' => 'Profile deleted successfully.', 'profileID' => (int)$profileID]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}