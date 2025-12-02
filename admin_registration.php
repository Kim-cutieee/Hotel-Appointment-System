<?php
session_start();

// --------------------------------------
// DB CONNECTION
// --------------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "hotel_appointment_system";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --------------------------------------
// FORM SUBMISSION
// --------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $fullname = trim($_POST["adminName"]);
    $email = trim($_POST["adminEmail"]);
    $password = trim($_POST["adminPassword"]);
    $confirm = trim($_POST["adminConfirm"]);

    if ($password !== $confirm) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit;
    }

    // Hash password
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    // Insert into DB
    $sql = "INSERT INTO admins (fullname, email, password) VALUES (?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $fullname, $email, $hashed);

    if ($stmt->execute()) {
        echo "<script>alert('Admin registered successfully!'); window.location.href='maindashboard.html';</script>";
    } else {
        echo "<script>alert('Error registering admin.'); window.history.back();</script>";
    }
}
?>
