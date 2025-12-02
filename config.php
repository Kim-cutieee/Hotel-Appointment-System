<?php
// config.php - Database connection setup

class Database {
    // CHANGE THESE VALUES TO YOUR ACTUAL CREDENTIALS
    private $host = "localhost"; 
    private $db_name = "your_database_name";
    private $username = "your_db_username";
    private $password = "your_db_password";
    public $conn;

    /**
     * Creates and returns a PDO database connection object.
     * @return PDO
     */
    public function getConnection() {
        $this->conn = null;

        try {
            // Data Source Name (DSN) string
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            
            $this->conn = new PDO($dsn, $this->username, $this->password);
            
            // Critical PDO setting: Enable exceptions on error
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Recommended setting: Disable emulated prepared statements
            $this->conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); 
            
        } catch(PDOException $exception) {
            // Log the detailed error message
            error_log("Connection error in Database class: " . $exception->getMessage());
            // This exception will be caught in process_booking.php
            $this->conn = null; 
        }
        
        return $this->conn;
    }
}
?>