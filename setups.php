<?php
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/database.php'; // Defines $db (PDO)

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            if (isset($_GET['id'])) {
                $stmt = $db->prepare("
                    SELECT s.*, e.eventName, e.trackName, e.eventDate
                    FROM setups s
                    LEFT JOIN race_events e ON s.eventID = e.eventID
                    WHERE s.setupID = :id
                ");
                $stmt->execute([':id' => (int)$_GET['id']]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Setup not found']);
                    exit();
                }

                echo json_encode(formatSetupRow($row));
            } else {
                $stmt = $db->query("
                    SELECT s.*, e.eventName, e.trackName, e.eventDate
                    FROM setups s
                    LEFT JOIN race_events e ON s.eventID = e.eventID
                    ORDER BY e.eventDate DESC, s.setupID DESC
                ");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(array_map('formatSetupRow', $rows));
            }
            break;

        case 'POST':
            $data = json_decode(file_get_contents("php://input"), true);

            if (!is_array($data)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid JSON payload']);
                exit();
            }

            $sql = "INSERT INTO setups (
                eventID,
                tireSizeLF, tireSizeRF, tireSizeLR, tireSizeRR,
                tirePressureLF, tirePressureRF, tirePressureLR, tirePressureRR,
                frontStagger, rearStagger,
                crossWeight, totalWeight,
                notes, user_id
            ) VALUES (
                :eventID,
                :tireSizeLF, :tireSizeRF, :tireSizeLR, :tireSizeRR,
                :tirePressureLF, :tirePressureRF, :tirePressureLR, :tirePressureRR,
                :frontStagger, :rearStagger,
                :crossWeight, :totalWeight,
                :notes, :user_id
            )";

            $stmt = $db->prepare($sql);
            $stmt->execute(bindSetupParams($data, $db));

            http_response_code(201);
            echo json_encode([
                'id' => (int)$db->lastInsertId(),
                'setupID' => (int)$db->lastInsertId(),
                'message' => 'Setup created'
            ]);
            break;

        case 'PUT':
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            $data = json_decode(file_get_contents("php://input"), true);

            if ($id <= 0 || !is_array($data)) {
                http_response_code(400);
                echo json_encode(['error' => 'Valid setup ID and JSON payload are required']);
                exit();
            }

            $params = bindSetupParams($data, $db);
            $params[':setupID'] = $id;

            $sql = "UPDATE setups SET
                eventID = :eventID,
                tireSizeLF = :tireSizeLF,
                tireSizeRF = :tireSizeRF,
                tireSizeLR = :tireSizeLR,
                tireSizeRR = :tireSizeRR,
                tirePressureLF = :tirePressureLF,
                tirePressureRF = :tirePressureRF,
                tirePressureLR = :tirePressureLR,
                tirePressureRR = :tirePressureRR,
                frontStagger = :frontStagger,
                rearStagger = :rearStagger,
                crossWeight = :crossWeight,
                totalWeight = :totalWeight,
                notes = :notes,
                user_id = :user_id
            WHERE setupID = :setupID";

            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            echo json_encode(['message' => 'Setup updated']);
            break;

        case 'DELETE':
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            if ($id <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Valid setup ID is required']);
                exit();
            }

            $stmt = $db->prepare("DELETE FROM setups WHERE setupID = :id");
            $stmt->execute([':id' => $id]);

            echo json_encode(['message' => 'Setup deleted']);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error', 'details' => $e->getMessage()]);
}

function resolveEventId(array $data, PDO $db): int {
    $eventId = (int)($data['eventID'] ?? 0);
    if ($eventId > 0) {
        return $eventId;
    }

    $eventName = trim((string)($data['eventName'] ?? ''));
    if ($eventName !== '') {
        $stmt = $db->prepare("SELECT eventID FROM race_events WHERE eventName = :name LIMIT 1");
        $stmt->execute([':name' => $eventName]);
        $foundId = $stmt->fetchColumn();
        if ($foundId !== false) {
            return (int)$foundId;
        }
    }

    $fallbackId = $db->query("SELECT eventID FROM race_events ORDER BY eventID ASC LIMIT 1")->fetchColumn();
    return $fallbackId !== false ? (int)$fallbackId : 0;
}

function formatSetupRow(array $row): array {
    return [
        'id' => (int)$row['setupID'],
        'setupID' => (int)$row['setupID'],
        'eventID' => (int)($row['eventID'] ?? 0),
        'eventName' => $row['eventName'] ?? '',
        'trackName' => $row['trackName'] ?? '',
        'eventDate' => $row['eventDate'] ?? '',
        'tireSizes' => [
            'lf' => (float)($row['tireSizeLF'] ?? 0),
            'rf' => (float)($row['tireSizeRF'] ?? 0),
            'lr' => (float)($row['tireSizeLR'] ?? 0),
            'rr' => (float)($row['tireSizeRR'] ?? 0),
        ],
        'pressures' => [
            'lf' => (float)($row['tirePressureLF'] ?? 0),
            'rf' => (float)($row['tirePressureRF'] ?? 0),
            'lr' => (float)($row['tirePressureLR'] ?? 0),
            'rr' => (float)($row['tirePressureRR'] ?? 0),
        ],
        'frontStagger' => (float)($row['frontStagger'] ?? 0),
        'rearStagger' => (float)($row['rearStagger'] ?? 0),
        'weightLF' => (float)($row['weightLF'] ?? 0),
        'weightRF' => (float)($row['weightRF'] ?? 0),
        'weightLR' => (float)($row['weightLR'] ?? 0),
        'weightRR' => (float)($row['weightRR'] ?? 0),
        'leftWeight' => (float)($row['leftWeight'] ?? 0),
        'gearRatio' => $row['gearRatio'] ?? '',
        'notes' => $row['notes'] ?? '',
        'crossWtPercent' => (float)($row['crossWeight'] ?? 0),
        'totalWtLbs' => (float)($row['totalWeight'] ?? 0),
        'notes' => $row['notes'] ?? '',
    ];
}

function bindSetupParams(array $data, PDO $db): array {
    $tires = $data['tireSizes'] ?? [];
    $pressures = $data['pressures'] ?? [];
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    return [
        ':eventID' => resolveEventId($data, $db),
        ':tireSizeLF' => (string)($tires['lf'] ?? '0'),
        ':tireSizeRF' => (string)($tires['rf'] ?? '0'),
        ':tireSizeLR' => (string)($tires['lr'] ?? '0'),
        ':tireSizeRR' => (string)($tires['rr'] ?? '0'),
        ':tirePressureLF' => (float)($pressures['lf'] ?? 0),
        ':tirePressureRF' => (float)($pressures['rf'] ?? 0),
        ':tirePressureLR' => (float)($pressures['lr'] ?? 0),
        ':tirePressureRR' => (float)($pressures['rr'] ?? 0),
        ':frontStagger' => (float)($data['frontStagger'] ?? 0),
        ':rearStagger' => (float)($data['rearStagger'] ?? 0),
        ':crossWeight' => (float)($data['crossWtPercent'] ?? 0),
        ':totalWeight' => (float)($data['totalWtLbs'] ?? 0),
        ':notes' => trim((string)($data['notes'] ?? '')),
        ':user_id' => $userId,
    ];
}