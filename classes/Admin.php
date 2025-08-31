<?php
require_once 'User.php';

/**
 * Admin class - extends User
 * Handles administrator operations with elevated privileges
 */
class Admin extends User {
    protected $adminLevel;
    protected $lastLogin;
    
    /**
     * Constructor
     * @param Database $database
     */
    public function __construct(Database $database) {
        parent::__construct($database);
        $this->userType = 'admin';
        $this->adminLevel = 1; // Default admin level
    }
    
    // Additional getters
    public function getAdminLevel() { return $this->adminLevel; }
    public function getLastLogin() { return $this->lastLogin; }
    
    // Additional setters
    public function setAdminLevel($level) {
        if ($level < 1 || $level > 5) {
            throw new Exception("Admin level must be between 1 and 5");
        }
        $this->adminLevel = $level;
    }
    
    /**
     * Update last login time
     */
    public function updateLastLogin() {
        $query = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $this->db->query($query, [$this->id]);
        $this->lastLogin = date('Y-m-d H:i:s');
    }
    
    /**
     * Create new admin (override parent create method)
     * @return bool
     */
    protected function create() {
        $query = "INSERT INTO users (username, password, first_name, last_name, email, phone, user_type, admin_level, is_active, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $this->username,
            $this->password,
            $this->firstName,
            $this->lastName,
            $this->email,
            $this->phone,
            $this->userType,
            $this->adminLevel,
            $this->isActive
        ];
        
        $stmt = $this->db->query($query, $params);
        $this->id = $this->db->lastInsertId();
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Update existing admin (override parent update method)
     * @return bool
     */
    protected function update() {
        $query = "UPDATE users SET 
                    username = ?, first_name = ?, last_name = ?, email = ?, phone = ?, 
                    admin_level = ?, is_active = ?, updated_at = NOW() 
                  WHERE id = ?";
        
        $params = [
            $this->username,
            $this->firstName,
            $this->lastName,
            $this->email,
            $this->phone,
            $this->adminLevel,
            $this->isActive,
            $this->id
        ];
        
        $stmt = $this->db->query($query, $params);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Get all admins
     * @param Database $db
     * @return array
     */
    public static function getAllAdmins(Database $db) {
        $query = "SELECT * FROM users WHERE user_type = 'admin' ORDER BY admin_level DESC, created_at DESC";
        $stmt = $db->query($query);
        $admins = [];
        
        while ($adminData = $stmt->fetch()) {
            $admin = new self($db);
            $admin->populateFromArray($adminData);
            $admins[] = $admin;
        }
        
        return $admins;
    }
    
    /**
     * Delete user (admin can delete any user)
     * @param int $userId
     * @return bool
     */
    public function deleteUser($userId) {
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = $this->db->query($query, [$userId]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Activate/Deactivate user
     * @param int $userId
     * @param bool $status
     * @return bool
     */
    public function setUserStatus($userId, $status) {
        $query = "UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->query($query, [(bool)$status, $userId]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Get user statistics
     * @return array
     */
    public function getUserStatistics() {
        $stats = [];
        
        // Total users
        $query = "SELECT COUNT(*) as total FROM users WHERE user_type = 'user'";
        $stmt = $this->db->query($query);
        $stats['total_users'] = $stmt->fetchColumn();
        
        // Active users
        $query = "SELECT COUNT(*) as active FROM users WHERE user_type = 'user' AND is_active = 1";
        $stmt = $this->db->query($query);
        $stats['active_users'] = $stmt->fetchColumn();
        
        // Total admins
        $query = "SELECT COUNT(*) as total FROM users WHERE user_type = 'admin'";
        $stmt = $this->db->query($query);
        $stats['total_admins'] = $stmt->fetchColumn();
        
        return $stats;
    }
    
    /**
     * Populate object from array (override to include admin fields)
     * @param array $data
     */
    protected function populateFromArray($data) {
        parent::populateFromArray($data);
        $this->adminLevel = $data['admin_level'] ?? 1;
        $this->lastLogin = $data['last_login'] ?? null;
    }
}
?>
