<?php
/**
 * Database Configuration
 * FlowDesk - Task Delegation and Tracking System
 */

class Database {
    private $host = 'localhost';
    private $port = '3306';  // MySQL port (standard is 3306, XAMPP default)
    private $db_name = 'flowdesk';
    private $username = 'root';
    private $password = '';  // Empty password for XAMPP default
    private $conn;
    
    // Store last error for debugging
    private $lastError = null;

    /**
     * Get database connection
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            // Store error for debugging
            $this->lastError = $e->getMessage();
            
            // Log error for debugging
            error_log("Database Connection Error: " . $e->getMessage());
            error_log("Host: " . $this->host . ", Database: " . $this->db_name . ", Username: " . $this->username);
            
            // In development, you might want to see the error
            // In production, return null silently
            if (ini_get('display_errors')) {
                error_log("Full error details: " . print_r($e, true));
            }
        }

        return $this->conn;
    }
    
    /**
     * Get last error message
     * @return string|null
     */
    public function getLastError() {
        return $this->lastError;
    }
    
    /**
     * Test database connection
     * @return array
     */
    public function testConnection() {
        $conn = $this->getConnection();
        if ($conn) {
            try {
                $stmt = $conn->query("SELECT 1");
                return ['success' => true, 'message' => 'Database connection successful'];
            } catch(PDOException $e) {
                return ['success' => false, 'message' => 'Database query failed: ' . $e->getMessage()];
            }
        } else {
            $error = $this->getLastError() ?: 'Unknown error';
            return ['success' => false, 'message' => 'Failed to establish database connection: ' . $error];
        }
    }
}
?>

