<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$user_id   = isset($input['user_id']) ? (int)$input['user_id'] : 1;
$eventName = trim($input['eventName'] ?? '');
$trackName = trim($input['trackName'] ?? '');
$eventDate = trim($input['eventDate'] ?? '');
$notes     = trim($input['notes'] ?? '');

if ($eventName === '' || $trackName === '' || $eventDate === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Event name, track name, and event date are required.']);
    exit();
}

try {
    $query = 'INSERT INTO race_events (user_id, eventName, trackName, eventDate, notes)
              VALUES (:user_id, :eventName, :trackName, :eventDate, :notes)';
    $statement = $db->prepare($query);
    $statement->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $statement->bindValue(':eventName', $eventName);
    $statement->bindValue(':trackName', $trackName);
    $statement->bindValue(':eventDate', $eventDate);
    $statement->bindValue(':notes', $notes);
    $statement->execute();

    $newId = (int)$db->lastInsertId();
    $statement->closeCursor();

    http_response_code(201);
    echo json_encode([
        'message' => 'Race event created',
        'event' => [
            'eventID'   => $newId,
            'user_id'   => $user_id,
            'eventName' => $eventName,
            'trackName' => $trackName,
            'eventDate' => $eventDate,
            'notes'     => $notes
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}