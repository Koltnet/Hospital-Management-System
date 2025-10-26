<?php
require_once '../config/database.php';
checkRole('patient');

$db = new Database();
$patient_id = $_SESSION['user_id'];

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['medical_file'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $file_type = $_POST['file_type'];
    
    $allowed = ['pdf', 'png', 'jpg', 'jpeg'];
    $filename = $_FILES['medical_file']['name'];
    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (in_array($file_ext, $allowed)) {
        $upload_dir = '../uploads/' . $file_type . '/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $new_filename = uniqid() . '_' . $filename;
        $file_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['medical_file']['tmp_name'], $file_path)) {
            $stmt = $db->prepare("INSERT INTO medical_files (appointment_id, file_name, file_path, file_type, uploaded_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $appointment_id, $filename, $file_path, $file_type, $patient_id);
            $stmt->execute();
            $success = "File uploaded successfully!";
        }
    }
}

// Get all appointments
$appointments = $db->query("
    SELECT a.*, u.full_name as doctor_name, u.specialization,
           (SELECT COUNT(*) FROM medical_files WHERE appointment_id = a.id) as file_count
    FROM appointments a 
    JOIN users u ON a.doctor_id = u.id 
    WHERE a.patient_id = $patient_id 
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .close:hover {
            color: #000;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 My Appointments</h1>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="book_appointment.php">Book Appointment</a>
                <a href="view_appointments.php">My Appointments</a>
                <a href="../auth/logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 30px;">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>All Appointments</h2>
            
            <?php if ($appointments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Doctor</th>
                            <th>Queue #</th>
                            <th>Status</th>
                            <th>Files</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                                <td><?php echo $row['doctor_name']; ?><br><small><?php echo $row['specialization']; ?></small></td>
                                <td><?php echo $row['queue_number']; ?></td>
                                <td><span class="badge badge-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                <td><?php echo $row['file_count']; ?> file(s)</td>
                                <td>
                                    <button onclick="openUploadModal(<?php echo $row['id']; ?>)" class="btn btn-primary" style="padding: 5px 10px; font-size: 0.9rem;">
                                        Upload File
                                    </button>
                                    <a href="view_details.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 0.9rem;">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No appointments found. <a href="book_appointment.php">Book your first appointment!</a></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upload Modal -->
    <div id="uploadModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeUploadModal()">&times;</span>
            <h3>Upload Medical File</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="appointment_id" id="modal_appointment_id">
                
                <div class="form-group">
                    <label>File Type</label>
                    <select name="file_type" required>
                        <option value="lab_reports">Lab Report</option>
                        <option value="examinations">Examination</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Select File (PDF, PNG, JPG)</label>
                    <input type="file" name="medical_file" accept=".pdf,.png,.jpg,.jpeg" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Upload</button>
                <button type="button" class="btn btn-secondary" onclick="closeUploadModal()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
    function openUploadModal(appointmentId) {
        document.getElementById('modal_appointment_id').value = appointmentId;
        document.getElementById('uploadModal').style.display = 'block';
    }
    
    function closeUploadModal() {
        document.getElementById('uploadModal').style.display = 'none';
    }
    
    window.onclick = function(event) {
        const modal = document.getElementById('uploadModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
    </script>
</body>
</html>
