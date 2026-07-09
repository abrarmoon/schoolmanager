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

function ensureMarksTables(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS exams (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            exam_date DATE NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_exam_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS subjects (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            code VARCHAR(30) NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_subject_name (name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS marks (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            exam_id BIGINT UNSIGNED NOT NULL,
            subject_id BIGINT UNSIGNED NOT NULL,
            student_id BIGINT UNSIGNED NOT NULL,
            class_id BIGINT UNSIGNED NOT NULL,
            section_id BIGINT UNSIGNED NOT NULL,
            marks_obtained DECIMAL(5,2) NOT NULL DEFAULT 0,
            entered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_exam_subject_student (exam_id, subject_id, student_id),
            INDEX idx_marks_exam_student (exam_id, student_id),
            INDEX idx_marks_class_section (class_id, section_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $pdo->exec("INSERT IGNORE INTO exams (name, exam_date) VALUES ('Mid Term', CURDATE()), ('Final Exam', CURDATE())");
    $pdo->exec("INSERT IGNORE INTO subjects (name, code) VALUES ('Mathematics', 'MATH'), ('English', 'ENG'), ('Science', 'SCI')");
}

function gradeFromMarks(float $marks): string
{
    if ($marks >= 80) {
        return 'A+';
    }
    if ($marks >= 70) {
        return 'A';
    }
    if ($marks >= 60) {
        return 'A-';
    }
    if ($marks >= 50) {
        return 'B';
    }
    if ($marks >= 40) {
        return 'C';
    }
    if ($marks >= 33) {
        return 'D';
    }

    return 'F';
}

try {
    $pdo = db();
    ensureMarksTables($pdo);

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = trim((string) ($_GET['action'] ?? 'meta'));

        if ($action === 'meta') {
            $exams = $pdo->query("SELECT id, name, exam_date FROM exams WHERE status = 'active' ORDER BY id DESC")->fetchAll();
            $subjects = $pdo->query("SELECT id, name, code FROM subjects WHERE status = 'active' ORDER BY name ASC")->fetchAll();
            $classes = $pdo->query('SELECT id, name FROM classes ORDER BY name ASC')->fetchAll();
            $sections = $pdo->query('SELECT id, class_id, name FROM sections ORDER BY name ASC')->fetchAll();

            jsonResponse(200, true, 'Meta fetched.', [
                'exams' => $exams,
                'subjects' => $subjects,
                'classes' => $classes,
                'sections' => $sections,
            ]);
        }

        if ($action === 'students') {
            $classId = (int) ($_GET['class_id'] ?? 0);
            $sectionId = (int) ($_GET['section_id'] ?? 0);
            $examId = (int) ($_GET['exam_id'] ?? 0);
            $subjectId = (int) ($_GET['subject_id'] ?? 0);

            if ($classId <= 0 || $sectionId <= 0 || $examId <= 0 || $subjectId <= 0) {
                jsonResponse(422, false, 'class_id, section_id, exam_id and subject_id are required.');
            }

            $stmt = $pdo->prepare(
                'SELECT s.id, s.admission_no, s.roll_no, s.first_name, s.last_name, m.marks_obtained
                 FROM students s
                 LEFT JOIN marks m
                   ON m.student_id = s.id
                  AND m.exam_id = :exam_id
                  AND m.subject_id = :subject_id
                 WHERE s.class_id = :class_id
                   AND s.section_id = :section_id
                 ORDER BY s.roll_no IS NULL, s.roll_no ASC, s.first_name ASC'
            );
            $stmt->execute([
                'exam_id' => $examId,
                'subject_id' => $subjectId,
                'class_id' => $classId,
                'section_id' => $sectionId,
            ]);

            jsonResponse(200, true, 'Students fetched for marks entry.', $stmt->fetchAll());
        }

        if ($action === 'result_card') {
            $studentId = (int) ($_GET['student_id'] ?? 0);
            $examId = (int) ($_GET['exam_id'] ?? 0);

            if ($studentId <= 0 || $examId <= 0) {
                jsonResponse(422, false, 'student_id and exam_id are required.');
            }

            $studentStmt = $pdo->prepare(
                'SELECT s.id, s.admission_no, s.roll_no, s.first_name, s.last_name, c.name AS class_name, sec.name AS section_name
                 FROM students s
                 LEFT JOIN classes c ON c.id = s.class_id
                 LEFT JOIN sections sec ON sec.id = s.section_id
                 WHERE s.id = :student_id LIMIT 1'
            );
            $studentStmt->execute(['student_id' => $studentId]);
            $student = $studentStmt->fetch();

            if (!$student) {
                jsonResponse(404, false, 'Student not found.');
            }

            $examStmt = $pdo->prepare('SELECT id, name, exam_date FROM exams WHERE id = :id LIMIT 1');
            $examStmt->execute(['id' => $examId]);
            $exam = $examStmt->fetch();

            if (!$exam) {
                jsonResponse(404, false, 'Exam not found.');
            }

            $marksStmt = $pdo->prepare(
                'SELECT sub.name AS subject_name, sub.code AS subject_code, m.marks_obtained
                 FROM marks m
                 JOIN subjects sub ON sub.id = m.subject_id
                 WHERE m.student_id = :student_id
                   AND m.exam_id = :exam_id
                 ORDER BY sub.name ASC'
            );
            $marksStmt->execute([
                'student_id' => $studentId,
                'exam_id' => $examId,
            ]);
            $marksRows = $marksStmt->fetchAll();

            $total = 0.0;
            foreach ($marksRows as &$row) {
                $score = (float) $row['marks_obtained'];
                $total += $score;
                $row['grade'] = gradeFromMarks($score);
            }
            unset($row);

            $subjectCount = count($marksRows);
            $average = $subjectCount > 0 ? round($total / $subjectCount, 2) : 0.0;
            $overallGrade = gradeFromMarks($average);

            jsonResponse(200, true, 'Result card fetched.', [
                'student' => $student,
                'exam' => $exam,
                'summary' => [
                    'subject_count' => $subjectCount,
                    'total_marks' => round($total, 2),
                    'average_marks' => $average,
                    'overall_grade' => $overallGrade,
                ],
                'marks' => $marksRows,
            ]);
        }

        jsonResponse(422, false, 'Invalid action.');
    }

    if ($method === 'POST') {
        $payload = readJsonInput();

        $examId = (int) ($payload['exam_id'] ?? 0);
        $subjectId = (int) ($payload['subject_id'] ?? 0);
        $classId = (int) ($payload['class_id'] ?? 0);
        $sectionId = (int) ($payload['section_id'] ?? 0);
        $records = $payload['records'] ?? [];

        if ($examId <= 0 || $subjectId <= 0 || $classId <= 0 || $sectionId <= 0) {
            jsonResponse(422, false, 'exam_id, subject_id, class_id, section_id are required.');
        }

        if (!is_array($records) || count($records) === 0) {
            jsonResponse(422, false, 'records array is required.');
        }

        $pdo->beginTransaction();

        $upsertStmt = $pdo->prepare(
            'INSERT INTO marks (exam_id, subject_id, student_id, class_id, section_id, marks_obtained)
             VALUES (:exam_id, :subject_id, :student_id, :class_id, :section_id, :marks_obtained)
             ON DUPLICATE KEY UPDATE
                class_id = VALUES(class_id),
                section_id = VALUES(section_id),
                marks_obtained = VALUES(marks_obtained)'
        );

        foreach ($records as $record) {
            $studentId = (int) ($record['student_id'] ?? 0);
            $marksObtained = (float) ($record['marks_obtained'] ?? -1);

            if ($studentId <= 0 || $marksObtained < 0 || $marksObtained > 100) {
                $pdo->rollBack();
                jsonResponse(422, false, 'Each record requires valid student_id and marks_obtained (0-100).');
            }

            $upsertStmt->execute([
                'exam_id' => $examId,
                'subject_id' => $subjectId,
                'student_id' => $studentId,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'marks_obtained' => $marksObtained,
            ]);
        }

        $pdo->commit();
        jsonResponse(200, true, 'Marks saved successfully.');
    }

    jsonResponse(405, false, 'Method not allowed.');
} catch (PDOException $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, false, 'Database error: ' . $e->getMessage());
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(500, false, 'Unexpected error: ' . $e->getMessage());
}
