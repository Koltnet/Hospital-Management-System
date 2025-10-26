<?php
require_once '../config/database.php';

if (isLoggedIn()) {
    header("Location: ../" . $_SESSION['role'] . "/index.php");
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = new Database();
    
    $username = $db->escapeString($_POST['username']);
    $password = md5($_POST['password']);
    $email = $db->escapeString($_POST['email']);
    $full_name = $db->escapeString($_POST['full_name']);
    $phone = $db->escapeString($_POST['phone']);
    
    // Check if username or email exists
    $check = $db->query("SELECT * FROM users WHERE username='$username' OR email='$email'");
    
    if ($check->num_rows > 0) {
        $error = "Username or email already exists";
    } else {
        $stmt = $db->prepare("INSERT INTO users (username, password, email, full_name, phone, role) VALUES (?, ?, ?, ?, ?, 'patient')");
        $stmt->bind_param("sssss", $username, $password, $email, $full_name, $phone);
        
        if ($stmt->execute()) {
            $success = "Registration successful! You can now login.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hospital Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Hospital Management System</h1>
            <div class="nav-links">
                <a href="../index.php">Home</a>
                <a href="login.php">Login</a>
            </div>
        </div>
    </nav>

    <div class="container" style="max-width: 500px; margin-top: 50px;">
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 30px;">Patient Registration</h2>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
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
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
            </form>
            
            <p style="text-align: center; margin-top: 20px;">
                Already have an account? <a href="login.php">Login here</a>
            </p>
        </div>
    </div>
</body>
</html>