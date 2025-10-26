<?php
require_once '../config/database.php';
checkRole('admin');

$db = new Database();

// Get filter parameters
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_doctor = isset($_GET['doctor']) ? (int)$_GET['doctor'] : 0;

// Build query
$where_clauses = [];
if ($filter_status) {
    $where_clauses[] = "a.status = '$filter_status'";
}
if ($filter_doctor) {
    $where_clauses[] = "a.doctor_id = $filter_doctor";
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_clauses);
}

$appointments = $db->query("
    SELECT a.*, 
           p.full_name as patient_name,
           d.full_name as doctor_name,
           d.specialization
    FROM appointments a
    JOIN users p ON a.patient_id = p.id
    JOIN users d ON a.doctor_id = d.id
    $where_sql
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

// Get doctors for filter
$doctors = $db->query("SELECT id, full_name FROM users WHERE role = 'doctor' ORDER BY full_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Appointments</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 All Appointments</h1>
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
        <div class="card">
            <h2>Filter Appointments</h2>
            
            <form method="GET" style="display: flex; gap: 20px; align-items: flex-end;">
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group" style="flex: 1; margin-bottom: 0;">
                    <label>Doctor</label>
                    <select name="doctor">
                        <option value="">All Doctors</option>
                        <?php while ($doc = $doctors->fetch_assoc()): ?>
                            <option value="<?php echo $doc['id']; ?>" <?php echo $filter_doctor == $doc['id'] ? 'selected' : ''; ?>>
                                <?php echo $doc['full_name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="all_appointments.php" class="btn btn-secondary">Clear</a>
            </form>
        </div>

        <div class="card">
            <h2>All Appointments (<?php echo $appointments->num_rows; ?> total)</h2>
            
            <?php if ($appointments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Queue #</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['id']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                                <td><?php echo $row['patient_name']; ?></td>
                                <td><?php echo $row['doctor_name']; ?><br><small><?php echo $row['specialization']; ?></small></td>
                                <td>#<?php echo $row['queue_number']; ?></td>
                                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No appointments found with the selected filters.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>