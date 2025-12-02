<?php
$servername = "localhost";
$username = "root";   // default username for XAMPP
$password = "";       // default password for XAMPP is empty
$dbname = "test";     // replace with your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
echo "Connected successfully";
?>