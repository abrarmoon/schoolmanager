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

function columnExists(PDO $pdo, string $table, string $column): bool
{
    static $cache = [];

    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name');
    $stmt->execute([
        'table_name' => $table,
        'column_name' => $column,
    ]);

    $cache[$key] = (int) $stmt->fetchColumn() > 0;
    return $cache[$key];
}

function normalizeGender(?string $value): ?string
{
    $raw = strtolower(trim((string) $value));
    if ($raw === '') {
        return null;
    }

    if ($raw === 'male') {
        return 'Male';
    }

    if ($raw === 'female') {
        return 'Female';
    }

    if ($raw === 'other') {
        return 'Other';
    }

    return null;
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $id = (int) ($_GET['id'] ?? 0);
        $search = trim((string) ($_GET['search'] ?? ''));
        $classId = (int) ($_GET['class_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);
        $hasPageParam = array_key_exists('page', $_GET);
        $page = $hasPageParam ? max(1, (int) $_GET['page']) : 1;

        $perPage = (int) ($_GET['per_page'] ?? 0);
        if ($perPage <= 0) {
            $perPage = (int) ($_GET['limit'] ?? 20);
        }

        if (!in_array($perPage, [10, 20], true)) {
            $perPage = 20;
        }

        $offsetInput = (int) ($_GET['offset'] ?? -1);
        if (!$hasPageParam && $offsetInput >= 0) {
            $page = (int) floor($offsetInput / $perPage) + 1;
        }

        $hasPhoneColumn = columnExists($pdo, 'students', 'phone');
        $hasBloodGroupColumn = columnExists($pdo, 'students', 'blood_group');
        $hasGuardianOccupationColumn = columnExists($pdo, 'students', 'guardian_occupation');

        $phoneSelect = $hasPhoneColumn ? 's.phone AS phone' : 's.parent_phone AS phone';
        $bloodGroupSelect = $hasBloodGroupColumn ? 's.blood_group AS blood_group' : 'NULL AS blood_group';
        $guardianOccupationSelect = $hasGuardianOccupationColumn ? 's.guardian_occupation AS guardian_occupation' : 'NULL AS guardian_occupation';

                $selectSql = "
            SELECT
              s.id,
              s.admission_number AS admission_no,
              s.roll_number AS roll_no,
              s.first_name,
              s.last_name,
              {$phoneSelect},
              s.gender,
              s.date_of_birth,
              {$bloodGroupSelect},
              s.parent_name AS guardian_name,
              s.parent_phone AS guardian_phone,
              s.parent_email AS guardian_email,
              {$guardianOccupationSelect},
              s.address,
              s.created_at,
              s.class_id,
              s.section_id,
              c.class_name AS class_name,
              sec.section_name AS section_name
            FROM students s
            LEFT JOIN classes c ON c.id = s.class_id
            LEFT JOIN sections sec ON sec.id = s.section_id
            WHERE 1=1
        ";

        $countSql = 'SELECT COUNT(*) FROM students s WHERE 1=1';

        $params = [];

        if ($id > 0) {
            $selectSql .= ' AND s.id = :id';
            $countSql .= ' AND s.id = :id';
            $params['id'] = $id;
        }

        if ($search !== '') {
            $searchClause = " AND (
                s.first_name LIKE :search_first_name
                OR s.last_name LIKE :search_last_name
                OR s.admission_number LIKE :search_admission
                OR s.parent_name LIKE :search_parent_name
                OR s.parent_phone LIKE :search_parent_phone
            )";

            $selectSql .= $searchClause;
            $countSql .= $searchClause;
            $like = '%' . $search . '%';
            $params['search_first_name'] = $like;
            $params['search_last_name'] = $like;
            $params['search_admission'] = $like;
            $params['search_parent_name'] = $like;
            $params['search_parent_phone'] = $like;
        }

        if ($classId > 0) {
            $selectSql .= ' AND s.class_id = :class_id';
            $countSql .= ' AND s.class_id = :class_id';
            $params['class_id'] = $classId;
        }

        if ($sectionId > 0) {
            $selectSql .= ' AND s.section_id = :section_id';
            $countSql .= ' AND s.section_id = :section_id';
            $params['section_id'] = $sectionId;
        }

        if ($id > 0) {
            $selectSql .= ' ORDER BY s.id DESC LIMIT 1';
            $stmt = $pdo->prepare($selectSql);

            foreach ($params as $key => $value) {
                $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue(':' . $key, $value, $paramType);
            }

            $stmt->execute();
            $rows = $stmt->fetchAll();
            jsonResponse(200, true, 'Student fetched successfully.', $rows[0] ?? null);
        }

        $countStmt = $pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $countStmt->bindValue(':' . $key, $value, $paramType);
        }
        $countStmt->execute();
        $totalRows = (int) ($countStmt->fetchColumn() ?: 0);

        $totalPages = max(1, (int) ceil($totalRows / $perPage));
        $page = min($page, $totalPages);
        $offset = $offsetInput >= 0 ? $offsetInput : ($page - 1) * $perPage;

        $selectSql .= ' ORDER BY s.id DESC LIMIT :limit OFFSET :offset';
        $stmt = $pdo->prepare($selectSql);

        foreach ($params as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue(':' . $key, $value, $paramType);
        }

        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        jsonResponse(200, true, 'Students fetched successfully.', [
            'students' => $rows,
            'total_pages' => $totalPages,
            'rows' => $rows,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total_rows' => $totalRows,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages,
            ],
        ]);
    }

    if ($method === 'POST') {
        $payload = readJsonInput();

        $required = [
            'admission_no',
            'first_name',
            'class_id',
            'section_id',
            'guardian_name',
            'guardian_phone',
        ];

        foreach ($required as $field) {
            $value = $payload[$field] ?? null;
            if ($value === null || trim((string) $value) === '') {
                jsonResponse(422, false, 'Missing required field: ' . $field);
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO students (
                admission_number,
                roll_number,
                first_name,
                last_name,
                date_of_birth,
                gender,
                address,
                class_id,
                section_id,
                parent_name,
                parent_phone,
                parent_email,
                admission_date
            ) VALUES (
                :admission_no,
                :roll_no,
                :first_name,
                :last_name,
                :date_of_birth,
                :gender,
                :address,
                :class_id,
                :section_id,
                :guardian_name,
                :guardian_phone,
                :guardian_email,
                :admission_date
            )'
        );

        $stmt->execute([
            'admission_no' => trim((string) $payload['admission_no']),
            'roll_no' => trim((string) ($payload['roll_no'] ?? '')) ?: null,
            'first_name' => trim((string) $payload['first_name']),
            'last_name' => trim((string) ($payload['last_name'] ?? '')) ?: null,
            'date_of_birth' => trim((string) ($payload['date_of_birth'] ?? '')) ?: null,
            'gender' => trim((string) ($payload['gender'] ?? '')) ?: null,
            'address' => trim((string) ($payload['address'] ?? '')) ?: null,
            'class_id' => (int) $payload['class_id'],
            'section_id' => (int) $payload['section_id'],
            'guardian_name' => trim((string) $payload['guardian_name']),
            'guardian_phone' => trim((string) $payload['guardian_phone']),
            'guardian_email' => trim((string) ($payload['guardian_email'] ?? '')) ?: null,
            'admission_date' => date('Y-m-d'),
        ]);

        jsonResponse(201, true, 'Student admitted successfully.', ['id' => (int) $pdo->lastInsertId()]);
    }

    if ($method === 'PUT') {
        $payload = readJsonInput();

        $id = (int) ($payload['id'] ?? 0);
        $admissionNo = trim((string) ($payload['admission_no'] ?? ''));
        $rollNo = trim((string) ($payload['roll_no'] ?? '')) ?: null;
        $firstName = trim((string) ($payload['first_name'] ?? ''));
        $lastName = trim((string) ($payload['last_name'] ?? '')) ?: null;
        $dateOfBirth = trim((string) ($payload['date_of_birth'] ?? '')) ?: null;
        $gender = normalizeGender((string) ($payload['gender'] ?? ''));
        $bloodGroup = trim((string) ($payload['blood_group'] ?? '')) ?: null;
        $phone = trim((string) ($payload['phone'] ?? '')) ?: null;
        $address = trim((string) ($payload['address'] ?? '')) ?: null;
        $classId = (int) ($payload['class_id'] ?? 0);
        $sectionId = (int) ($payload['section_id'] ?? 0);
        $guardianName = trim((string) ($payload['guardian_name'] ?? ''));
        $guardianPhone = trim((string) ($payload['guardian_phone'] ?? ''));
        $guardianEmail = trim((string) ($payload['guardian_email'] ?? '')) ?: null;
        $guardianOccupation = trim((string) ($payload['guardian_occupation'] ?? '')) ?: null;

        if ($id <= 0 || $admissionNo === '' || $firstName === '' || $classId <= 0 || $sectionId <= 0 || $guardianName === '' || $guardianPhone === '') {
            jsonResponse(422, false, 'Required fields: id, admission_no, first_name, class_id, section_id, guardian_name, guardian_phone.');
        }

        $mappedValues = [
            'admission_number' => $admissionNo,
            'roll_number' => $rollNo,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => $dateOfBirth,
            'gender' => $gender,
            'blood_group' => $bloodGroup,
            'phone' => $phone,
            'address' => $address,
            'class_id' => $classId,
            'section_id' => $sectionId,
            'parent_name' => $guardianName,
            'parent_phone' => $guardianPhone,
            'parent_email' => $guardianEmail,
            'guardian_occupation' => $guardianOccupation,
        ];

        $setClauses = [];
        $params = ['id' => $id];

        foreach ($mappedValues as $column => $value) {
            if (!columnExists($pdo, 'students', $column)) {
                continue;
            }

            $setClauses[] = $column . ' = :' . $column;
            $params[$column] = $value;
        }

        if (empty($setClauses)) {
            jsonResponse(500, false, 'No matching columns available in students table for update.', [
                'error' => [
                    'type' => 'SchemaMismatch',
                    'code' => 'students.update.columns.missing',
                ],
            ]);
        }

        $sql = 'UPDATE students SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            $existsStmt = $pdo->prepare('SELECT id FROM students WHERE id = :id LIMIT 1');
            $existsStmt->execute(['id' => $id]);

            if (!$existsStmt->fetch()) {
                jsonResponse(404, false, 'Student not found.');
            }

            jsonResponse(200, true, 'No changes were needed.');
        }

        jsonResponse(200, true, 'Student updated successfully.');
    }

    if ($method === 'DELETE') {
        $payload = readJsonInput();
        $id = (int) ($payload['id'] ?? 0);

        if ($id <= 0) {
            jsonResponse(422, false, 'Valid student id is required.');
        }

        $stmt = $pdo->prepare('DELETE FROM students WHERE id = :id');
        $stmt->execute(['id' => $id]);

        if ($stmt->rowCount() === 0) {
            jsonResponse(404, false, 'Student not found.');
        }

        jsonResponse(200, true, 'Student deleted successfully.');
    }

    jsonResponse(405, false, 'Method not allowed.');
} catch (PDOException $e) {
    $pdoCode = (string) $e->getCode();
    $pdoMessage = $e->getMessage();

    $userMessage = 'Database error while processing students request.';
    if ($pdoCode === '2002') {
        $userMessage = 'Database connection failed.';
    } elseif (str_contains($pdoMessage, '42S02')) {
        $userMessage = 'Database table not found (schema mismatch).';
    } elseif (str_contains($pdoMessage, '42S22')) {
        $userMessage = 'Database column not found (schema mismatch).';
    }

    $error = [
        'type' => 'PDOException',
        'code' => $pdoCode,
        'detail' => $pdoMessage,
    ];

    if ($pdoCode === '23000') {
        jsonResponse(409, false, 'Database constraint violation.', ['error' => $error]);
    }

    jsonResponse(500, false, $userMessage, ['error' => $error]);
} catch (Throwable $e) {
    jsonResponse(500, false, 'Unexpected server error while processing students request.', [
        'error' => [
            'type' => get_class($e),
            'code' => (string) $e->getCode(),
        ],
    ]);
}
