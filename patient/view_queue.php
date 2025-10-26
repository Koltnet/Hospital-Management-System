<?php
require_once '../config/database.php';
checkRole('patient');

$db = new Database();

if (isset($_GET['doctor_id']) && isset($_GET['date'])) {
    $doctor_id = (int)$_GET['doctor_id'];
    $date = $db->escapeString($_GET['date']);
    
    $result = $db->query("
        SELECT COUNT(*) as count, COALESCE(MAX(queue_number), 0) as max_queue 
        FROM appointments 
        WHERE doctor_id = $doctor_id 
        AND appointment_date = '$date'
        AND status != 'cancelled'
    ");
    
    $data = $result->fetch_assoc();
    
    echo json_encode([
        'count' => $data['count'],
        'next_queue' => $data['max_queue'] + 1
    ]);
}
?>