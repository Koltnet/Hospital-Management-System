<?php require_once 'config/database.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1>🏥 Hospital Management System</h1>
            <div class="nav-links">
                <?php if (isLoggedIn()): ?>
                    <a href="<?php echo $_SESSION['role']; ?>/index.php">Dashboard</a>
                    <a href="auth/logout.php">Logout</a>
                <?php else: ?>
                    <a href="auth/login.php">Login</a>
                    <a href="auth/register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="hero">
        <div class="container">
            <h2>Welcome to Our Hospital</h2>
            <p>Quality Healthcare at Your Fingertips</p>
            <?php if (!isLoggedIn()): ?>
                <div class="cta-buttons">
                    <a href="auth/register.php" class="btn btn-primary">Register as Patient</a>
                    <a href="auth/login.php" class="btn btn-secondary">Login</a>
                </div>
            <?php else: ?>
                <a href="<?php echo $_SESSION['role']; ?>/index.php" class="btn btn-primary">Go to Dashboard</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="features">
            <div class="feature-card">
                <h3>📅 Easy Appointments</h3>
                <p>Book appointments with doctors online</p>
            </div>
            <div class="feature-card">
                <h3>👨‍⚕️ Expert Doctors</h3>
                <p>Access to specialized medical professionals</p>
            </div>
            <div class="feature-card">
                <h3>📊 Queue Management</h3>
                <p>View real-time queue status</p>
            </div>
            <div class="feature-card">
                <h3>📁 Medical Records</h3>
                <p>Upload and manage lab reports</p>
            </div>
        </div>
    </div>
</body>
</html>
