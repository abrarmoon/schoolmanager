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
        $stmt = $pdo->query('SELECT id, class_name AS name, NULL AS numeric_level, description, created_at FROM classes ORDER BY id ASC');
        jsonResponse(200, true, 'Classes fetched successfully.', $stmt->fetchAll());
    }

    if ($method === 'POST') {
        $payload = readJsonInput();
        $name = trim((string) ($payload['name'] ?? ''));
        $numericLevel = $payload['numeric_level'] ?? null;
        $description = trim((string) ($payload['description'] ?? ''));

        if ($name === '') {
            jsonResponse(422, false, 'Class name is required.');
        }

        $stmt = $pdo->prepare('INSERT INTO classes (class_name, description) VALUES (:name, :description)');
        $stmt->execute([
            'name' => $name,
            'description' => $description !== '' ? $description : null,
        ]);

        jsonResponse(201, true, 'Class created successfully.', ['id' => (int) $pdo->lastInsertId()]);
    }

    if ($method === 'PUT') {
        $payload = readJsonInput();
        $id = (int) ($payload['id'] ?? 0);
        $name = trim((string) ($payload['name'] ?? ''));
        $numericLevel = $payload['numeric_level'] ?? null;
        $description = trim((string) ($payload['description'] ?? ''));

        if ($id <= 0 || $name === '') {
            jsonResponse(422, false, 'Valid id and class name are required.');
        }

        $stmt = $pdo->prepare('UPDATE classes SET class_name = :name, description = :description WHERE id = :id');
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
        ]);

        jsonResponse(200, true, 'Class updated successfully.');
    }

    if ($method === 'DELETE') {
        $payload = readJsonInput();
        $id = (int) ($payload['id'] ?? 0);

        if ($id <= 0) {
            jsonResponse(422, false, 'Valid class id is required.');
        }

        $stmt = $pdo->prepare('DELETE FROM classes WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 0) {
            jsonResponse(404, false, 'Class not found.');
        }

        jsonResponse(200, true, 'Class deleted successfully.');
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
