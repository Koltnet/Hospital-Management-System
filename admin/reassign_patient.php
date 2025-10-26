<?php
require_once '../config/database.php';
checkRole('admin');

$db = new Database();
$success = '';
$error = '';

// Get all appointments
$appointments = $db->query("
    SELECT a.*, 
           p.full_name as patient_name,
           d.full_name as doctor_name,
           d.id as current_doctor_id
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN users d ON a.doctor_id = d.id
    WHERE a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date DESC
");

// Get all doctors
$doctors = $db->query("SELECT id, full_name, specialization FROM users WHERE role = 'doctor'");

// Get pending reassignment requests
$reassignment_requests = $db->query("
    SELECT r.*, 
           a.appointment_date, a.appointment_time,
           p.full_name as patient_name,
           cd.full_name as current_doctor_name,
           nd.full_name as new_doctor_name,
           req.full_name as requested_by_name
    FROM reassignment_requests r
    JOIN appointments a ON r.appointment_id = a.id
    JOIN users p ON a.patient_id = p.id
    JOIN users cd ON r.current_doctor_id = cd.id
    JOIN users nd ON r.requested_doctor_id = nd.id
    JOIN users req ON r.requested_by = req.id
    WHERE r.status = 'pending'
    ORDER BY r.requested_at DESC
");

// Handle direct reassignment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reassign'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_doctor_id = (int)$_POST['new_doctor_id'];
    $reason = $db->escapeString($_POST['reason']);
    
    // Get new queue number
    $apt_info = $db->query("SELECT appointment_date FROM appointments WHERE id = $appointment_id")->fetch_assoc();
    $date = $apt_info['appointment_date'];
    
    $queue_result = $db->query("
        SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue 
        FROM appointments 
        WHERE doctor_id = $new_doctor_id 
        AND appointment_date = '$date'
        AND status != 'cancelled'
    ");
    $queue_number = $queue_result->fetch_assoc()['next_queue'];
    
    // Update appointment
    $stmt = $db->prepare("UPDATE appointments SET doctor_id = ?, queue_number = ? WHERE id = ?");
    $stmt->bind_param("iii", $new_doctor_id, $queue_number, $appointment_id);
    
    if ($stmt->execute()) {
        $success = "Patient reassigned successfully!";
    } else {
        $error = "Failed to reassign patient.";
    }
}

// Handle reassignment request approval
if (isset($_GET['approve'])) {
    $request_id = (int)$_GET['approve'];
    
    // Get request details
    $request = $db->query("SELECT * FROM reassignment_requests WHERE id = $request_id")->fetch_assoc();
    
    if ($request) {
        // Get new queue number
        $apt_info = $db->query("SELECT appointment_date FROM appointments WHERE id = {$request['appointment_id']}")->fetch_assoc();
        $date = $apt_info['appointment_date'];
        
        $queue_result = $db->query("
            SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue 
            FROM appointments 
            WHERE doctor_id = {$request['requested_doctor_id']} 
            AND appointment_date = '$date'
            AND status != 'cancelled'
        ");
        $queue_number = $queue_result->fetch_assoc()['next_queue'];
        
        // Update appointment
        $db->query("UPDATE appointments SET doctor_id = {$request['requested_doctor_id']}, queue_number = $queue_number WHERE id = {$request['appointment_id']}");
        
        // Update request status
        $db->query("UPDATE reassignment_requests SET status = 'approved', processed_at = NOW() WHERE id = $request_id");
        
        $success = "Reassignment request approved!";
    }
}

// Handle reassignment request rejection
if (isset($_GET['reject'])) {
    $request_id = (int)$_GET['reject'];
    $db->query("UPDATE reassignment_requests SET status = 'rejected', processed_at = NOW() WHERE id = $request_id");
    $success = "Reassignment request rejected!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reassign Patients</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Patient Reassignment</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="manage_doctors.php">Manage Doctors</a>
                <a href="reassign_patient.php">Reassign Patients</a>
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

        <!-- Pending Reassignment Requests -->
        <div class="card">
            <h2>Pending Reassignment Requests</h2>
            
            <?php if ($reassignment_requests->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Date</th>
                            <th>From Doctor</th>
                            <th>To Doctor</th>
                            <th>Reason</th>
                            <th>Requested By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($req = $reassignment_requests->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $req['patient_name']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($req['appointment_date'])); ?></td>
                                <td><?php echo $req['current_doctor_name']; ?></td>
                                <td><?php echo $req['new_doctor_name']; ?></td>
                                <td><?php echo substr($req['reason'], 0, 50) . '...'; ?></td>
                                <td><?php echo $req['requested_by_name']; ?></td>
                                <td>
                                    <a href="?approve=<?php echo $req['id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 0.9rem;" onclick="return confirm('Approve this reassignment?')">
                                        Approve
                                    </a>
                                    <a href="?reject=<?php echo $req['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 0.9rem;" onclick="return confirm('Reject this reassignment?')">
                                        Reject
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No pending reassignment requests.</p>
            <?php endif; ?>
        </div>

        <!-- Direct Reassignment -->
        <div class="card">
            <h2>Direct Patient Reassignment</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Select Appointment</label>
                    <select name="appointment_id" required>
                        <option value="">-- Select Appointment --</option>
                        <?php 
                        $appointments->data_seek(0);
                        while ($apt = $appointments->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $apt['id']; ?>">
                                <?php echo $apt['patient_name'] . ' (Current: ' . $apt['doctor_name'] . ') - ' . date('M d, Y', strtotime($apt['appointment_date'])); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Reassign to Doctor</label>
                    <select name="new_doctor_id" required>
                        <option value="">-- Select Doctor --</option>
                        <?php 
                        $doctors->data_seek(0);
                        while ($doc = $doctors->fetch_assoc()): 
                        ?>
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
                
                <button type="submit" name="reassign" class="btn btn-primary">Reassign Patient</button>
            </form>
        </div>
    </div>
</body>
</html>