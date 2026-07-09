<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/response.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function readJsonInput(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $stmt = $pdo->query('SELECT s.id, s.class_id, s.section_name AS name, NULL AS room_no, s.strength AS capacity, c.class_name AS class_name, s.created_at FROM sections s JOIN classes c ON c.id = s.class_id ORDER BY c.id ASC, s.section_name ASC');
        jsonResponse(200, true, 'Sections fetched successfully.', $stmt->fetchAll());
    }

    if ($method === 'POST') {
        $payload = readJsonInput();
        $classId = (int) ($payload['class_id'] ?? 0);
        $name = trim((string) ($payload['name'] ?? ''));
        $description = trim((string) ($payload['room_no'] ?? ''));
        $capacity = $payload['capacity'] ?? null;

        if ($classId <= 0 || $name === '') {
            jsonResponse(422, false, 'Class and section name are required.');
        }

        $stmt = $pdo->prepare('INSERT INTO sections (class_id, section_name, description, strength) VALUES (:class_id, :name, :description, :capacity)');
        $stmt->execute([
            'class_id' => $classId,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'capacity' => $capacity !== null && $capacity !== '' ? (int) $capacity : null,
        ]);

        jsonResponse(201, true, 'Section created successfully.', ['id' => (int) $pdo->lastInsertId()]);
    }

    if ($method === 'PUT') {
        $payload = readJsonInput();
        $id = (int) ($payload['id'] ?? 0);
        $classId = (int) ($payload['class_id'] ?? 0);
        $name = trim((string) ($payload['name'] ?? ''));
        $description = trim((string) ($payload['room_no'] ?? ''));
        $capacity = $payload['capacity'] ?? null;

        if ($id <= 0 || $classId <= 0 || $name === '') {
            jsonResponse(422, false, 'Valid id, class, and section name are required.');
        }

        $stmt = $pdo->prepare('UPDATE sections SET class_id = :class_id, section_name = :name, description = :description, strength = :capacity WHERE id = :id');
        $stmt->execute([
            'id' => $id,
            'class_id' => $classId,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'capacity' => $capacity !== null && $capacity !== '' ? (int) $capacity : null,
        ]);

        jsonResponse(200, true, 'Section updated successfully.');
    }

    if ($method === 'DELETE') {
        $payload = readJsonInput();
        $id = (int) ($payload['id'] ?? 0);

        if ($id <= 0) {
            jsonResponse(422, false, 'Valid section id is required.');
        }

        $stmt = $pdo->prepare('DELETE FROM sections WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 0) {
            jsonResponse(404, false, 'Section not found.');
        }

        jsonResponse(200, true, 'Section deleted successfully.');
    }

    jsonResponse(405, false, 'Method not allowed.');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        jsonResponse(409, false, 'Operation failed due to related records or duplicate value: ' . $e->getMessage());
    }
    jsonResponse(500, false, 'Database error: ' . $e->getMessage());
} catch (Throwable $e) {
    jsonResponse(500, false, 'Unexpected error: ' . $e->getMessage());
}
