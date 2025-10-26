<?php
require_once '../config/database.php';
checkRole('admin');

$db = new Database();
$success = '';
$error = '';

// Handle add doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_doctor'])) {
    $username = $db->escapeString($_POST['username']);
    $password = md5($_POST['password']);
    $email = $db->escapeString($_POST['email']);
    $full_name = $db->escapeString($_POST['full_name']);
    $phone = $db->escapeString($_POST['phone']);
    $specialization = $db->escapeString($_POST['specialization']);
    
    $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, phone, role, specialization) VALUES (?, ?, ?, ?, ?, 'doctor', ?)");
    $stmt->bind_param("ssssss", $username, $password, $email, $full_name, $phone, $specialization);
    
    if ($stmt->execute()) {
        $success = "Doctor added successfully!";
    } else {
        $error = "Failed to add doctor.";
    }
}

// Handle delete doctor
if (isset($_GET['delete'])) {
    $doctor_id = (int)$_GET['delete'];
    
    // Check if doctor has appointments
    $check = $db->query("SELECT COUNT(*) as count FROM appointments WHERE doctor_id = $doctor_id");
    $has_appointments = $check->fetch_assoc()['count'] > 0;
    
    if ($has_appointments) {
        $error = "Cannot delete doctor with existing appointments. Please reassign patients first.";
    } else {
        $db->query("DELETE FROM users WHERE id = $doctor_id AND role = 'doctor'");
        $success = "Doctor deleted successfully!";
    }
}

// Get all doctors
$doctors = $db->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM appointments WHERE doctor_id = u.id) as total_appointments,
           (SELECT COUNT(*) FROM appointments WHERE doctor_id = u.id AND status = 'pending') as pending_appointments
    FROM users u
    WHERE u.role = 'doctor'
    ORDER BY u.full_name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Manage Doctors</h1>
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

        <div class="card">
            <h2>Add New Doctor</h2>
            
            <form method="POST">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Specialization</label>
                        <input type="text" name="specialization" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                </div>
                
                <button type="submit" name="add_doctor" class="btn btn-primary">Add Doctor</button>
            </form>
        </div>

        <div class="card">
            <h2>All Doctors</h2>
            
            <?php if ($doctors->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Specialization</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Total Appointments</th>
                            <th>Pending</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($doc = $doctors->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $doc['id']; ?></td>
                                <td><?php echo $doc['full_name']; ?></td>
                                <td><?php echo $doc['specialization']; ?></td>
                                <td><?php echo $doc['email']; ?></td>
                                <td><?php echo $doc['phone']; ?></td>
                                <td><?php echo $doc['total_appointments']; ?></td>
                                <td><?php echo $doc['pending_appointments']; ?></td>
                                <td>
                                    <a href="?delete=<?php echo $doc['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 0.9rem;" onclick="return confirm('Are you sure you want to delete this doctor?')">
                                        Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No doctors found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>