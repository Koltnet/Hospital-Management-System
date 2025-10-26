CREATE DATABASE IF NOT EXISTS hospital_system;
USE hospital_system;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'doctor', 'patient') NOT NULL,
    specialization VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Appointments table
CREATE TABLE appointments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    queue_number INT,
    symptoms TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(id),
    FOREIGN KEY (doctor_id) REFERENCES users(id)
);

-- Medical records table
CREATE TABLE medical_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    appointment_id INT NOT NULL,
    doctor_remarks TEXT,
    diagnosis TEXT,
    prescription TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id)
);

-- Lab reports and examination files table
CREATE TABLE medical_files (
    id INT PRIMARY KEY AUTO_INCREMENT,
    appointment_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type ENUM('lab_report', 'examination') NOT NULL,
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- Reassignment requests table
CREATE TABLE reassignment_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    appointment_id INT NOT NULL,
    current_doctor_id INT NOT NULL,
    requested_doctor_id INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    requested_by INT NOT NULL,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id),
    FOREIGN KEY (current_doctor_id) REFERENCES users(id),
    FOREIGN KEY (requested_doctor_id) REFERENCES users(id),
    FOREIGN KEY (requested_by) REFERENCES users(id)
);

-- Insert default admin
INSERT INTO users (username, password, email, full_name, role) 
VALUES ('admin', MD5('admin123'), 'admin@hospital.com', 'System Administrator', 'admin');

-- Insert sample doctors
INSERT INTO users (username, password, email, full_name, phone, role, specialization) VALUES
('dr.smith', MD5('doctor123'), 'dr.smith@hospital.com', 'Dr. John Smith', '1234567890', 'doctor', 'Cardiologist'),
('dr.jones', MD5('doctor123'), 'dr.jones@hospital.com', 'Dr. Sarah Jones', '1234567891', 'doctor', 'Pediatrician'),
('dr.brown', MD5('doctor123'), 'dr.brown@hospital.com', 'Dr. Michael Brown', '1234567892', 'doctor', 'General Physician');

