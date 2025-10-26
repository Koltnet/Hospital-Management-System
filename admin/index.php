<?php
require_once '../config/database.php';
checkRole('admin');

$db = new Database();

// Get statistics
$total_patients = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'patient'")->fetch_assoc()['count'];
$total_doctors = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'doctor'")->fetch_assoc()['count'];
$total_appointments = $db->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];
$pending_reassignments = $db->query("SELECT COUNT(*) as count FROM reassignment_requests WHERE status = 'pending'")->fetch_assoc()['count'];

// Get recent appointments
$recent_appointments = $db->query("
    SELECT a.*, 
           p.full_name as patient_name,
           d.full_name as doctor_name
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN users d ON a.doctor_id = d.id
    ORDER BY a.created_at DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Admin Dashboard</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="manage_doctors.php">Manage Doctors</a>
                <a href="reassign_patient.php">Reassign Patients</a>
                <a href="all_appointments.php">All Appointments</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
        
        <div class="dashboard-grid">
            <div class="stat-card">
                <h3><?php echo $total_patients; ?></h3>
                <p>Total Patients</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_doctors; ?></h3>
                <p>Total Doctors</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_appointments; ?></h3>
                <p>Total Appointments</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $pending_reassignments; ?></h3>
                <p>Pending Reassignments</p>
            </div>
        </div>

        <div class="card">
            <h3>Recent Appointments</h3>
            
            <?php if ($recent_appointments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $recent_appointments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo $row['patient_name']; ?></td>
                                <td><?php echo $row['doctor_name']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td>
                                    <a href="reassign_patient.php?appointment_id=<?php echo $row['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.9rem;">
                                        Reassign
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No appointments found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>