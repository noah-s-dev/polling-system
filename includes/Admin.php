<?php
/**
 * Admin Authentication and Management Class
 * 
 * Handles admin login, logout, session management, and admin-related operations
 */

if (!defined('POLLING_SYSTEM')) {
    die('Direct access not permitted');
}

require_once 'Database.php';

class Admin {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Authenticate admin user
     */
    public function login($username, $password) {
        try {
            // Get admin user by username
            $sql = "SELECT id, username, password_hash FROM admin_users WHERE username = ?";
            $admin = $this->db->fetchOne($sql, [$username]);
            
            if (!$admin) {
                return ['success' => false, 'message' => 'Invalid username or password'];
            }
            
            // Verify password
            if (!password_verify($password, $admin['password_hash'])) {
                return ['success' => false, 'message' => 'Invalid username or password'];
            }
            
            // Create session
            $sessionId = $this->createSession($admin['id']);
            
            if ($sessionId) {
                // Update last login
                $this->updateLastLogin($admin['id']);
                
                // Set session variables
                $_SESSION[ADMIN_SESSION_NAME] = $sessionId;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                
                return ['success' => true, 'message' => 'Login successful', 'admin_id' => $admin['id']];
            } else {
                return ['success' => false, 'message' => 'Failed to create session'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Create admin session
     */
    private function createSession($adminId) {
        try {
            $sessionId = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
            
            $sql = "INSERT INTO admin_sessions (id, admin_id, expires_at) VALUES (?, ?, ?)";
            $this->db->execute($sql, [$sessionId, $adminId, $expiresAt]);
            
            return $sessionId;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin($adminId) {
        $sql = "UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = ?";
        $this->db->execute($sql, [$adminId]);
    }
    
    /**
     * Check if admin is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION[ADMIN_SESSION_NAME]) || !isset($_SESSION['admin_id'])) {
            return false;
        }
        
        $sessionId = $_SESSION[ADMIN_SESSION_NAME];
        
        // Check if session exists and is not expired
        $sql = "SELECT admin_id FROM admin_sessions WHERE id = ? AND expires_at > NOW()";
        $session = $this->db->fetchOne($sql, [$sessionId]);
        
        if (!$session) {
            $this->logout();
            return false;
        }
        
        // Extend session if it's still valid
        $this->extendSession($sessionId);
        
        return true;
    }
    
    /**
     * Extend session expiration
     */
    private function extendSession($sessionId) {
        $newExpiresAt = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
        $sql = "UPDATE admin_sessions SET expires_at = ? WHERE id = ?";
        $this->db->execute($sql, [$newExpiresAt, $sessionId]);
    }
    
    /**
     * Logout admin user
     */
    public function logout() {
        if (isset($_SESSION[ADMIN_SESSION_NAME])) {
            // Delete session from database
            $sql = "DELETE FROM admin_sessions WHERE id = ?";
            $this->db->execute($sql, [$_SESSION[ADMIN_SESSION_NAME]]);
        }
        
        // Clear session variables
        unset($_SESSION[ADMIN_SESSION_NAME]);
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_username']);
        
        return true;
    }
    
    /**
     * Get current admin info
     */
    public function getCurrentAdmin() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $sql = "SELECT id, username, email, created_at, last_login FROM admin_users WHERE id = ?";
        return $this->db->fetchOne($sql, [$_SESSION['admin_id']]);
    }
    
    /**
     * Change admin password
     */
    public function changePassword($currentPassword, $newPassword) {
        if (!$this->isLoggedIn()) {
            return ['success' => false, 'message' => 'Not logged in'];
        }
        
        try {
            // Get current admin
            $admin = $this->getCurrentAdmin();
            $sql = "SELECT password_hash FROM admin_users WHERE id = ?";
            $result = $this->db->fetchOne($sql, [$admin['id']]);
            
            // Verify current password
            if (!password_verify($currentPassword, $result['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Update password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $sql = "UPDATE admin_users SET password_hash = ? WHERE id = ?";
            $this->db->execute($sql, [$newPasswordHash, $admin['id']]);
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to change password: ' . $e->getMessage()];
        }
    }
    
    /**
     * Clean up expired sessions
     */
    public function cleanupExpiredSessions() {
        $sql = "DELETE FROM admin_sessions WHERE expires_at < NOW()";
        $this->db->execute($sql);
    }
    
    /**
     * Generate CSRF token
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken($token) {
        return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
}
?>

