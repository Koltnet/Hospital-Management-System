<?php
require_once '../config/database.php';
checkRole('doctor');

$db = new Database();
$doctor_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Get doctor's appointments
$appointments = $db->query("
    SELECT a.*, u.full_name as patient_name
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = $doctor_id
    AND a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date DESC
");

// Get other doctors
$doctors = $db->query("SELECT id, full_name, specialization FROM users WHERE role = 'doctor' AND id != $doctor_id");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_doctor_id = (int)$_POST['new_doctor_id'];
    $reason = $db->escapeString($_POST['reason']);
    
    $stmt = $db->prepare("INSERT INTO reassignment_requests (appointment_id, current_doctor_id, requested_doctor_id, reason, requested_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisi", $appointment_id, $doctor_id, $new_doctor_id, $reason, $doctor_id);
    
    if ($stmt->execute()) {
        $success = "Reassignment request submitted successfully! Waiting for admin approval.";
    } else {
        $error = "Failed to submit request.";
    }
}

// Get pending requests
$pending_requests = $db->query("
    SELECT r.*, 
           a.appointment_date, a.appointment_time,
           p.full_name as patient_name,
           d.full_name as new_doctor_name
    FROM reassignment_requests r
    JOIN appointments a ON r.appointment_id = a.id
    JOIN users p ON a.patient_id = p.id
    JOIN users d ON r.requested_doctor_id = d.id
    WHERE r.current_doctor_id = $doctor_id
    ORDER BY r.requested_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Patient Reassignment</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Patient Reassignment</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="view_appointments.php">All Appointments</a>
                <a href="request_reassign.php">Reassignment Requests</a>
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
            <h2>Request Patient Reassignment</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Select Appointment</label>
                    <select name="appointment_id" required>
                        <option value="">-- Select Appointment --</option>
                        <?php while ($apt = $appointments->fetch_assoc()): ?>
                            <option value="<?php echo $apt['id']; ?>">
                                <?php echo $apt['patient_name'] . ' - ' . date('M d, Y', strtotime($apt['appointment_date'])); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Reassign to Doctor</label>
                    <select name="new_doctor_id" required>
                        <option value="">-- Select Doctor --</option>
                        <?php while ($doc = $doctors->fetch_assoc()): ?>
                            <option value="<?php echo $doc['id']; ?>">
                                <?php echo $doc['full_name'] . ' - ' . $doc['specialization']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Reason for Reassignment</label>
                    <textarea name="reason" required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </form>
        </div>

        <div class="card">
            <h3>My Reassignment Requests</h3>
            
            <?php if ($pending_requests->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Appointment Date</th>
                            <th>New Doctor</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Requested At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($req = $pending_requests->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $req['patient_name']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($req['appointment_date'])); ?></td>
                                <td><?php echo $req['new_doctor_name']; ?></td>
                                <td><?php echo substr($req['reason'], 0, 50) . '...'; ?></td>
                                <td><span class="badge badge-<?php echo $req['status']; ?>"><?php echo ucfirst($req['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($req['requested_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No reassignment requests submitted yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>