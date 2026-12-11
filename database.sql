-- =====================================================
-- Hospital Management System - Database Schema
-- Import this file into phpMyAdmin to set up the database
-- =====================================================

CREATE DATABASE IF NOT EXISTS hospital_db;
USE hospital_db;

-- 1. Admin / Users Table
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Patients Table
CREATE TABLE IF NOT EXISTS patients (
    patient_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    age INT NOT NULL,
    gender VARCHAR(20) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    registration_date DATE NOT NULL
);

-- 3. Doctors Table
CREATE TABLE IF NOT EXISTS doctors (
    doctor_id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_name VARCHAR(100) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    availability VARCHAR(50) NOT NULL DEFAULT 'Available'
);

-- 4. Appointments Table
CREATE TABLE IF NOT EXISTS appointments (
    appointment_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    reason VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Scheduled',
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE
);

-- 5. Medical Records Table
CREATE TABLE IF NOT EXISTS medical_records (
    record_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NULL,
    diagnosis VARCHAR(255) NOT NULL,
    treatment TEXT NOT NULL,
    notes TEXT,
    record_date DATE NOT NULL,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE SET NULL
);

-- 6. Prescriptions Table
CREATE TABLE IF NOT EXISTS prescriptions (
    prescription_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NULL,
    medicine_name VARCHAR(150) NOT NULL,
    dosage VARCHAR(100) NOT NULL,
    instructions TEXT NOT NULL,
    prescribed_date DATE NOT NULL,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE SET NULL
);

-- 7. Bills Table
CREATE TABLE IF NOT EXISTS bills (
    bill_id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    bill_description VARCHAR(255) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    bill_date DATE NOT NULL,
    FOREIGN KEY (patient_id) REFERENCES patients(patient_id) ON DELETE CASCADE
);

-- =====================================================
-- Default Admin Account
-- Username: admin
-- Password: admin123
-- =====================================================
INSERT INTO users (username, password, full_name)
SELECT 'admin', SHA2('admin123', 256), 'Hospital Administrator'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');

-- =====================================================
-- Sample Starter Data (for initial testing)
-- =====================================================
INSERT INTO patients (full_name, age, gender, phone, address, email, registration_date)
SELECT 'Sarah Jenkins', 29, 'Female', '555-0101', '142 Oak Street, Springfield', 'sarah.jenkins@email.com', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM patients);

INSERT INTO patients (full_name, age, gender, phone, address, email, registration_date)
SELECT 'David Miller', 45, 'Male', '555-0102', '88 Maple Avenue, Springfield', 'david.miller@email.com', CURDATE()
WHERE (SELECT COUNT(*) FROM patients) = 1;

INSERT INTO patients (full_name, age, gender, phone, address, email, registration_date)
SELECT 'Amina Patel', 34, 'Female', '555-0103', '210 Pine Road, Springfield', 'amina.patel@email.com', CURDATE()
WHERE (SELECT COUNT(*) FROM patients) = 2;

INSERT INTO doctors (doctor_name, specialization, phone, email, availability)
SELECT 'Dr. Emily Carter', 'Cardiology', '555-0201', 'emily.carter@greenleafhospital.com', 'Available'
WHERE NOT EXISTS (SELECT 1 FROM doctors);

INSERT INTO doctors (doctor_name, specialization, phone, email, availability)
SELECT 'Dr. Robert Chen', 'General Medicine', '555-0202', 'robert.chen@greenleafhospital.com', 'Available'
WHERE (SELECT COUNT(*) FROM doctors) = 1;

INSERT INTO doctors (doctor_name, specialization, phone, email, availability)
SELECT 'Dr. Sophia Alvarez', 'Pediatrics', '555-0203', 'sophia.alvarez@greenleafhospital.com', 'On Leave'
WHERE (SELECT COUNT(*) FROM doctors) = 2;

INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status)
SELECT 1, 1, CURDATE(), '10:30:00', 'Routine heart checkup', 'Scheduled'
WHERE NOT EXISTS (SELECT 1 FROM appointments)
  AND EXISTS (SELECT 1 FROM patients WHERE patient_id = 1)
  AND EXISTS (SELECT 1 FROM doctors WHERE doctor_id = 1);

INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status)
SELECT 2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Annual physical examination', 'Scheduled'
WHERE (SELECT COUNT(*) FROM appointments) = 1
  AND EXISTS (SELECT 1 FROM patients WHERE patient_id = 2)
  AND EXISTS (SELECT 1 FROM doctors WHERE doctor_id = 2);

INSERT INTO medical_records (patient_id, doctor_id, diagnosis, treatment, notes, record_date)
SELECT 1, 1, 'Mild Hypertension', 'Lifestyle adjustments and blood pressure monitoring', 'Follow up in 4 weeks', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM medical_records)
  AND EXISTS (SELECT 1 FROM patients WHERE patient_id = 1);

INSERT INTO prescriptions (patient_id, doctor_id, medicine_name, dosage, instructions, prescribed_date)
SELECT 1, 1, 'Amlodipine', '5mg once daily', 'Take one tablet every morning with water', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM prescriptions)
  AND EXISTS (SELECT 1 FROM patients WHERE patient_id = 1);

INSERT INTO bills (patient_id, bill_description, amount, payment_status, bill_date)
SELECT 1, 'Cardiology Consultation & ECG', 150.00, 'Paid', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM bills)
  AND EXISTS (SELECT 1 FROM patients WHERE patient_id = 1);

INSERT INTO bills (patient_id, bill_description, amount, payment_status, bill_date)
SELECT 2, 'General Physical Exam & Lab Work', 95.00, 'Pending', CURDATE()
WHERE (SELECT COUNT(*) FROM bills) = 1
  AND EXISTS (SELECT 1 FROM patients WHERE patient_id = 2);
