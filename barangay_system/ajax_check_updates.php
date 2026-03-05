<?php
require_once 'config.php';

// Only allow logged-in secretaries to access this
if (!isLoggedIn() || $_SESSION['role'] !== 'secretary') {
    http_response_code(403);
    exit;
}

$secretary = new Secretary($_SESSION['user_id']);

// Get the last check timestamp from the request
$lastCheck = $_GET['last_check'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));

// Check for new document requests
$newDocuments = $secretary->getNewDocumentsSince($lastCheck);

// Check for new complaints
$newComplaints = $secretary->getNewComplaintsSince($lastCheck);

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'new_documents' => count($newDocuments),
    'new_complaints' => count($newComplaints),
    'documents' => $newDocuments,
    'complaints' => $newComplaints
]);