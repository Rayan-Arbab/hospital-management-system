<?php
session_start();
require_once "db.php";

// ---------------------------------------------------------
// Helper Functions
// ---------------------------------------------------------

// Safely escape text before displaying in HTML
function clean($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

// Check if admin user is logged in
function is_logged_in() {
    return isset($_SESSION["user_id"]);
}

// Store a one-time alert message and redirect back to a page
function redirect_with_message($page, $type, $message) {
    $_SESSION["flash_type"] = $type;
    $_SESSION["flash_message"] = $message;
    header("Location: index.php?page=" . urlencode($page));
    exit();
}

// Return a CSS badge class based on status text
function get_status_badge_class($status) {
    $status_lower = strtolower(trim((string)$status));
    if ($status_lower === "available" || $status_lower === "completed" || $status_lower === "paid") {
        return "badge-success";
    }
    if ($status_lower === "scheduled" || $status_lower === "pending" || $status_lower === "busy") {
        return "badge-warning";
    }
    return "badge-danger";
}

// ---------------------------------------------------------
// Authentication Handling (Login & Logout)
// ---------------------------------------------------------

if (isset($_GET["action"]) && $_GET["action"] === "logout") {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$login_error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login_submit"])) {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $login_error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, username, password, full_name FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            $hashed_input = hash("sha256", $password);
            if (hash_equals($user["password"], $hashed_input)) {
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["full_name"] = $user["full_name"];
                redirect_with_message("dashboard", "success", "Welcome back, " . $user["full_name"] . "!");
            } else {
                $login_error = "Invalid username or password.";
            }
        } else {
            $login_error = "Invalid username or password.";
        }
        $stmt->close();
    }
}

// ---------------------------------------------------------
// Protected Database Operations (Only when logged in)
// ---------------------------------------------------------

if (is_logged_in()) {

    // ----- 1. PATIENTS CRUD -----
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_patient"])) {
        $patient_id = (int)($_POST["patient_id"] ?? 0);
        $full_name = trim($_POST["full_name"] ?? "");
        $age = (int)($_POST["age"] ?? 0);
        $gender = trim($_POST["gender"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $address = trim($_POST["address"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $registration_date = trim($_POST["registration_date"] ?? date("Y-m-d"));

        if ($full_name === "" || $age <= 0 || $gender === "" || $phone === "" || $address === "" || $email === "") {
            redirect_with_message("patients", "error", "Please fill in all required patient fields with valid values.");
        }

        if ($patient_id > 0) {
            $stmt = $conn->prepare("UPDATE patients SET full_name = ?, age = ?, gender = ?, phone = ?, address = ?, email = ?, registration_date = ? WHERE patient_id = ?");
            $stmt->bind_param("sisssssi", $full_name, $age, $gender, $phone, $address, $email, $registration_date, $patient_id);
            if ($stmt->execute()) {
                redirect_with_message("patients", "success", "Patient information updated successfully.");
            } else {
                redirect_with_message("patients", "error", "Could not update patient record.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO patients (full_name, age, gender, phone, address, email, registration_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sisssss", $full_name, $age, $gender, $phone, $address, $email, $registration_date);
            if ($stmt->execute()) {
                redirect_with_message("patients", "success", "New patient registered successfully.");
            } else {
                redirect_with_message("patients", "error", "Could not register patient.");
            }
        }
        $stmt->close();
    }

    if (isset($_GET["delete_patient"])) {
        $id = (int)$_GET["delete_patient"];
        $stmt = $conn->prepare("DELETE FROM patients WHERE patient_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("patients", "success", "Patient record deleted.");
        } else {
            redirect_with_message("patients", "error", "Could not delete patient record.");
        }
        $stmt->close();
    }

    // ----- 2. DOCTORS CRUD -----
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_doctor"])) {
        $doctor_id = (int)($_POST["doctor_id"] ?? 0);
        $doctor_name = trim($_POST["doctor_name"] ?? "");
        $specialization = trim($_POST["specialization"] ?? "");
        $phone = trim($_POST["phone"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $availability = trim($_POST["availability"] ?? "Available");

        if ($doctor_name === "" || $specialization === "" || $phone === "" || $email === "") {
            redirect_with_message("doctors", "error", "Please fill in all required doctor fields.");
        }

        if ($doctor_id > 0) {
            $stmt = $conn->prepare("UPDATE doctors SET doctor_name = ?, specialization = ?, phone = ?, email = ?, availability = ? WHERE doctor_id = ?");
            $stmt->bind_param("sssssi", $doctor_name, $specialization, $phone, $email, $availability, $doctor_id);
            if ($stmt->execute()) {
                redirect_with_message("doctors", "success", "Doctor information updated successfully.");
            } else {
                redirect_with_message("doctors", "error", "Could not update doctor information.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO doctors (doctor_name, specialization, phone, email, availability) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $doctor_name, $specialization, $phone, $email, $availability);
            if ($stmt->execute()) {
                redirect_with_message("doctors", "success", "New doctor added successfully.");
            } else {
                redirect_with_message("doctors", "error", "Could not add doctor.");
            }
        }
        $stmt->close();
    }

    if (isset($_GET["delete_doctor"])) {
        $id = (int)$_GET["delete_doctor"];
        $stmt = $conn->prepare("DELETE FROM doctors WHERE doctor_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("doctors", "success", "Doctor record deleted.");
        } else {
            redirect_with_message("doctors", "error", "Could not delete doctor record.");
        }
        $stmt->close();
    }

    // ----- 3. APPOINTMENTS CRUD -----
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_appointment"])) {
        $appointment_id = (int)($_POST["appointment_id"] ?? 0);
        $patient_id = (int)($_POST["patient_id"] ?? 0);
        $doctor_id = (int)($_POST["doctor_id"] ?? 0);
        $appointment_date = trim($_POST["appointment_date"] ?? "");
        $appointment_time = trim($_POST["appointment_time"] ?? "");
        $reason = trim($_POST["reason"] ?? "");
        $status = trim($_POST["status"] ?? "Scheduled");

        if ($patient_id <= 0 || $doctor_id <= 0 || $appointment_date === "" || $appointment_time === "" || $reason === "") {
            redirect_with_message("appointments", "error", "Please select a patient, doctor, date, time, and reason.");
        }

        if ($appointment_id > 0) {
            $stmt = $conn->prepare("UPDATE appointments SET patient_id = ?, doctor_id = ?, appointment_date = ?, appointment_time = ?, reason = ?, status = ? WHERE appointment_id = ?");
            $stmt->bind_param("iissssi", $patient_id, $doctor_id, $appointment_date, $appointment_time, $reason, $status, $appointment_id);
            if ($stmt->execute()) {
                redirect_with_message("appointments", "success", "Appointment updated successfully.");
            } else {
                redirect_with_message("appointments", "error", "Could not update appointment.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissss", $patient_id, $doctor_id, $appointment_date, $appointment_time, $reason, $status);
            if ($stmt->execute()) {
                redirect_with_message("appointments", "success", "Appointment scheduled successfully.");
            } else {
                redirect_with_message("appointments", "error", "Could not schedule appointment.");
            }
        }
        $stmt->close();
    }

    if (isset($_GET["cancel_appointment"])) {
        $id = (int)$_GET["cancel_appointment"];
        $stmt = $conn->prepare("UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("appointments", "success", "Appointment marked as Cancelled.");
        } else {
            redirect_with_message("appointments", "error", "Could not cancel appointment.");
        }
        $stmt->close();
    }

    if (isset($_GET["delete_appointment"])) {
        $id = (int)$_GET["delete_appointment"];
        $stmt = $conn->prepare("DELETE FROM appointments WHERE appointment_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("appointments", "success", "Appointment deleted.");
        } else {
            redirect_with_message("appointments", "error", "Could not delete appointment.");
        }
        $stmt->close();
    }

    // ----- 4. MEDICAL RECORDS CRUD -----
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_record"])) {
        $record_id = (int)($_POST["record_id"] ?? 0);
        $patient_id = (int)($_POST["patient_id"] ?? 0);
        $doctor_id = !empty($_POST["doctor_id"]) ? (int)$_POST["doctor_id"] : null;
        $diagnosis = trim($_POST["diagnosis"] ?? "");
        $treatment = trim($_POST["treatment"] ?? "");
        $notes = trim($_POST["notes"] ?? "");
        $record_date = trim($_POST["record_date"] ?? date("Y-m-d"));

        if ($patient_id <= 0 || $diagnosis === "" || $treatment === "") {
            redirect_with_message("records", "error", "Please select a patient and enter both diagnosis and treatment.");
        }

        if ($record_id > 0) {
            $stmt = $conn->prepare("UPDATE medical_records SET patient_id = ?, doctor_id = ?, diagnosis = ?, treatment = ?, notes = ?, record_date = ? WHERE record_id = ?");
            $stmt->bind_param("iissssi", $patient_id, $doctor_id, $diagnosis, $treatment, $notes, $record_date, $record_id);
            if ($stmt->execute()) {
                redirect_with_message("records", "success", "Medical record updated successfully.");
            } else {
                redirect_with_message("records", "error", "Could not update medical record.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO medical_records (patient_id, doctor_id, diagnosis, treatment, notes, record_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissss", $patient_id, $doctor_id, $diagnosis, $treatment, $notes, $record_date);
            if ($stmt->execute()) {
                redirect_with_message("records", "success", "Medical record added successfully.");
            } else {
                redirect_with_message("records", "error", "Could not add medical record.");
            }
        }
        $stmt->close();
    }

    if (isset($_GET["delete_record"])) {
        $id = (int)$_GET["delete_record"];
        $stmt = $conn->prepare("DELETE FROM medical_records WHERE record_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("records", "success", "Medical record deleted.");
        } else {
            redirect_with_message("records", "error", "Could not delete medical record.");
        }
        $stmt->close();
    }

    // ----- 5. PRESCRIPTIONS CRUD -----
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_prescription"])) {
        $prescription_id = (int)($_POST["prescription_id"] ?? 0);
        $patient_id = (int)($_POST["patient_id"] ?? 0);
        $doctor_id = !empty($_POST["doctor_id"]) ? (int)$_POST["doctor_id"] : null;
        $medicine_name = trim($_POST["medicine_name"] ?? "");
        $dosage = trim($_POST["dosage"] ?? "");
        $instructions = trim($_POST["instructions"] ?? "");
        $prescribed_date = trim($_POST["prescribed_date"] ?? date("Y-m-d"));

        if ($patient_id <= 0 || $medicine_name === "" || $dosage === "" || $instructions === "") {
            redirect_with_message("prescriptions", "error", "Please select a patient and enter medicine name, dosage, and instructions.");
        }

        if ($prescription_id > 0) {
            $stmt = $conn->prepare("UPDATE prescriptions SET patient_id = ?, doctor_id = ?, medicine_name = ?, dosage = ?, instructions = ?, prescribed_date = ? WHERE prescription_id = ?");
            $stmt->bind_param("iissssi", $patient_id, $doctor_id, $medicine_name, $dosage, $instructions, $prescribed_date, $prescription_id);
            if ($stmt->execute()) {
                redirect_with_message("prescriptions", "success", "Prescription updated successfully.");
            } else {
                redirect_with_message("prescriptions", "error", "Could not update prescription.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, medicine_name, dosage, instructions, prescribed_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iissss", $patient_id, $doctor_id, $medicine_name, $dosage, $instructions, $prescribed_date);
            if ($stmt->execute()) {
                redirect_with_message("prescriptions", "success", "Prescription added successfully.");
            } else {
                redirect_with_message("prescriptions", "error", "Could not add prescription.");
            }
        }
        $stmt->close();
    }

    if (isset($_GET["delete_prescription"])) {
        $id = (int)$_GET["delete_prescription"];
        $stmt = $conn->prepare("DELETE FROM prescriptions WHERE prescription_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("prescriptions", "success", "Prescription deleted.");
        } else {
            redirect_with_message("prescriptions", "error", "Could not delete prescription.");
        }
        $stmt->close();
    }

    // ----- 6. BILLING CRUD -----
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_bill"])) {
        $bill_id = (int)($_POST["bill_id"] ?? 0);
        $patient_id = (int)($_POST["patient_id"] ?? 0);
        $bill_description = trim($_POST["bill_description"] ?? "");
        $amount = (float)($_POST["amount"] ?? 0);
        $payment_status = trim($_POST["payment_status"] ?? "Pending");
        $bill_date = trim($_POST["bill_date"] ?? date("Y-m-d"));

        if ($patient_id <= 0 || $bill_description === "" || $amount < 0) {
            redirect_with_message("billing", "error", "Please select a patient, enter a description, and provide a valid amount.");
        }

        if ($bill_id > 0) {
            $stmt = $conn->prepare("UPDATE bills SET patient_id = ?, bill_description = ?, amount = ?, payment_status = ?, bill_date = ? WHERE bill_id = ?");
            $stmt->bind_param("isdssi", $patient_id, $bill_description, $amount, $payment_status, $bill_date, $bill_id);
            if ($stmt->execute()) {
                redirect_with_message("billing", "success", "Bill updated successfully.");
            } else {
                redirect_with_message("billing", "error", "Could not update bill.");
            }
        } else {
            $stmt = $conn->prepare("INSERT INTO bills (patient_id, bill_description, amount, payment_status, bill_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isdss", $patient_id, $bill_description, $amount, $payment_status, $bill_date);
            if ($stmt->execute()) {
                redirect_with_message("billing", "success", "Bill created successfully.");
            } else {
                redirect_with_message("billing", "error", "Could not create bill.");
            }
        }
        $stmt->close();
    }

    if (isset($_GET["mark_paid"])) {
        $id = (int)$_GET["mark_paid"];
        $stmt = $conn->prepare("UPDATE bills SET payment_status = 'Paid' WHERE bill_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("billing", "success", "Bill marked as Paid.");
        } else {
            redirect_with_message("billing", "error", "Could not update payment status.");
        }
        $stmt->close();
    }

    if (isset($_GET["delete_bill"])) {
        $id = (int)$_GET["delete_bill"];
        $stmt = $conn->prepare("DELETE FROM bills WHERE bill_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            redirect_with_message("billing", "success", "Bill deleted.");
        } else {
            redirect_with_message("billing", "error", "Could not delete bill.");
        }
        $stmt->close();
    }
}

// ---------------------------------------------------------
// Determine Current Page & Load Data for Views
// ---------------------------------------------------------

$allowed_pages = array("dashboard", "patients", "doctors", "appointments", "records", "prescriptions", "billing");
$page = isset($_GET["page"]) ? $_GET["page"] : "dashboard";
if (!in_array($page, $allowed_pages, true)) {
    $page = "dashboard";
}

// Retrieve and clear one-time flash message
$flash_type = $_SESSION["flash_type"] ?? "";
$flash_message = $_SESSION["flash_message"] ?? "";
unset($_SESSION["flash_type"], $_SESSION["flash_message"]);

$page_titles = array(
    "dashboard"     => array("Dashboard", "Overview of hospital operations and statistics"),
    "patients"      => array("Patient Management", "Register, search, update, and manage patient records"),
    "doctors"       => array("Doctor Management", "Manage hospital doctors, specializations, and availability"),
    "appointments"  => array("Appointment Management", "Schedule, update, and track patient appointments"),
    "records"       => array("Medical Records", "Maintain and review patient diagnoses and treatments"),
    "prescriptions" => array("Prescriptions", "Issue and view patient medication prescriptions"),
    "billing"       => array("Billing Management", "Create patient bills and track payment status")
);

// Load dropdown lists and page-specific data if logged in
$patients_list = array();
$doctors_list = array();

if (is_logged_in()) {
    // Load patients & doctors for dropdowns on relational pages
    if (in_array($page, array("appointments", "records", "prescriptions", "billing"), true)) {
        $res_p = $conn->query("SELECT patient_id, full_name FROM patients ORDER BY full_name ASC");
        while ($row = $res_p->fetch_assoc()) {
            $patients_list[] = $row;
        }

        $res_d = $conn->query("SELECT doctor_id, doctor_name, specialization FROM doctors ORDER BY doctor_name ASC");
        while ($row = $res_d->fetch_assoc()) {
            $doctors_list[] = $row;
        }
    }

    // Dashboard Statistics
    if ($page === "dashboard") {
        $total_patients = $conn->query("SELECT COUNT(*) AS total FROM patients")->fetch_assoc()["total"];
        $total_doctors = $conn->query("SELECT COUNT(*) AS total FROM doctors")->fetch_assoc()["total"];
        $total_appointments = $conn->query("SELECT COUNT(*) AS total FROM appointments")->fetch_assoc()["total"];
        $total_bills = $conn->query("SELECT COUNT(*) AS total FROM bills")->fetch_assoc()["total"];

        $scheduled_appointments = $conn->query("SELECT COUNT(*) AS total FROM appointments WHERE status = 'Scheduled'")->fetch_assoc()["total"];
        $available_doctors = $conn->query("SELECT COUNT(*) AS total FROM doctors WHERE availability = 'Available'")->fetch_assoc()["total"];
        $pending_bills = $conn->query("SELECT COUNT(*) AS total FROM bills WHERE payment_status = 'Pending'")->fetch_assoc()["total"];
        $paid_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) AS total FROM bills WHERE payment_status = 'Paid'")->fetch_assoc()["total"];
        $pending_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) AS total FROM bills WHERE payment_status = 'Pending'")->fetch_assoc()["total"];

        $recent_appointments = $conn->query("
            SELECT a.*, p.full_name AS patient_name, d.doctor_name, d.specialization
            FROM appointments a
            JOIN patients p ON a.patient_id = p.patient_id
            JOIN doctors d ON a.doctor_id = d.doctor_id
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
            LIMIT 6
        ");
    }

    // Patients Page Data
    if ($page === "patients") {
        $search_patient = trim($_GET["search"] ?? "");
        $edit_patient = null;

        if (isset($_GET["edit_id"])) {
            $edit_id = (int)$_GET["edit_id"];
            $stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $edit_patient = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        if ($search_patient !== "") {
            $like = "%" . $search_patient . "%";
            $stmt = $conn->prepare("SELECT * FROM patients WHERE full_name LIKE ? OR phone LIKE ? OR email LIKE ? OR CAST(patient_id AS CHAR) LIKE ? ORDER BY patient_id DESC");
            $stmt->bind_param("ssss", $like, $like, $like, $like);
            $stmt->execute();
            $patients_result = $stmt->get_result();
        } else {
            $patients_result = $conn->query("SELECT * FROM patients ORDER BY patient_id DESC");
        }
    }

    // Doctors Page Data
    if ($page === "doctors") {
        $search_doctor = trim($_GET["search"] ?? "");
        $edit_doctor = null;

        if (isset($_GET["edit_id"])) {
            $edit_id = (int)$_GET["edit_id"];
            $stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $edit_doctor = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        if ($search_doctor !== "") {
            $like = "%" . $search_doctor . "%";
            $stmt = $conn->prepare("SELECT * FROM doctors WHERE doctor_name LIKE ? OR specialization LIKE ? OR email LIKE ? ORDER BY doctor_id DESC");
            $stmt->bind_param("sss", $like, $like, $like);
            $stmt->execute();
            $doctors_result = $stmt->get_result();
        } else {
            $doctors_result = $conn->query("SELECT * FROM doctors ORDER BY doctor_id DESC");
        }
    }

    // Appointments Page Data
    if ($page === "appointments") {
        $edit_appointment = null;
        if (isset($_GET["edit_id"])) {
            $edit_id = (int)$_GET["edit_id"];
            $stmt = $conn->prepare("SELECT * FROM appointments WHERE appointment_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $edit_appointment = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        $appointments_result = $conn->query("
            SELECT a.*, p.full_name AS patient_name, d.doctor_name, d.specialization
            FROM appointments a
            JOIN patients p ON a.patient_id = p.patient_id
            JOIN doctors d ON a.doctor_id = d.doctor_id
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");
    }

    // Medical Records Page Data
    if ($page === "records") {
        $filter_patient = (int)($_GET["filter_patient"] ?? 0);
        $edit_record = null;

        if (isset($_GET["edit_id"])) {
            $edit_id = (int)$_GET["edit_id"];
            $stmt = $conn->prepare("SELECT * FROM medical_records WHERE record_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $edit_record = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        if ($filter_patient > 0) {
            $stmt = $conn->prepare("
                SELECT m.*, p.full_name AS patient_name, d.doctor_name
                FROM medical_records m
                JOIN patients p ON m.patient_id = p.patient_id
                LEFT JOIN doctors d ON m.doctor_id = d.doctor_id
                WHERE m.patient_id = ?
                ORDER BY m.record_date DESC, m.record_id DESC
            ");
            $stmt->bind_param("i", $filter_patient);
            $stmt->execute();
            $records_result = $stmt->get_result();
        } else {
            $records_result = $conn->query("
                SELECT m.*, p.full_name AS patient_name, d.doctor_name
                FROM medical_records m
                JOIN patients p ON m.patient_id = p.patient_id
                LEFT JOIN doctors d ON m.doctor_id = d.doctor_id
                ORDER BY m.record_date DESC, m.record_id DESC
            ");
        }
    }

    // Prescriptions Page Data
    if ($page === "prescriptions") {
        $edit_prescription = null;
        if (isset($_GET["edit_id"])) {
            $edit_id = (int)$_GET["edit_id"];
            $stmt = $conn->prepare("SELECT * FROM prescriptions WHERE prescription_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $edit_prescription = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        $prescriptions_result = $conn->query("
            SELECT pr.*, p.full_name AS patient_name, d.doctor_name
            FROM prescriptions pr
            JOIN patients p ON pr.patient_id = p.patient_id
            LEFT JOIN doctors d ON pr.doctor_id = d.doctor_id
            ORDER BY pr.prescribed_date DESC, pr.prescription_id DESC
        ");
    }

    // Billing Page Data
    if ($page === "billing") {
        $edit_bill = null;
        if (isset($_GET["edit_id"])) {
            $edit_id = (int)$_GET["edit_id"];
            $stmt = $conn->prepare("SELECT * FROM bills WHERE bill_id = ?");
            $stmt->bind_param("i", $edit_id);
            $stmt->execute();
            $edit_bill = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }

        $bills_result = $conn->query("
            SELECT b.*, p.full_name AS patient_name
            FROM bills b
            JOIN patients p ON b.patient_id = p.patient_id
            ORDER BY b.bill_date DESC, b.bill_id DESC
        ");

        $billing_totals = $conn->query("
            SELECT
                COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN amount ELSE 0 END), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN payment_status = 'Pending' THEN amount ELSE 0 END), 0) AS total_pending
            FROM bills
        ")->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GreenCare Hospital Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php if (!is_logged_in()): ?>
    <!-- =====================================================
         LOGIN PAGE VIEW
    ====================================================== -->
    <div class="login-page">
        <div class="login-card">
            <div class="login-brand">
                <div class="brand-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </div>
                <h1>GreenCare HMS</h1>
                <p>Hospital Management System</p>
            </div>

            <?php if ($login_error !== ""): ?>
                <div class="alert alert-error">
                    <span><?php echo clean($login_error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                        <button type="button" class="toggle-password-btn" id="togglePasswordBtn" aria-label="Show password">Show</button>
                    </div>
                </div>

                <button type="submit" name="login_submit" class="btn btn-primary btn-block">Sign In to Dashboard</button>
            </form>

            <div class="login-hint">
                <strong>Default Administrator Account</strong>
                <span>Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>admin123</code></span>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- =====================================================
         AUTHENTICATED HOSPITAL DASHBOARD LAYOUT
    ====================================================== -->
    <div class="app-layout">
        <!-- Mobile Sidebar Backdrop -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="brand-logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </div>
                <div>
                    <h2 class="brand-title">GreenCare</h2>
                    <span class="brand-subtitle">Hospital System</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="index.php?page=dashboard" class="nav-link <?php echo $page === 'dashboard' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                    <span>Dashboard</span>
                </a>
                <a href="index.php?page=patients" class="nav-link <?php echo $page === 'patients' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span>Patients</span>
                </a>
                <a href="index.php?page=doctors" class="nav-link <?php echo $page === 'doctors' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
                    <span>Doctors</span>
                </a>
                <a href="index.php?page=appointments" class="nav-link <?php echo $page === 'appointments' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Appointments</span>
                </a>
                <a href="index.php?page=records" class="nav-link <?php echo $page === 'records' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Medical Records</span>
                </a>
                <a href="index.php?page=prescriptions" class="nav-link <?php echo $page === 'prescriptions' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.5 20.5 21 10a4.95 4.95 0 1 0-7-7L3.5 13.5a4.95 4.95 0 1 0 7 7Z"/><line x1="8.5" y1="8.5" x2="15.5" y2="15.5"/></svg>
                    <span>Prescriptions</span>
                </a>
                <a href="index.php?page=billing" class="nav-link <?php echo $page === 'billing' ? 'active' : ''; ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    <span>Billing</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="admin-profile">
                    <div class="admin-avatar"><?php echo strtoupper(substr($_SESSION["full_name"] ?? "A", 0, 1)); ?></div>
                    <div class="admin-info">
                        <strong><?php echo clean($_SESSION["full_name"] ?? "Admin"); ?></strong>
                        <span>@<?php echo clean($_SESSION["username"] ?? "admin"); ?></span>
                    </div>
                </div>
                <a href="index.php?action=logout" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="menu-toggle" id="menuToggle" aria-label="Toggle Menu">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <div>
                        <h1 class="page-title"><?php echo clean($page_titles[$page][0]); ?></h1>
                        <p class="page-subtitle"><?php echo clean($page_titles[$page][1]); ?></p>
                    </div>
                </div>
                <div class="topbar-right">
                    <span class="date-pill"><?php echo date("D, M j, Y"); ?></span>
                </div>
            </header>

            <main class="content">
                <?php if ($flash_message !== ""): ?>
                    <div class="alert alert-<?php echo $flash_type === 'error' ? 'error' : 'success'; ?>" id="flashAlert">
                        <span><?php echo clean($flash_message); ?></span>
                        <button type="button" class="alert-close" onclick="this.parentElement.remove();">&times;</button>
                    </div>
                <?php endif; ?>

                <?php if ($page === "dashboard"): ?>
                    <!-- =========================================
                         A. DASHBOARD SECTION
                    ========================================== -->
                    <section class="welcome-banner">
                        <div>
                            <span class="welcome-tag">Hospital Operations Portal</span>
                            <h2>Welcome back, <?php echo clean($_SESSION["full_name"] ?? "Administrator"); ?></h2>
                            <p>Monitor patient registrations, doctor availability, upcoming appointments, and billing from one unified workspace.</p>
                        </div>
                        <div class="welcome-actions">
                            <a href="index.php?page=patients" class="btn btn-white">+ Add Patient</a>
                            <a href="index.php?page=appointments" class="btn btn-outline-white">+ Book Appointment</a>
                        </div>
                    </section>

                    <section class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon stat-icon-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            </div>
                            <div class="stat-info">
                                <span class="stat-label">Total Patients</span>
                                <strong class="stat-value"><?php echo (int)$total_patients; ?></strong>
                                <span class="stat-meta">Registered in system</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon stat-icon-teal">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3"/><path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4"/><circle cx="20" cy="10" r="2"/></svg>
                            </div>
                            <div class="stat-info">
                                <span class="stat-label">Total Doctors</span>
                                <strong class="stat-value"><?php echo (int)$total_doctors; ?></strong>
                                <span class="stat-meta"><?php echo (int)$available_doctors; ?> currently available</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon stat-icon-mint">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            </div>
                            <div class="stat-info">
                                <span class="stat-label">Total Appointments</span>
                                <strong class="stat-value"><?php echo (int)$total_appointments; ?></strong>
                                <span class="stat-meta"><?php echo (int)$scheduled_appointments; ?> scheduled</span>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon stat-icon-emerald">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                            </div>
                            <div class="stat-info">
                                <span class="stat-label">Total Bills</span>
                                <strong class="stat-value"><?php echo (int)$total_bills; ?></strong>
                                <span class="stat-meta"><?php echo (int)$pending_bills; ?> pending payment</span>
                            </div>
                        </div>
                    </section>

                    <div class="dashboard-grid">
                        <section class="card">
                            <div class="card-header">
                                <h3>Recent Appointments</h3>
                                <a href="index.php?page=appointments" class="btn btn-sm btn-secondary">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Patient</th>
                                            <th>Doctor</th>
                                            <th>Date &amp; Time</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($recent_appointments && $recent_appointments->num_rows > 0): ?>
                                            <?php while ($row = $recent_appointments->fetch_assoc()): ?>
                                                <tr>
                                                    <td><strong><?php echo clean($row["patient_name"]); ?></strong></td>
                                                    <td>
                                                        <?php echo clean($row["doctor_name"]); ?>
                                                        <small class="text-muted d-block"><?php echo clean($row["specialization"]); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo clean($row["appointment_date"]); ?>
                                                        <small class="text-muted d-block"><?php echo clean(substr($row["appointment_time"], 0, 5)); ?></small>
                                                    </td>
                                                    <td><span class="badge <?php echo get_status_badge_class($row["status"]); ?>"><?php echo clean($row["status"]); ?></span></td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr><td colspan="4" class="empty-state">No appointments scheduled yet.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section class="card">
                            <div class="card-header">
                                <h3>Quick Summary &amp; Shortcuts</h3>
                            </div>
                            <div class="summary-list">
                                <div class="summary-item">
                                    <span>Collected Revenue (Paid)</span>
                                    <strong class="text-green">$<?php echo number_format((float)$paid_revenue, 2); ?></strong>
                                </div>
                                <div class="summary-item">
                                    <span>Outstanding Balance (Pending)</span>
                                    <strong class="text-amber">$<?php echo number_format((float)$pending_revenue, 2); ?></strong>
                                </div>
                            </div>
                            <div class="quick-links">
                                <a href="index.php?page=records" class="quick-link-btn">Add Medical Record</a>
                                <a href="index.php?page=prescriptions" class="quick-link-btn">Write Prescription</a>
                                <a href="index.php?page=billing" class="quick-link-btn">Generate Patient Bill</a>
                                <a href="index.php?page=doctors" class="quick-link-btn">Manage Doctors</a>
                            </div>
                        </section>
                    </div>

                <?php elseif ($page === "patients"): ?>
                    <!-- =========================================
                         B. PATIENT MANAGEMENT SECTION
                    ========================================== -->
                    <section class="card" id="formCard">
                        <div class="card-header">
                            <h3><?php echo $edit_patient ? "Edit Patient #" . (int)$edit_patient["patient_id"] : "Register New Patient"; ?></h3>
                            <?php if ($edit_patient): ?>
                                <a href="index.php?page=patients" class="btn btn-sm btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="index.php?page=patients" class="form-grid">
                            <input type="hidden" name="patient_id" value="<?php echo $edit_patient ? (int)$edit_patient["patient_id"] : 0; ?>">

                            <div class="form-group">
                                <label for="full_name">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" required value="<?php echo clean($edit_patient["full_name"] ?? ""); ?>" placeholder="e.g. Sarah Jenkins">
                            </div>

                            <div class="form-group">
                                <label for="age">Age *</label>
                                <input type="number" id="age" name="age" min="1" max="130" required value="<?php echo clean($edit_patient["age"] ?? ""); ?>" placeholder="e.g. 29">
                            </div>

                            <div class="form-group">
                                <label for="gender">Gender *</label>
                                <select id="gender" name="gender" required>
                                    <?php $sel_gender = $edit_patient["gender"] ?? ""; ?>
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo $sel_gender === "Male" ? "selected" : ""; ?>>Male</option>
                                    <option value="Female" <?php echo $sel_gender === "Female" ? "selected" : ""; ?>>Female</option>
                                    <option value="Other" <?php echo $sel_gender === "Other" ? "selected" : ""; ?>>Other</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="text" id="phone" name="phone" required value="<?php echo clean($edit_patient["phone"] ?? ""); ?>" placeholder="e.g. 555-0101">
                            </div>

                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" required value="<?php echo clean($edit_patient["email"] ?? ""); ?>" placeholder="e.g. patient@email.com">
                            </div>

                            <div class="form-group">
                                <label for="registration_date">Registration Date *</label>
                                <input type="date" id="registration_date" name="registration_date" required value="<?php echo clean($edit_patient["registration_date"] ?? date("Y-m-d")); ?>">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="address">Address *</label>
                                <input type="text" id="address" name="address" required value="<?php echo clean($edit_patient["address"] ?? ""); ?>" placeholder="Street address, city">
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="save_patient" class="btn btn-primary">
                                    <?php echo $edit_patient ? "Update Patient" : "Add Patient"; ?>
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h3>Registered Patients</h3>
                            <form method="GET" action="index.php" class="search-form">
                                <input type="hidden" name="page" value="patients">
                                <input type="text" name="search" value="<?php echo clean($search_patient); ?>" placeholder="Search by ID, name, phone, email...">
                                <button type="submit" class="btn btn-sm btn-primary">Search</button>
                                <?php if ($search_patient !== ""): ?>
                                    <a href="index.php?page=patients" class="btn btn-sm btn-secondary">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Full Name</th>
                                        <th>Age / Gender</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Address</th>
                                        <th>Reg. Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($patients_result && $patients_result->num_rows > 0): ?>
                                        <?php while ($row = $patients_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="id-chip">#P-<?php echo (int)$row["patient_id"]; ?></span></td>
                                                <td><strong><?php echo clean($row["full_name"]); ?></strong></td>
                                                <td><?php echo (int)$row["age"]; ?> yrs / <?php echo clean($row["gender"]); ?></td>
                                                <td><?php echo clean($row["phone"]); ?></td>
                                                <td><?php echo clean($row["email"]); ?></td>
                                                <td><?php echo clean($row["address"]); ?></td>
                                                <td><?php echo clean($row["registration_date"]); ?></td>
                                                <td class="actions-cell">
                                                    <a href="index.php?page=patients&edit_id=<?php echo (int)$row["patient_id"]; ?>" class="btn btn-xs btn-secondary">Edit</a>
                                                    <a href="index.php?page=patients&delete_patient=<?php echo (int)$row["patient_id"]; ?>" class="btn btn-xs btn-danger confirm-delete" data-item="patient record">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="8" class="empty-state">No patients found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                <?php elseif ($page === "doctors"): ?>
                    <!-- =========================================
                         C. DOCTOR MANAGEMENT SECTION
                    ========================================== -->
                    <section class="card" id="formCard">
                        <div class="card-header">
                            <h3><?php echo $edit_doctor ? "Edit Doctor #" . (int)$edit_doctor["doctor_id"] : "Add New Doctor"; ?></h3>
                            <?php if ($edit_doctor): ?>
                                <a href="index.php?page=doctors" class="btn btn-sm btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="index.php?page=doctors" class="form-grid">
                            <input type="hidden" name="doctor_id" value="<?php echo $edit_doctor ? (int)$edit_doctor["doctor_id"] : 0; ?>">

                            <div class="form-group">
                                <label for="doctor_name">Doctor Name *</label>
                                <input type="text" id="doctor_name" name="doctor_name" required value="<?php echo clean($edit_doctor["doctor_name"] ?? ""); ?>" placeholder="e.g. Dr. Emily Carter">
                            </div>

                            <div class="form-group">
                                <label for="specialization">Specialization *</label>
                                <input type="text" id="specialization" name="specialization" required value="<?php echo clean($edit_doctor["specialization"] ?? ""); ?>" placeholder="e.g. Cardiology">
                            </div>

                            <div class="form-group">
                                <label for="doc_phone">Phone Number *</label>
                                <input type="text" id="doc_phone" name="phone" required value="<?php echo clean($edit_doctor["phone"] ?? ""); ?>" placeholder="e.g. 555-0201">
                            </div>

                            <div class="form-group">
                                <label for="doc_email">Email Address *</label>
                                <input type="email" id="doc_email" name="email" required value="<?php echo clean($edit_doctor["email"] ?? ""); ?>" placeholder="e.g. doctor@hospital.com">
                            </div>

                            <div class="form-group">
                                <label for="availability">Availability *</label>
                                <?php $sel_avail = $edit_doctor["availability"] ?? "Available"; ?>
                                <select id="availability" name="availability" required>
                                    <option value="Available" <?php echo $sel_avail === "Available" ? "selected" : ""; ?>>Available</option>
                                    <option value="Busy" <?php echo $sel_avail === "Busy" ? "selected" : ""; ?>>Busy</option>
                                    <option value="On Leave" <?php echo $sel_avail === "On Leave" ? "selected" : ""; ?>>On Leave</option>
                                </select>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="save_doctor" class="btn btn-primary">
                                    <?php echo $edit_doctor ? "Update Doctor" : "Add Doctor"; ?>
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h3>Medical Staff Directory</h3>
                            <form method="GET" action="index.php" class="search-form">
                                <input type="hidden" name="page" value="doctors">
                                <input type="text" name="search" value="<?php echo clean($search_doctor); ?>" placeholder="Search doctor or specialization...">
                                <button type="submit" class="btn btn-sm btn-primary">Search</button>
                                <?php if ($search_doctor !== ""): ?>
                                    <a href="index.php?page=doctors" class="btn btn-sm btn-secondary">Reset</a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Doctor Name</th>
                                        <th>Specialization</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Availability</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($doctors_result && $doctors_result->num_rows > 0): ?>
                                        <?php while ($row = $doctors_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="id-chip">#D-<?php echo (int)$row["doctor_id"]; ?></span></td>
                                                <td><strong><?php echo clean($row["doctor_name"]); ?></strong></td>
                                                <td><?php echo clean($row["specialization"]); ?></td>
                                                <td><?php echo clean($row["phone"]); ?></td>
                                                <td><?php echo clean($row["email"]); ?></td>
                                                <td><span class="badge <?php echo get_status_badge_class($row["availability"]); ?>"><?php echo clean($row["availability"]); ?></span></td>
                                                <td class="actions-cell">
                                                    <a href="index.php?page=doctors&edit_id=<?php echo (int)$row["doctor_id"]; ?>" class="btn btn-xs btn-secondary">Edit</a>
                                                    <a href="index.php?page=doctors&delete_doctor=<?php echo (int)$row["doctor_id"]; ?>" class="btn btn-xs btn-danger confirm-delete" data-item="doctor record">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="empty-state">No doctors found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                <?php elseif ($page === "appointments"): ?>
                    <!-- =========================================
                         D. APPOINTMENT MANAGEMENT SECTION
                    ========================================== -->
                    <section class="card" id="formCard">
                        <div class="card-header">
                            <h3><?php echo $edit_appointment ? "Update Appointment #" . (int)$edit_appointment["appointment_id"] : "Schedule New Appointment"; ?></h3>
                            <?php if ($edit_appointment): ?>
                                <a href="index.php?page=appointments" class="btn btn-sm btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="index.php?page=appointments" class="form-grid">
                            <input type="hidden" name="appointment_id" value="<?php echo $edit_appointment ? (int)$edit_appointment["appointment_id"] : 0; ?>">

                            <div class="form-group">
                                <label for="appt_patient">Patient *</label>
                                <select id="appt_patient" name="patient_id" required>
                                    <option value="">Select Patient</option>
                                    <?php $sel_p = (int)($edit_appointment["patient_id"] ?? 0); ?>
                                    <?php foreach ($patients_list as $p): ?>
                                        <option value="<?php echo (int)$p["patient_id"]; ?>" <?php echo $sel_p === (int)$p["patient_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($p["full_name"]); ?> (#P-<?php echo (int)$p["patient_id"]; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="appt_doctor">Doctor *</label>
                                <select id="appt_doctor" name="doctor_id" required>
                                    <option value="">Select Doctor</option>
                                    <?php $sel_d = (int)($edit_appointment["doctor_id"] ?? 0); ?>
                                    <?php foreach ($doctors_list as $d): ?>
                                        <option value="<?php echo (int)$d["doctor_id"]; ?>" <?php echo $sel_d === (int)$d["doctor_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($d["doctor_name"]); ?> (<?php echo clean($d["specialization"]); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="appointment_date">Appointment Date *</label>
                                <input type="date" id="appointment_date" name="appointment_date" required value="<?php echo clean($edit_appointment["appointment_date"] ?? date("Y-m-d")); ?>">
                            </div>

                            <div class="form-group">
                                <label for="appointment_time">Appointment Time *</label>
                                <input type="time" id="appointment_time" name="appointment_time" required value="<?php echo clean(isset($edit_appointment["appointment_time"]) ? substr($edit_appointment["appointment_time"], 0, 5) : "09:00"); ?>">
                            </div>

                            <div class="form-group">
                                <label for="appt_status">Status *</label>
                                <?php $sel_status = $edit_appointment["status"] ?? "Scheduled"; ?>
                                <select id="appt_status" name="status" required>
                                    <option value="Scheduled" <?php echo $sel_status === "Scheduled" ? "selected" : ""; ?>>Scheduled</option>
                                    <option value="Completed" <?php echo $sel_status === "Completed" ? "selected" : ""; ?>>Completed</option>
                                    <option value="Cancelled" <?php echo $sel_status === "Cancelled" ? "selected" : ""; ?>>Cancelled</option>
                                </select>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="reason">Reason for Visit *</label>
                                <input type="text" id="reason" name="reason" required value="<?php echo clean($edit_appointment["reason"] ?? ""); ?>" placeholder="e.g. Routine checkup, fever consultation">
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="save_appointment" class="btn btn-primary">
                                    <?php echo $edit_appointment ? "Update Appointment" : "Schedule Appointment"; ?>
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h3>All Appointments</h3>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Date</th>
                                        <th>Time</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($appointments_result && $appointments_result->num_rows > 0): ?>
                                        <?php while ($row = $appointments_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="id-chip">#A-<?php echo (int)$row["appointment_id"]; ?></span></td>
                                                <td><strong><?php echo clean($row["patient_name"]); ?></strong></td>
                                                <td>
                                                    <?php echo clean($row["doctor_name"]); ?>
                                                    <small class="text-muted d-block"><?php echo clean($row["specialization"]); ?></small>
                                                </td>
                                                <td><?php echo clean($row["appointment_date"]); ?></td>
                                                <td><?php echo clean(substr($row["appointment_time"], 0, 5)); ?></td>
                                                <td><?php echo clean($row["reason"]); ?></td>
                                                <td><span class="badge <?php echo get_status_badge_class($row["status"]); ?>"><?php echo clean($row["status"]); ?></span></td>
                                                <td class="actions-cell">
                                                    <a href="index.php?page=appointments&edit_id=<?php echo (int)$row["appointment_id"]; ?>" class="btn btn-xs btn-secondary">Edit</a>
                                                    <?php if ($row["status"] !== "Cancelled"): ?>
                                                        <a href="index.php?page=appointments&cancel_appointment=<?php echo (int)$row["appointment_id"]; ?>" class="btn btn-xs btn-warning" onclick="return confirm('Cancel this appointment?');">Cancel</a>
                                                    <?php endif; ?>
                                                    <a href="index.php?page=appointments&delete_appointment=<?php echo (int)$row["appointment_id"]; ?>" class="btn btn-xs btn-danger confirm-delete" data-item="appointment">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="8" class="empty-state">No appointments found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                <?php elseif ($page === "records"): ?>
                    <!-- =========================================
                         E. MEDICAL RECORDS SECTION
                    ========================================== -->
                    <section class="card" id="formCard">
                        <div class="card-header">
                            <h3><?php echo $edit_record ? "Update Medical Record #" . (int)$edit_record["record_id"] : "Add Medical Record"; ?></h3>
                            <?php if ($edit_record): ?>
                                <a href="index.php?page=records" class="btn btn-sm btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="index.php?page=records" class="form-grid">
                            <input type="hidden" name="record_id" value="<?php echo $edit_record ? (int)$edit_record["record_id"] : 0; ?>">

                            <div class="form-group">
                                <label for="rec_patient">Patient *</label>
                                <select id="rec_patient" name="patient_id" required>
                                    <option value="">Select Patient</option>
                                    <?php $sel_p = (int)($edit_record["patient_id"] ?? 0); ?>
                                    <?php foreach ($patients_list as $p): ?>
                                        <option value="<?php echo (int)$p["patient_id"]; ?>" <?php echo $sel_p === (int)$p["patient_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($p["full_name"]); ?> (#P-<?php echo (int)$p["patient_id"]; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="rec_doctor">Attending Doctor</label>
                                <select id="rec_doctor" name="doctor_id">
                                    <option value="">Select Doctor (Optional)</option>
                                    <?php $sel_d = (int)($edit_record["doctor_id"] ?? 0); ?>
                                    <?php foreach ($doctors_list as $d): ?>
                                        <option value="<?php echo (int)$d["doctor_id"]; ?>" <?php echo $sel_d === (int)$d["doctor_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($d["doctor_name"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="record_date">Record Date *</label>
                                <input type="date" id="record_date" name="record_date" required value="<?php echo clean($edit_record["record_date"] ?? date("Y-m-d")); ?>">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="diagnosis">Diagnosis *</label>
                                <input type="text" id="diagnosis" name="diagnosis" required value="<?php echo clean($edit_record["diagnosis"] ?? ""); ?>" placeholder="e.g. Seasonal Flu, Mild Hypertension">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="treatment">Treatment Plan *</label>
                                <textarea id="treatment" name="treatment" rows="2" required placeholder="Describe the prescribed treatment or procedure"><?php echo clean($edit_record["treatment"] ?? ""); ?></textarea>
                            </div>

                            <div class="form-group form-group-full">
                                <label for="notes">Additional Clinical Notes</label>
                                <textarea id="notes" name="notes" rows="2" placeholder="Optional follow-up instructions or observations"><?php echo clean($edit_record["notes"] ?? ""); ?></textarea>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="save_record" class="btn btn-primary">
                                    <?php echo $edit_record ? "Update Medical Record" : "Save Medical Record"; ?>
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h3>Patient Medical History</h3>
                            <form method="GET" action="index.php" class="search-form">
                                <input type="hidden" name="page" value="records">
                                <select name="filter_patient">
                                    <option value="0">All Patients</option>
                                    <?php foreach ($patients_list as $p): ?>
                                        <option value="<?php echo (int)$p["patient_id"]; ?>" <?php echo $filter_patient === (int)$p["patient_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($p["full_name"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                <?php if ($filter_patient > 0): ?>
                                    <a href="index.php?page=records" class="btn btn-sm btn-secondary">Show All</a>
                                <?php endif; ?>
                            </form>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Diagnosis</th>
                                        <th>Treatment</th>
                                        <th>Notes</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($records_result && $records_result->num_rows > 0): ?>
                                        <?php while ($row = $records_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="id-chip">#R-<?php echo (int)$row["record_id"]; ?></span></td>
                                                <td><strong><?php echo clean($row["patient_name"]); ?></strong></td>
                                                <td><?php echo $row["doctor_name"] ? clean($row["doctor_name"]) : "<span class='text-muted'>—</span>"; ?></td>
                                                <td><?php echo clean($row["diagnosis"]); ?></td>
                                                <td><?php echo clean($row["treatment"]); ?></td>
                                                <td><?php echo $row["notes"] !== "" ? clean($row["notes"]) : "<span class='text-muted'>—</span>"; ?></td>
                                                <td><?php echo clean($row["record_date"]); ?></td>
                                                <td class="actions-cell">
                                                    <a href="index.php?page=records&edit_id=<?php echo (int)$row["record_id"]; ?>" class="btn btn-xs btn-secondary">Edit</a>
                                                    <a href="index.php?page=records&delete_record=<?php echo (int)$row["record_id"]; ?>" class="btn btn-xs btn-danger confirm-delete" data-item="medical record">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="8" class="empty-state">No medical records found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                <?php elseif ($page === "prescriptions"): ?>
                    <!-- =========================================
                         F. PRESCRIPTIONS SECTION
                    ========================================== -->
                    <section class="card" id="formCard">
                        <div class="card-header">
                            <h3><?php echo $edit_prescription ? "Update Prescription #" . (int)$edit_prescription["prescription_id"] : "Add New Prescription"; ?></h3>
                            <?php if ($edit_prescription): ?>
                                <a href="index.php?page=prescriptions" class="btn btn-sm btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="index.php?page=prescriptions" class="form-grid">
                            <input type="hidden" name="prescription_id" value="<?php echo $edit_prescription ? (int)$edit_prescription["prescription_id"] : 0; ?>">

                            <div class="form-group">
                                <label for="rx_patient">Patient *</label>
                                <select id="rx_patient" name="patient_id" required>
                                    <option value="">Select Patient</option>
                                    <?php $sel_p = (int)($edit_prescription["patient_id"] ?? 0); ?>
                                    <?php foreach ($patients_list as $p): ?>
                                        <option value="<?php echo (int)$p["patient_id"]; ?>" <?php echo $sel_p === (int)$p["patient_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($p["full_name"]); ?> (#P-<?php echo (int)$p["patient_id"]; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="rx_doctor">Prescribing Doctor</label>
                                <select id="rx_doctor" name="doctor_id">
                                    <option value="">Select Doctor (Optional)</option>
                                    <?php $sel_d = (int)($edit_prescription["doctor_id"] ?? 0); ?>
                                    <?php foreach ($doctors_list as $d): ?>
                                        <option value="<?php echo (int)$d["doctor_id"]; ?>" <?php echo $sel_d === (int)$d["doctor_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($d["doctor_name"]); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="prescribed_date">Prescribed Date *</label>
                                <input type="date" id="prescribed_date" name="prescribed_date" required value="<?php echo clean($edit_prescription["prescribed_date"] ?? date("Y-m-d")); ?>">
                            </div>

                            <div class="form-group">
                                <label for="medicine_name">Medicine Name *</label>
                                <input type="text" id="medicine_name" name="medicine_name" required value="<?php echo clean($edit_prescription["medicine_name"] ?? ""); ?>" placeholder="e.g. Amoxicillin">
                            </div>

                            <div class="form-group">
                                <label for="dosage">Dosage *</label>
                                <input type="text" id="dosage" name="dosage" required value="<?php echo clean($edit_prescription["dosage"] ?? ""); ?>" placeholder="e.g. 500mg twice daily">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="instructions">Instructions *</label>
                                <textarea id="instructions" name="instructions" rows="2" required placeholder="e.g. Take after meals for 7 days"><?php echo clean($edit_prescription["instructions"] ?? ""); ?></textarea>
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="save_prescription" class="btn btn-primary">
                                    <?php echo $edit_prescription ? "Update Prescription" : "Save Prescription"; ?>
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h3>Existing Prescriptions</h3>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Medicine Name</th>
                                        <th>Dosage</th>
                                        <th>Instructions</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($prescriptions_result && $prescriptions_result->num_rows > 0): ?>
                                        <?php while ($row = $prescriptions_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="id-chip">#RX-<?php echo (int)$row["prescription_id"]; ?></span></td>
                                                <td><strong><?php echo clean($row["patient_name"]); ?></strong></td>
                                                <td><?php echo $row["doctor_name"] ? clean($row["doctor_name"]) : "<span class='text-muted'>—</span>"; ?></td>
                                                <td><strong><?php echo clean($row["medicine_name"]); ?></strong></td>
                                                <td><?php echo clean($row["dosage"]); ?></td>
                                                <td><?php echo clean($row["instructions"]); ?></td>
                                                <td><?php echo clean($row["prescribed_date"]); ?></td>
                                                <td class="actions-cell">
                                                    <a href="index.php?page=prescriptions&edit_id=<?php echo (int)$row["prescription_id"]; ?>" class="btn btn-xs btn-secondary">Edit</a>
                                                    <a href="index.php?page=prescriptions&delete_prescription=<?php echo (int)$row["prescription_id"]; ?>" class="btn btn-xs btn-danger confirm-delete" data-item="prescription">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="8" class="empty-state">No prescriptions found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                <?php elseif ($page === "billing"): ?>
                    <!-- =========================================
                         G. BILLING MANAGEMENT SECTION
                    ========================================== -->
                    <section class="billing-summary-grid">
                        <div class="stat-card">
                            <div class="stat-icon stat-icon-green">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <div class="stat-info">
                                <span class="stat-label">Total Paid Amount</span>
                                <strong class="stat-value text-green">$<?php echo number_format((float)$billing_totals["total_paid"], 2); ?></strong>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon stat-icon-amber">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </div>
                            <div class="stat-info">
                                <span class="stat-label">Total Pending Amount</span>
                                <strong class="stat-value text-amber">$<?php echo number_format((float)$billing_totals["total_pending"], 2); ?></strong>
                            </div>
                        </div>
                    </section>

                    <section class="card" id="formCard">
                        <div class="card-header">
                            <h3><?php echo $edit_bill ? "Update Bill #" . (int)$edit_bill["bill_id"] : "Create Patient Bill"; ?></h3>
                            <?php if ($edit_bill): ?>
                                <a href="index.php?page=billing" class="btn btn-sm btn-secondary">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="index.php?page=billing" class="form-grid">
                            <input type="hidden" name="bill_id" value="<?php echo $edit_bill ? (int)$edit_bill["bill_id"] : 0; ?>">

                            <div class="form-group">
                                <label for="bill_patient">Patient *</label>
                                <select id="bill_patient" name="patient_id" required>
                                    <option value="">Select Patient</option>
                                    <?php $sel_p = (int)($edit_bill["patient_id"] ?? 0); ?>
                                    <?php foreach ($patients_list as $p): ?>
                                        <option value="<?php echo (int)$p["patient_id"]; ?>" <?php echo $sel_p === (int)$p["patient_id"] ? "selected" : ""; ?>>
                                            <?php echo clean($p["full_name"]); ?> (#P-<?php echo (int)$p["patient_id"]; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="amount">Amount ($) *</label>
                                <input type="number" id="amount" name="amount" step="0.01" min="0" required value="<?php echo clean($edit_bill["amount"] ?? ""); ?>" placeholder="e.g. 150.00">
                            </div>

                            <div class="form-group">
                                <label for="payment_status">Payment Status *</label>
                                <?php $sel_pay = $edit_bill["payment_status"] ?? "Pending"; ?>
                                <select id="payment_status" name="payment_status" required>
                                    <option value="Pending" <?php echo $sel_pay === "Pending" ? "selected" : ""; ?>>Pending</option>
                                    <option value="Paid" <?php echo $sel_pay === "Paid" ? "selected" : ""; ?>>Paid</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="bill_date">Bill Date *</label>
                                <input type="date" id="bill_date" name="bill_date" required value="<?php echo clean($edit_bill["bill_date"] ?? date("Y-m-d")); ?>">
                            </div>

                            <div class="form-group form-group-full">
                                <label for="bill_description">Bill Description *</label>
                                <input type="text" id="bill_description" name="bill_description" required value="<?php echo clean($edit_bill["bill_description"] ?? ""); ?>" placeholder="e.g. Consultation fee, blood test, room charges">
                            </div>

                            <div class="form-actions">
                                <button type="submit" name="save_bill" class="btn btn-primary">
                                    <?php echo $edit_bill ? "Update Bill" : "Create Bill"; ?>
                                </button>
                            </div>
                        </form>
                    </section>

                    <section class="card">
                        <div class="card-header">
                            <h3>Existing Bills</h3>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Bill ID</th>
                                        <th>Patient</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Bill Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($bills_result && $bills_result->num_rows > 0): ?>
                                        <?php while ($row = $bills_result->fetch_assoc()): ?>
                                            <tr>
                                                <td><span class="id-chip">#B-<?php echo (int)$row["bill_id"]; ?></span></td>
                                                <td><strong><?php echo clean($row["patient_name"]); ?></strong></td>
                                                <td><?php echo clean($row["bill_description"]); ?></td>
                                                <td><strong>$<?php echo number_format((float)$row["amount"], 2); ?></strong></td>
                                                <td><span class="badge <?php echo get_status_badge_class($row["payment_status"]); ?>"><?php echo clean($row["payment_status"]); ?></span></td>
                                                <td><?php echo clean($row["bill_date"]); ?></td>
                                                <td class="actions-cell">
                                                    <?php if ($row["payment_status"] === "Pending"): ?>
                                                        <a href="index.php?page=billing&mark_paid=<?php echo (int)$row["bill_id"]; ?>" class="btn btn-xs btn-primary">Mark Paid</a>
                                                    <?php endif; ?>
                                                    <a href="index.php?page=billing&edit_id=<?php echo (int)$row["bill_id"]; ?>" class="btn btn-xs btn-secondary">Edit</a>
                                                    <a href="index.php?page=billing&delete_bill=<?php echo (int)$row["bill_id"]; ?>" class="btn btn-xs btn-danger confirm-delete" data-item="bill">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="empty-state">No bills created yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                <?php endif; ?>
            </main>
        </div>
    </div>
<?php endif; ?>

<script src="script.js"></script>
</body>
</html>
