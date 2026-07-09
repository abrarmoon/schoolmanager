<?php

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

// 1. Start output buffering immediately to catch stray HTML/PHP errors
ob_start();

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers/response.php';

try {
    
    // 2. Clean buffer and set strict JSON header
    if (ob_get_length()) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(405, false, 'Method not allowed.');
    }

    $raw = file_get_contents('php://input') ?: '';
    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        jsonResponse(422, false, 'Invalid JSON payload.');
    }

    // --- Data Extraction ---
    $studentIdInput = trim((string)($payload['student_id'] ?? ''));
    $classId = !empty($payload['class_id']) ? (int)$payload['class_id'] : null;
    $sectionId = !empty($payload['section_id']) ? (int)$payload['section_id'] : null;
    $title = trim((string)($payload['title'] ?? ''));
    $feeMonth = trim((string)($payload['fee_month'] ?? ''));
    $amount = !empty($payload['amount']) ? (float)$payload['amount'] : 0.0;
    $paidDate = trim((string)($payload['paid_date'] ?? ''));

    if (empty($title) || empty($feeMonth) || $amount <= 0 || empty($paidDate)) {
        jsonResponse(422, false, 'Title, Fee Month, Amount, and Paid Date are required fields.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    $studentDbId = null;
    
    // If a specific Student ID / Admission Number was provided, look them up
    if ($studentIdInput !== '') {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE admission_number = :admission_no OR id = :id LIMIT 1");
        $stmt->execute(['admission_no' => $studentIdInput, 'id' => $studentIdInput]);
        $studentDbId = $stmt->fetchColumn();

        if (!$studentDbId) {
            $pdo->rollBack();
            jsonResponse(404, false, "Student with ID/Admission No '{$studentIdInput}' not found.");
        }
    } else {
        // If no Student ID provided, reject it since this acts as a receipt generator
        $pdo->rollBack();
        jsonResponse(422, false, "Please enter a valid Student ID.");
    }

    // --- Duplication Check ---
    $checkStmt = $pdo->prepare(
        "SELECT id FROM fees WHERE student_id = :student_id AND title = :title AND fee_month = :fee_month"
    );
    $checkStmt->execute([
        'student_id' => $studentDbId,
        'title' => $title,
        'fee_month' => $feeMonth
    ]);
    
    if ($checkStmt->fetchColumn()) {
        $pdo->rollBack();
        jsonResponse(409, false, "An invoice for '{$title}' for month '{$feeMonth}' already exists for this student.");
    }

    // Generate Invoice Number
    $invoiceNo = 'INV-' . strtoupper(substr(uniqid(), -5)) . rand(100, 999);

    // --- INSERT Logic ---
    $insertStmt = $pdo->prepare(
        "INSERT INTO fees (student_id, class_id, section_id, invoice_no, title, fee_month, amount, due_date, status)
         VALUES (:student_id, :class_id, :section_id, :invoice_no, :title, :fee_month, :amount, :due_date, :status)"
    );

    $insertStmt->execute([
        'student_id' => $studentDbId,
        'class_id' => $classId,
        'section_id' => $sectionId,
        'invoice_no' => $invoiceNo,
        'title' => $title,
        'fee_month' => $feeMonth,
        'amount' => $amount,
        'due_date' => $paidDate, // We store the Paid Date into the due_date column as required
        'status' => 'paid'       // Force paid status since this acts as a receipt
    ]);

    $feeId = $pdo->lastInsertId();
    $pdo->commit();

    jsonResponse(201, true, 'Receipt generated successfully.', ['fee_id' => $feeId, 'invoice_no' => $invoiceNo]);

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    if (ob_get_length()) { ob_clean(); } // Wipe any DB warning text from the buffer
    jsonResponse(500, false, 'An error occurred: ' . $e->getMessage());
}