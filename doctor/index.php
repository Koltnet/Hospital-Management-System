<?php
require_once '../config/database.php';
checkRole('doctor');

$db = new Database();
$doctor_id = $_SESSION['user_id'];

// Get today's appointments
$today = date('Y-m-d');
$today_appointments = $db->query("
    SELECT a.*, u.full_name as patient_name, u.phone as patient_phone
    FROM appointments a 
    JOIN users u ON a.patient_id = u.id 
    WHERE a.doctor_id = $doctor_id 
    AND a.appointment_date = '$today'
    AND a.status != 'cancelled'
    ORDER BY a.queue_number
");

// Get statistics
$total_today = $db->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $doctor_id AND appointment_date = '$today' AND status != 'cancelled'")->fetch_assoc()['count'];
$pending_count = $db->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $doctor_id AND status = 'pending'")->fetch_assoc()['count'];
$completed_today = $db->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $doctor_id AND appointment_date = '$today' AND status = 'completed'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Doctor Dashboard</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="view_appointments.php">All Appointments</a>
                <a href="request_reassign.php">Reassignment Requests</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <h2>Welcome, Dr. <?php echo $_SESSION['full_name']; ?>!</h2>
        
        <div class="dashboard-grid">
            <div class="stat-card">
                <h3><?php echo $total_today; ?></h3>
                <p>Today's Appointments</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $completed_today; ?></h3>
                <p>Completed Today</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $pending_count; ?></h3>
                <p>Pending Appointments</p>
            </div>
        </div>

        <div class="card">
            <h3>Today's Patient Queue (<?php echo date('F d, Y'); ?>)</h3>
            
            <?php if ($today_appointments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Queue #</th>
                            <th>Time</th>
                            <th>Patient Name</th>
                            <th>Phone</th>
                            <th>Symptoms</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $today_appointments->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $row['queue_number']; ?></strong></td>
                                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                                <td><?php echo $row['patient_name']; ?></td>
                                <td><?php echo $row['patient_phone']; ?></td>
                                <td><?php echo substr($row['symptoms'], 0, 50) . '...'; ?></td>
                                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td>
                                    <a href="add_remarks.php?id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.9rem;">
                                        Add Remarks
                                    </a>
                                    <?php if ($row['status'] != 'completed'): ?>
                                        <a href="mark_complete.php?id=<?php echo $row['id']; ?>" class="btn btn-success" style="padding: 5px 10px; font-size: 0.9rem;">
                                            Complete
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No appointments scheduled for today.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
