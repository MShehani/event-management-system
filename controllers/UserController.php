<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Admin.php';

/**
 * UserController class
 * Handles user-related operations and authentication
 */
class UserController {
    private $db;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Register a new user
     * @param array $data
     * @return array
     */
    public function register($data) {
        try {
            $user = new User($this->db);
            
            $user->setUsername($data['username']);
            $user->setPassword($data['password']);
            $user->setFirstName($data['first_name']);
            $user->setLastName($data['last_name']);
            $user->setEmail($data['email']);
            $user->setPhone($data['phone']);
            
            if ($user->save()) {
                return [
                    'success' => true,
                    'message' => 'User registered successfully',
                    'user_id' => $user->getId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to register user'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Authenticate user login
     * @param string $username
     * @param string $password
     * @return array
     */
    public function login($username, $password) {
        try {
            $user = User::authenticate($username, $password, $this->db);
            
            if ($user) {
                // Start session and store user data
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['user_id'] = $user->getId();
                $_SESSION['username'] = $user->getUsername();
                $_SESSION['user_type'] = $user->getUserType();
                $_SESSION['full_name'] = $user->getFullName();
                
                // Update last login for admin users
                if ($user instanceof Admin) {
                    $user->updateLastLogin();
                }
                
                return [
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => [
                        'id' => $user->getId(),
                        'username' => $user->getUsername(),
                        'full_name' => $user->getFullName(),
                        'user_type' => $user->getUserType()
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Invalid username or password'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Login failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Logout user
     * @return array
     */
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();
        
        return [
            'success' => true,
            'message' => 'Logged out successfully'
        ];
    }
    
    /**
     * Update user profile
     * @param int $userId
     * @param array $data
     * @return array
     */
    public function updateProfile($userId, $data) {
        try {
            $user = User::findById($userId, $this->db);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            // Update only provided fields
            if (isset($data['first_name'])) {
                $user->setFirstName($data['first_name']);
            }
            if (isset($data['last_name'])) {
                $user->setLastName($data['last_name']);
            }
            if (isset($data['email'])) {
                $user->setEmail($data['email']);
            }
            if (isset($data['phone'])) {
                $user->setPhone($data['phone']);
            }
            
            if ($user->save()) {
                return [
                    'success' => true,
                    'message' => 'Profile updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update profile'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user profile
     * @param int $userId
     * @return array
     */
    public function getProfile($userId) {
        try {
            $user = User::findById($userId, $this->db);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            return [
                'success' => true,
                'user' => [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'first_name' => $user->getFirstName(),
                    'last_name' => $user->getLastName(),
                    'email' => $user->getEmail(),
                    'phone' => $user->getPhone(),
                    'user_type' => $user->getUserType(),
                    'is_active' => $user->getIsActive(),
                    'created_at' => $user->getCreatedAt()
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get all users (admin only)
     * @return array
     */
    public function getAllUsers() {
        try {
            $users = User::getAll($this->db);
            $userList = [];
            
            foreach ($users as $user) {
                $userList[] = [
                    'id' => $user->getId(),
                    'username' => $user->getUsername(),
                    'full_name' => $user->getFullName(),
                    'email' => $user->getEmail(),
                    'user_type' => $user->getUserType(),
                    'is_active' => $user->getIsActive(),
                    'created_at' => $user->getCreatedAt()
                ];
            }
            
            return [
                'success' => true,
                'users' => $userList
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete user (admin only)
     * @param int $userId
     * @return array
     */
    public function deleteUser($userId) {
        try {
            $user = User::findById($userId, $this->db);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            if ($user->delete()) {
                return [
                    'success' => true,
                    'message' => 'User deleted successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to delete user'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public function isLoggedIn() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Check if user is admin
     * @return bool
     */
    public function isAdmin() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
    }
    
    /**
     * Get current user ID from session
     * @return int|null
     */
    public function getCurrentUserId() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get user by ID
     * @param int $userId
     * @return array|null
     */
    public function getUserById($userId) {
        try {
            $user = User::findById($userId, $this->db);
            
            if (!$user) {
                return null;
            }
            
            return [
                'id' => $user->getId(),
                'username' => $user->getUsername(),
                'first_name' => $user->getFirstName(),
                'last_name' => $user->getLastName(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
                'user_type' => $user->getUserType(),
                'status' => $user->getIsActive() ? 'active' : 'inactive',
                'created_at' => $user->getCreatedAt(),
                'last_login' => null // Will implement this later
            ];
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Update user information
     * @param array $data
     * @return array
     */
    public function updateUser($data) {
        try {
            $user = User::findById($data['id'], $this->db);
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found'
                ];
            }
            
            // Update user properties
            $user->setUsername($data['username']);
            $user->setFirstName($data['first_name']);
            $user->setLastName($data['last_name']);
            $user->setEmail($data['email']);
            $user->setPhone($data['phone'] ?? '');
            
            // Update password if provided
            if (isset($data['password']) && !empty($data['password'])) {
                $user->setPassword($data['password']);
            }
            
            // Update status
            if (isset($data['status'])) {
                $user->setIsActive($data['status'] === 'active');
            }
            
            // Note: user_type update would require additional implementation
            // For now, we'll handle this with a direct database update if needed
            
            if ($user->save()) {
                // Handle user_type update separately if provided
                if (isset($data['user_type'])) {
                    $query = "UPDATE users SET user_type = ? WHERE id = ?";
                    $this->db->query($query, [$data['user_type'], $data['id']]);
                }
                
                return [
                    'success' => true,
                    'message' => 'User updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update user'
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get user event count
     * @param int $userId
     * @return int
     */
    public function getUserEventCount($userId) {
        try {
            $query = "SELECT COUNT(*) as count FROM event_registrations WHERE user_id = ?";
            $stmt = $this->db->query($query, [$userId]);
            $result = $stmt->fetch();
            
            return $result ? (int)$result['count'] : 0;
        } catch (Exception $e) {
            return 0;
        }
    }
}
?>
