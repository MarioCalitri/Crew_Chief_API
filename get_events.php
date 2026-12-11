<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

$profileID = isset($_GET['profileID']) && (int)$_GET['profileID'] > 0 ? (int)$_GET['profileID'] : null;

try {
    $sql = 'SELECT eventID, user_id, profileID, eventName, trackName, eventDate, notes
            FROM race_events';
    if ($profileID !== null) {
        $sql .= ' WHERE profileID = :profileID';
    }
    $sql .= ' ORDER BY eventDate DESC, eventID DESC';

    $statement = $db->prepare($sql);
    if ($profileID !== null) {
        $statement->bindValue(':profileID', $profileID, PDO::PARAM_INT);
    }
    $statement->execute();
    $events = $statement->fetchAll(PDO::FETCH_ASSOC);
    $statement->closeCursor();

    echo json_encode($events);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}