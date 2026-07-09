<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/response.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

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

function hasColumn(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $stmt->execute([
        'table' => $table,
        'column' => $column,
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $classId = (int) ($_GET['class_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);
        $date = trim((string) ($_GET['attendance_date'] ?? date('Y-m-d')));

        if ($classId <= 0 || $sectionId <= 0) {
            jsonResponse(422, false, 'class_id and section_id are required.');
        }

        $studentStmt = $pdo->prepare(
            'SELECT id, admission_no, roll_no, first_name, last_name FROM students WHERE class_id = :class_id AND section_id = :section_id ORDER BY roll_no IS NULL, roll_no ASC, first_name ASC'
        );
        $studentStmt->execute([
            'class_id' => $classId,
            'section_id' => $sectionId,
        ]);
        $students = $studentStmt->fetchAll();

        $existingMap = [];
        if (hasColumn($pdo, 'attendance', 'student_id') && hasColumn($pdo, 'attendance', 'attendance_date') && hasColumn($pdo, 'attendance', 'status')) {
            $attendanceStmt = $pdo->prepare(
                'SELECT student_id, status FROM attendance WHERE attendance_date = :attendance_date AND student_id IN (
                    SELECT id FROM students WHERE class_id = :class_id AND section_id = :section_id
                )'
            );
            $attendanceStmt->execute([
                'attendance_date' => $date,
                'class_id' => $classId,
                'section_id' => $sectionId,
            ]);

            foreach ($attendanceStmt->fetchAll() as $row) {
                $existingMap[(int) $row['student_id']] = (string) $row['status'];
            }
        }

        $result = array_map(static function (array $student) use ($existingMap): array {
            $studentId = (int) $student['id'];
            $student['existing_status'] = $existingMap[$studentId] ?? null;
            return $student;
        }, $students);

        jsonResponse(200, true, 'Students fetched for attendance.', $result);
    }

    if ($method === 'POST') {
        $payload = readJsonInput();
        $classId = (int) ($payload['class_id'] ?? 0);
        $sectionId = (int) ($payload['section_id'] ?? 0);
        $attendanceDate = trim((string) ($payload['attendance_date'] ?? date('Y-m-d')));
        $records = $payload['records'] ?? [];
        $markedBy = isset($payload['marked_by']) ? (int) $payload['marked_by'] : null;

        if ($classId <= 0 || $sectionId <= 0) {
            jsonResponse(422, false, 'class_id and section_id are required.');
        }

        if (!is_array($records) || count($records) === 0) {
            jsonResponse(422, false, 'Attendance records are required.');
        }

        $validStatuses = ['present', 'absent', 'late'];

        $hasClassId = hasColumn($pdo, 'attendance', 'class_id');
        $hasSectionId = hasColumn($pdo, 'attendance', 'section_id');
        $hasMarkedBy = hasColumn($pdo, 'attendance', 'marked_by');

        $pdo->beginTransaction();

        $checkStmt = $pdo->prepare('SELECT id FROM attendance WHERE student_id = :student_id AND attendance_date = :attendance_date LIMIT 1');

        $insertColumns = ['student_id', 'attendance_date', 'status'];
        if ($hasClassId) {
            $insertColumns[] = 'class_id';
        }
        if ($hasSectionId) {
            $insertColumns[] = 'section_id';
        }
        if ($hasMarkedBy) {
            $insertColumns[] = 'marked_by';
        }

        $insertSql = sprintf(
            'INSERT INTO attendance (%s) VALUES (%s)',
            implode(', ', $insertColumns),
            implode(', ', array_map(static fn(string $col): string => ':' . $col, $insertColumns))
        );

        $updateSet = ['status = :status'];
        if ($hasClassId) {
            $updateSet[] = 'class_id = :class_id';
        }
        if ($hasSectionId) {
            $updateSet[] = 'section_id = :section_id';
        }
        if ($hasMarkedBy) {
            $updateSet[] = 'marked_by = :marked_by';
        }

        $updateSql = 'UPDATE attendance SET ' . implode(', ', $updateSet) . ' WHERE id = :id';

        $insertStmt = $pdo->prepare($insertSql);
        $updateStmt = $pdo->prepare($updateSql);

        foreach ($records as $record) {
            $studentId = (int) ($record['student_id'] ?? 0);
            $status = strtolower(trim((string) ($record['status'] ?? '')));

            if ($studentId <= 0 || !in_array($status, $validStatuses, true)) {
                $pdo->rollBack();
                jsonResponse(422, false, 'Each record requires valid student_id and status (present/absent/late).');
            }

            $baseParams = [
                'student_id' => $studentId,
                'attendance_date' => $attendanceDate,
                'status' => $status,
            ];

            if ($hasClassId) {
                $baseParams['class_id'] = $classId;
            }
            if ($hasSectionId) {
                $baseParams['section_id'] = $sectionId;
            }
            if ($hasMarkedBy) {
                $baseParams['marked_by'] = $markedBy;
            }

            $checkStmt->execute([
                'student_id' => $studentId,
                'attendance_date' => $attendanceDate,
            ]);

            $existingId = (int) ($checkStmt->fetchColumn() ?: 0);

            if ($existingId > 0) {
                $updateParams = $baseParams;
                $updateParams['id'] = $existingId;
                $updateStmt->execute($updateParams);
            } else {
                $insertStmt->execute($baseParams);
            }
        }

        $pdo->commit();

        jsonResponse(200, true, 'Attendance saved successfully.');
    }

    jsonResponse(405, false, 'Method not allowed.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, false, 'Database error: ' . $e->getMessage());
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, false, 'Unexpected error: ' . $e->getMessage());
}
