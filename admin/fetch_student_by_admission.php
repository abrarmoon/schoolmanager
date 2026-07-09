<?php

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

ob_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/response.php';

try {
    if (ob_get_length()) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    $admissionNo = trim((string) ($_GET['admission_no'] ?? ''));

    if ($admissionNo === '') {
        jsonResponse(400, false, 'Admission ID is required.');
    }

    $pdo = db();
    $stmt = $pdo->prepare("
        SELECT id, admission_number AS admission_no, first_name, last_name, class_id, section_id 
        FROM students 
        WHERE admission_number = :admission_no 
        LIMIT 1
    ");
    
    $stmt->execute(['admission_no' => $admissionNo]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        jsonResponse(404, false, 'Student not found.');
    }

    jsonResponse(200, true, 'Student found.', $student);

} catch (Throwable $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    jsonResponse(500, false, 'An error occurred: ' . $e->getMessage());
}