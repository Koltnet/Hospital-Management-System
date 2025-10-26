<?php
require_once '../config/database.php';
checkRole('patient');

$db = new Database();
$success = '';
$error = '';

// Get all doctors
$doctors = $db->query("SELECT id, full_name, specialization FROM users WHERE role = 'doctor' ORDER BY full_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_SESSION['user_id'];
    $doctor_id = (int)$_POST['doctor_id'];
    $appointment_date = $db->escapeString($_POST['appointment_date']);
    $appointment_time = $db->escapeString($_POST['appointment_time']);
    $symptoms = $db->escapeString($_POST['symptoms']);
    
    // Get queue number for that doctor on that date
    $queue_result = $db->query("
        SELECT COALESCE(MAX(queue_number), 0) + 1 as next_queue 
        FROM appointments 
        WHERE doctor_id = $doctor_id 
        AND appointment_date = '$appointment_date'
        AND status != 'cancelled'
    ");
    $queue_number = $queue_result->fetch_assoc()['next_queue'];
    
    $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, symptoms, queue_number, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iisssi", $patient_id, $doctor_id, $appointment_date, $appointment_time, $symptoms, $queue_number);
    
    if ($stmt->execute()) {
        $success = "Appointment booked successfully! Your queue number is: $queue_number";
    } else {
        $error = "Failed to book appointment. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Book Appointment</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="book_appointment.php">Book Appointment</a>
                <a href="view_appointments.php">My Appointments</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="max-width: 800px; margin-top: 30px;">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>Book New Appointment</h2>
            
            <form method="POST">
                <div class="form-group">
                    <label>Select Doctor</label>
                    <select name="doctor_id" id="doctor_id" required onchange="checkQueue()">
                        <option value="">-- Select Doctor --</option>
                        <?php while ($doctor = $doctors->fetch_assoc()): ?>
                            <option value="<?php echo $doctor['id']; ?>">
                                <?php echo $doctor['full_name'] . ' - ' . $doctor['specialization']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Appointment Date</label>
                    <input type="date" name="appointment_date" id="appointment_date" 
                           min="<?php echo date('Y-m-d'); ?>" required onchange="checkQueue()">
                </div>
                
                <div class="form-group">
                    <label>Appointment Time</label>
                    <input type="time" name="appointment_time" required>
                </div>
                
                <div class="form-group">
                    <label>Symptoms/Reason for Visit</label>
                    <textarea name="symptoms" required></textarea>
                </div>
                
                <div id="queue_info" style="padding: 15px; background: #e3f2fd; border-radius: 5px; margin-bottom: 20px; display: none;">
                    <strong>Current Queue Status:</strong>
                    <p id="queue_text"></p>
                </div>
                
                <button type="submit" class="btn btn-primary">Book Appointment</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
    
    <script>
    function checkQueue() {
        const doctorId = document.getElementById('doctor_id').value;
        const appointmentDate = document.getElementById('appointment_date').value;
        
        if (doctorId && appointmentDate) {
            fetch(`view_queue.php?doctor_id=${doctorId}&date=${appointmentDate}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('queue_info').style.display = 'block';
                    document.getElementById('queue_text').innerHTML = 
                        `There are currently <strong>${data.count}</strong> patients in queue for this doctor on this date. Your queue number will be: <strong>${data.next_queue}</strong>`;
                });
        }
    }
    </script>
</body>
</html>
