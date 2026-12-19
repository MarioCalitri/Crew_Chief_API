<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/database.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'DELETE') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$eventId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($eventId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Valid event id is required']);
    exit();
}

try {
    $query = 'DELETE FROM race_events WHERE eventID = :eventID';
    $statement = $db->prepare($query);
    $statement->bindValue(':eventID', $eventId, PDO::PARAM_INT);
    $statement->execute();

    if ($statement->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Race event not found']);
        exit();
    }

    echo json_encode(['deleted' => true, 'eventID' => $eventId]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to delete race event']);
}