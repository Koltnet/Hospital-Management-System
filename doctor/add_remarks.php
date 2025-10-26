<?php
require_once '../config/database.php';
checkRole('doctor');

$db = new Database();
$doctor_id = $_SESSION['user_id'];
$appointment_id = (int)$_GET['id'];

// Verify this appointment belongs to this doctor
$appointment = $db->query("
    SELECT a.*, u.full_name as patient_name, u.email, u.phone
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.id = $appointment_id AND a.doctor_id = $doctor_id
")->fetch_assoc();

if (!$appointment) {
    die("Appointment not found");
}

// Get existing medical record
$medical_record = $db->query("SELECT * FROM medical_records WHERE appointment_id = $appointment_id")->fetch_assoc();

// Get uploaded files
$files = $db->query("SELECT * FROM medical_files WHERE appointment_id = $appointment_id ORDER BY uploaded_at DESC");

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_remarks = $db->escapeString($_POST['doctor_remarks']);
    $diagnosis = $db->escapeString($_POST['diagnosis']);
    $prescription = $db->escapeString($_POST['prescription']);
    
    if ($medical_record) {
        // Update existing record
        $stmt = $db->prepare("UPDATE medical_records SET doctor_remarks = ?, diagnosis = ?, prescription = ? WHERE appointment_id = ?");
        $stmt->bind_param("sssi", $doctor_remarks, $diagnosis, $prescription, $appointment_id);
    } else {
        // Insert new record
        $stmt = $db->prepare("INSERT INTO medical_records (appointment_id, doctor_remarks, diagnosis, prescription) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $appointment_id, $doctor_remarks, $diagnosis, $prescription);
    }
        // When saving remarks, check if doctor wants to mark as complete
    if ($mark_complete) {
    $db->query("UPDATE appointments SET status = 'completed' WHERE id = $appointment_id");
    $success = "Medical remarks saved and appointment marked as completed!";
    }
    
    if ($stmt->execute()) {
        $success = "Medical remarks saved successfully!";
        $medical_record = $db->query("SELECT * FROM medical_records WHERE appointment_id = $appointment_id")->fetch_assoc();
    } else {
        $error = "Failed to save remarks.";
    }

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Medical Remarks</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Medical Remarks</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="view_appointments.php">All Appointments</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Patient Information</h2>
            <p><strong>Name:</strong> <?php echo $appointment['patient_name']; ?></p>
            <p><strong>Phone:</strong> <?php echo $appointment['phone']; ?></p>
            <p><strong>Appointment Date:</strong> <?php echo date('M d, Y h:i A', strtotime($appointment['appointment_date'] . ' ' . $appointment['appointment_time'])); ?></p>
            <p><strong>Symptoms:</strong> <?php echo $appointment['symptoms']; ?></p>
        </div>

        <div class="card">
            <h3>Uploaded Medical Files</h3>
            <?php if ($files->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Type</th>
                            <th>Uploaded At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($file = $files->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $file['file_name']; ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $file['file_type'])); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($file['uploaded_at'])); ?></td>
                                <td>
                                    <a href="../<?php echo $file['file_path']; ?>" target="_blank" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.9rem;">
                                        View File
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No files uploaded yet.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Medical Remarks</h3>
            
            <form method="POST">
                <div class="form-group">
                    <label>Doctor's Remarks</label>
                    <textarea name="doctor_remarks" rows="4"><?php echo $medical_record['doctor_remarks'] ?? ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Diagnosis</label>
                    <textarea name="diagnosis" rows="3"><?php echo $medical_record['diagnosis'] ?? ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Prescription</label>
                    <textarea name="prescription" rows="4"><?php echo $medical_record['prescription'] ?? ''; ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Save Remarks</button>
                <a href="index.php" class="btn btn-secondary">Back to Dashboard</a>
            </form>
        </div>
    </div>
</body>
</html>