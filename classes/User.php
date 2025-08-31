<?php
require_once 'Person.php';

/**
 * User class - extends Person
 * Handles regular user operations and authentication
 */
class User extends Person {
    protected $username;
    protected $password;
    protected $isActive;
    protected $userType;
    
    /**
     * Constructor
     * @param Database $database
     */
    public function __construct(Database $database) {
        parent::__construct($database);
        $this->userType = 'user';
        $this->isActive = true;
    }
    
    // Additional getters
    public function getUsername() { return $this->username; }
    public function getIsActive() { return $this->isActive; }
    public function getUserType() { return $this->userType; }
    
    // Additional setters
    public function setUsername($username) {
        $this->username = $this->validateUsername($username);
    }
    
    public function setPassword($password) {
        $this->password = $this->hashPassword($password);
    }
    
    public function setIsActive($isActive) {
        $this->isActive = (bool)$isActive;
    }
    
    /**
     * Validate username
     * @param string $username
     * @return string
     * @throws Exception
     */
    protected function validateUsername($username) {
        if (empty($username) || strlen($username) < 3) {
            throw new Exception("Username must be at least 3 characters long");
        }
        
        // Check if username already exists
        if ($this->usernameExists($username)) {
            throw new Exception("Username already exists");
        }
        
        return trim($username);
    }
    
    /**
     * Hash password
     * @param string $password
     * @return string
     * @throws Exception
     */
    protected function hashPassword($password) {
        if (strlen($password) < 6) {
            throw new Exception("Password must be at least 6 characters long");
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    /**
     * Check if username exists
     * @param string $username
     * @return bool
     */
    private function usernameExists($username) {
        $query = "SELECT COUNT(*) FROM users WHERE username = ? AND id != ?";
        $stmt = $this->db->query($query, [$username, $this->id ?? 0]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Save user to database (Create/Update)
     * @return bool
     */
    public function save() {
        try {
            if ($this->id) {
                return $this->update();
            } else {
                return $this->create();
            }
        } catch (Exception $e) {
            throw new Exception("Failed to save user: " . $e->getMessage());
        }
    }
    
    /**
     * Create new user
     * @return bool
     */
    private function create() {
        $query = "INSERT INTO users (username, password, first_name, last_name, email, phone, user_type, is_active, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $this->username,
            $this->password,
            $this->firstName,
            $this->lastName,
            $this->email,
            $this->phone,
            $this->userType,
            $this->isActive
        ];
        
        $stmt = $this->db->query($query, $params);
        $this->id = $this->db->lastInsertId();
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Update existing user
     * @return bool
     */
    private function update() {
        $query = "UPDATE users SET 
                    username = ?, first_name = ?, last_name = ?, email = ?, phone = ?, 
                    is_active = ?, updated_at = NOW() 
                  WHERE id = ?";
        
        $params = [
            $this->username,
            $this->firstName,
            $this->lastName,
            $this->email,
            $this->phone,
            $this->isActive,
            $this->id
        ];
        
        $stmt = $this->db->query($query, $params);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Delete user
     * @return bool
     */
    public function delete() {
        if (!$this->id) {
            throw new Exception("Cannot delete user: No ID specified");
        }
        
        $query = "DELETE FROM users WHERE id = ?";
        $stmt = $this->db->query($query, [$this->id]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Find user by ID
     * @param int $id
     * @param Database $db
     * @return User|null
     */
    public static function findById($id, Database $db) {
        $query = "SELECT * FROM users WHERE id = ?";
        $stmt = $db->query($query, [$id]);
        $userData = $stmt->fetch();
        
        if (!$userData) {
            return null;
        }
        
        $user = new self($db);
        $user->populateFromArray($userData);
        
        return $user;
    }
    
    /**
     * Find user by username
     * @param string $username
     * @param Database $db
     * @return User|null
     */
    public static function findByUsername($username, Database $db) {
        $query = "SELECT * FROM users WHERE username = ?";
        $stmt = $db->query($query, [$username]);
        $userData = $stmt->fetch();
        
        if (!$userData) {
            return null;
        }
        
        $user = new self($db);
        $user->populateFromArray($userData);
        
        return $user;
    }
    
    /**
     * Get all users
     * @param Database $db
     * @return array
     */
    public static function getAll(Database $db) {
        $query = "SELECT * FROM users ORDER BY created_at DESC";
        $stmt = $db->query($query);
        $users = [];
        
        while ($userData = $stmt->fetch()) {
            $user = new self($db);
            $user->populateFromArray($userData);
            $users[] = $user;
        }
        
        return $users;
    }
    
    /**
     * Authenticate user
     * @param string $username
     * @param string $password
     * @param Database $db
     * @return User|null
     */
    public static function authenticate($username, $password, Database $db) {
        $user = self::findByUsername($username, $db);
        
        if ($user && password_verify($password, $user->password) && $user->isActive) {
            return $user;
        }
        
        return null;
    }
    
    /**
     * Populate object from array
     * @param array $data
     */
    protected function populateFromArray($data) {
        $this->id = $data['id'];
        $this->username = $data['username'];
        $this->password = $data['password'];
        $this->firstName = $data['first_name'];
        $this->lastName = $data['last_name'];
        $this->email = $data['email'];
        $this->phone = $data['phone'];
        $this->userType = $data['user_type'];
        $this->isActive = (bool)$data['is_active'];
        $this->createdAt = $data['created_at'];
        $this->updatedAt = $data['updated_at'] ?? null;
    }
}
?>
