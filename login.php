<?php
session_start();

// ------------------------------
// DATABASE CONNECTION
// ------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "hotel_appointment_system";  // <-- change this

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

// ------------------------------
// LOGIN PROCESS
// ------------------------------
$login_error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["Fullname"]);
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);

    if (empty($username) || empty($email) || empty($password)) {
        $login_error = "All fields are required";
    } else {
        // Query database
        $sql = "SELECT * FROM users WHERE fullname=? AND email=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            // Verify password (assuming hashed pw)
            if (password_verify($password, $row["password"])) {

                $_SESSION["user"] = $row["fullname"]; 
                
                header("Location: captcha.html");
                exit;
            
            } else {
                $login_error = "Incorrect password";
            }
        } else {
            $login_error = "Account not found";
        }
    }
}
?>
