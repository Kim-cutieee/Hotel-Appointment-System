<?php
require_once "config.php";

try {
    // Sample query
    $sql = "SELECT id, name, email FROM users";
    $stmt = $pdo->query($sql);
    
    if($stmt->rowCount() > 0) {
        while($row = $stmt->fetch()) {
            echo "ID: " . $row['id'] . " - Name: " . $row['name'] . "<br>";
        }
    } else {
        echo "No records found";
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Close connection
unset($pdo);
?>
