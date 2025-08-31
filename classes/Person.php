<?php
/**
 * Base Person class
 * Parent class for User, Admin, and other person-related classes
 */
abstract class Person {
    protected $id;
    protected $firstName;
    protected $lastName;
    protected $email;
    protected $phone;
    protected $createdAt;
    protected $updatedAt;
    protected $db;
    
    /**
     * Constructor
     * @param Database $database
     */
    public function __construct(Database $database) {
        $this->db = $database;
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getFirstName() { return $this->firstName; }
    public function getLastName() { return $this->lastName; }
    public function getFullName() { return $this->firstName . ' ' . $this->lastName; }
    public function getEmail() { return $this->email; }
    public function getPhone() { return $this->phone; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }
    
    // Setters
    public function setFirstName($firstName) { 
        $this->firstName = $this->validateName($firstName); 
    }
    
    public function setLastName($lastName) { 
        $this->lastName = $this->validateName($lastName); 
    }
    
    public function setEmail($email) { 
        $this->email = $this->validateEmail($email); 
    }
    
    public function setPhone($phone) { 
        $this->phone = $this->validatePhone($phone); 
    }
    
    /**
     * Validate name (first name or last name)
     * @param string $name
     * @return string
     * @throws Exception
     */
    protected function validateName($name) {
        if (empty($name) || strlen($name) < 2) {
            throw new Exception("Name must be at least 2 characters long");
        }
        return trim($name);
    }
    
    /**
     * Validate email address
     * @param string $email
     * @return string
     * @throws Exception
     */
    protected function validateEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }
        return trim($email);
    }
    
    /**
     * Validate phone number
     * @param string $phone
     * @return string
     * @throws Exception
     */
    protected function validatePhone($phone) {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) < 10) {
            throw new Exception("Phone number must be at least 10 digits");
        }
        return $phone;
    }
    
    /**
     * Abstract method to be implemented by child classes
     */
    abstract public function save();
    abstract public function delete();
    abstract public static function findById($id, Database $db);
}
?>
