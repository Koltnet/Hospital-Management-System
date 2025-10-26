<?php
require_once '../config/database.php';
checkRole('doctor');

$db = new Database();
$appointment_id = (int)$_GET['id'];
$doctor_id = $_SESSION['user_id'];

// Verify and update
$stmt = $db->prepare("UPDATE appointments SET status = 'completed' WHERE id = ? AND doctor_id = ?");
$stmt->bind_param("ii", $appointment_id, $doctor_id);

if ($stmt->execute()) {
    header("Location: index.php?success=Appointment marked as completed");
} else {
    header("Location: index.php?error=Failed to update appointment");
}
exit();
?>
