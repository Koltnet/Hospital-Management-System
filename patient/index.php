<?php
require_once '../config/database.php';
checkRole('patient');

$db = new Database();
$patient_id = $_SESSION['user_id'];

// Get upcoming appointments
$upcoming = $db->query("
    SELECT a.*, u.full_name as doctor_name, u.specialization 
    FROM appointments a 
    JOIN users u ON a.doctor_id = u.id 
    WHERE a.patient_id = $patient_id 
    AND a.appointment_date >= CURDATE() 
    AND a.status != 'cancelled'
    ORDER BY a.appointment_date, a.appointment_time
    LIMIT 5
");

// Get statistics
$total_appointments = $db->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id")->fetch_assoc()['count'];
$pending_appointments = $db->query("SELECT COUNT(*) as count FROM appointments WHERE patient_id = $patient_id AND status = 'pending'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Dashboard</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Patient Dashboard</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="book_appointment.php">Book Appointment</a>
                <a href="view_appointments.php">My Appointments</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <h2>Welcome, <?php echo $_SESSION['full_name']; ?>!</h2>
        
        <div class="dashboard-grid">
            <div class="stat-card">
                <h3><?php echo $total_appointments; ?></h3>
                <p>Total Appointments</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $pending_appointments; ?></h3>
                <p>Pending Appointments</p>
            </div>
        </div>

        <div class="card">
            <h3>Upcoming Appointments</h3>
            <?php if ($upcoming->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Doctor</th>
                            <th>Specialization</th>
                            <th>Queue #</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $upcoming->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                                <td><?php echo $row['doctor_name']; ?></td>
                                <td><?php echo $row['specialization']; ?></td>
                                <td><?php echo $row['queue_number'] ?? 'TBA'; ?></td>
                                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No upcoming appointments. <a href="book_appointment.php">Book one now!</a></p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>