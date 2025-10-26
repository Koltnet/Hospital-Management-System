<?php
require_once '../config/database.php';
checkRole('patient');

$db = new Database();
$patient_id = $_SESSION['user_id'];
$appointment_id = (int)$_GET['id'];

// Get appointment details
$appointment = $db->query("
    SELECT a.*, u.full_name as doctor_name, u.specialization, u.phone as doctor_phone
    FROM appointments a
    JOIN users u ON a.doctor_id = u.id
    WHERE a.id = $appointment_id AND a.patient_id = $patient_id
")->fetch_assoc();

if (!$appointment) {
    die("Appointment not found");
}

// Get medical records
$medical_record = $db->query("SELECT * FROM medical_records WHERE appointment_id = $appointment_id")->fetch_assoc();

// Get uploaded files
$files = $db->query("SELECT * FROM medical_files WHERE appointment_id = $appointment_id ORDER BY uploaded_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Details</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Appointment Details</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="view_appointments.php">My Appointments</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <div class="card">
            <h2>Appointment Information</h2>
            <p><strong>Doctor:</strong> <?php echo $appointment['doctor_name']; ?> (<?php echo $appointment['specialization']; ?>)</p>
            <p><strong>Date:</strong> <?php echo date('F d, Y', strtotime($appointment['appointment_date'])); ?></p>
            <p><strong>Time:</strong> <?php echo date('h:i A', strtotime($appointment['appointment_time'])); ?></p>
            <p><strong>Queue Number:</strong> #<?php echo $appointment['queue_number']; ?></p>
            <p><strong>Status:</strong> <span class="badge badge-<?php echo $appointment['status']; ?>"><?php echo ucfirst($appointment['status']); ?></span></p>
            <p><strong>Your Symptoms:</strong> <?php echo $appointment['symptoms']; ?></p>
        </div>

        <?php if ($medical_record): ?>
        <div class="card">
            <h3>Medical Report</h3>
            
            <div class="form-group">
                <label><strong>Doctor's Remarks:</strong></label>
                <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                    <?php echo $medical_record['doctor_remarks'] ?: 'No remarks yet'; ?>
                </p>
            </div>
            
            <div class="form-group">
                <label><strong>Diagnosis:</strong></label>
                <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                    <?php echo $medical_record['diagnosis'] ?: 'No diagnosis yet'; ?>
                </p>
            </div>
            
            <div class="form-group">
                <label><strong>Prescription:</strong></label>
                <p style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                    <?php echo $medical_record['prescription'] ?: 'No prescription yet'; ?>
                </p>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Uploaded Files</h3>
            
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

        <a href="view_appointments.php" class="btn btn-secondary">Back to Appointments</a>
    </div>
</body>
</html>