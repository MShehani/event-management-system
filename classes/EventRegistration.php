<?php
/**
 * EventRegistration class
 * Handles event registration operations and database interactions
 */
class EventRegistration {
    private $id;
    private $eventId;
    private $userId;
    private $registrationDate;
    private $status;
    private $paymentStatus;
    private $notes;
    private $createdAt;
    private $updatedAt;
    private $db;
    
    // Additional properties for joined data
    public $userFirstName;
    public $userLastName;
    public $userEmail;
    public $eventTitle;
    public $eventDate;
    public $eventTime;
    public $eventLocation;
    
    /**
     * Constructor
     * @param Database $database
     */
    public function __construct(Database $database) {
        $this->db = $database;
        $this->status = 'confirmed';
        $this->paymentStatus = 'pending';
        $this->registrationDate = date('Y-m-d H:i:s');
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getEventId() { return $this->eventId; }
    public function getUserId() { return $this->userId; }
    public function getRegistrationDate() { return $this->registrationDate; }
    public function getStatus() { return $this->status; }
    public function getPaymentStatus() { return $this->paymentStatus; }
    public function getNotes() { return $this->notes; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }
    
    // Setters with validation
    public function setEventId($eventId) {
        if (!is_numeric($eventId) || $eventId <= 0) {
            throw new Exception("Invalid event ID");
        }
        $this->eventId = (int)$eventId;
    }
    
    public function setUserId($userId) {
        if (!is_numeric($userId) || $userId <= 0) {
            throw new Exception("Invalid user ID");
        }
        $this->userId = (int)$userId;
    }
    
    public function setStatus($status) {
        $allowedStatuses = ['confirmed', 'cancelled', 'waitlist', 'attended'];
        if (!in_array($status, $allowedStatuses)) {
            throw new Exception("Invalid status. Allowed: " . implode(', ', $allowedStatuses));
        }
        $this->status = $status;
    }
    
    public function setPaymentStatus($paymentStatus) {
        $allowedStatuses = ['pending', 'paid', 'failed', 'refunded'];
        if (!in_array($paymentStatus, $allowedStatuses)) {
            throw new Exception("Invalid payment status. Allowed: " . implode(', ', $allowedStatuses));
        }
        $this->paymentStatus = $paymentStatus;
    }
    
    public function setNotes($notes) {
        $this->notes = trim($notes);
    }
    
    /**
     * Register user for event
     * @return bool
     * @throws Exception
     */
    public function register() {
        // Check if user is already registered for this event
        if ($this->isUserRegistered($this->userId, $this->eventId)) {
            throw new Exception("User is already registered for this event");
        }
        
        // Check if event has available spots
        $event = Event::findById($this->eventId, $this->db);
        if (!$event) {
            throw new Exception("Event not found");
        }
        
        if (!$event->hasAvailableSpots()) {
            $this->status = 'waitlist';
        }
        
        return $this->save();
    }
    
    /**
     * Save registration to database (Create/Update)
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
            throw new Exception("Failed to save registration: " . $e->getMessage());
        }
    }
    
    /**
     * Create new registration
     * @return bool
     */
    private function create() {
        $query = "INSERT INTO event_registrations (event_id, user_id, registration_date, status, payment_status, notes, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $this->eventId,
            $this->userId,
            $this->registrationDate,
            $this->status,
            $this->paymentStatus,
            $this->notes
        ];
        
        $stmt = $this->db->query($query, $params);
        $this->id = $this->db->lastInsertId();
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Update existing registration
     * @return bool
     */
    private function update() {
        $query = "UPDATE event_registrations SET 
                    status = ?, payment_status = ?, notes = ?, updated_at = NOW() 
                  WHERE id = ?";
        
        $params = [
            $this->status,
            $this->paymentStatus,
            $this->notes,
            $this->id
        ];
        
        $stmt = $this->db->query($query, $params);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Cancel registration
     * @return bool
     */
    public function cancel() {
        $this->status = 'cancelled';
        return $this->save();
    }
    
    /**
     * Delete registration
     * @return bool
     */
    public function delete() {
        if (!$this->id) {
            throw new Exception("Cannot delete registration: No ID specified");
        }
        
        $query = "DELETE FROM event_registrations WHERE id = ?";
        $stmt = $this->db->query($query, [$this->id]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Find registration by ID
     * @param int $id
     * @param Database $db
     * @return EventRegistration|null
     */
    public static function findById($id, Database $db) {
        $query = "SELECT * FROM event_registrations WHERE id = ?";
        $stmt = $db->query($query, [$id]);
        $regData = $stmt->fetch();
        
        if (!$regData) {
            return null;
        }
        
        $registration = new self($db);
        $registration->populateFromArray($regData);
        
        return $registration;
    }
    
    /**
     * Get registrations by event
     * @param int $eventId
     * @param Database $db
     * @param string $status
     * @return array
     */
    public static function getByEvent($eventId, Database $db, $status = null) {
        $query = "SELECT er.*, u.first_name, u.last_name, u.email 
                  FROM event_registrations er 
                  JOIN users u ON er.user_id = u.id 
                  WHERE er.event_id = ?";
        
        $params = [$eventId];
        if ($status) {
            $query .= " AND er.status = ?";
            $params[] = $status;
        }
        
        $query .= " ORDER BY er.created_at ASC";
        
        $stmt = $db->query($query, $params);
        $registrations = [];
        
        while ($regData = $stmt->fetch()) {
            $registration = new self($db);
            $registration->populateFromArray($regData);
            $registration->userFirstName = $regData['first_name'];
            $registration->userLastName = $regData['last_name'];
            $registration->userEmail = $regData['email'];
            $registrations[] = $registration;
        }
        
        return $registrations;
    }
    
    /**
     * Get registrations by user
     * @param int $userId
     * @param Database $db
     * @return array
     */
    public static function getByUser($userId, Database $db) {
        $query = "SELECT er.*, e.title, e.event_date, e.event_time, e.location 
                  FROM event_registrations er 
                  JOIN events e ON er.event_id = e.id 
                  WHERE er.user_id = ? 
                  ORDER BY e.event_date ASC";
        
        $stmt = $db->query($query, [$userId]);
        $registrations = [];
        
        while ($regData = $stmt->fetch()) {
            $registration = new self($db);
            $registration->populateFromArray($regData);
            $registration->eventTitle = $regData['title'];
            $registration->eventDate = $regData['event_date'];
            $registration->eventTime = $regData['event_time'];
            $registration->eventLocation = $regData['location'];
            $registrations[] = $registration;
        }
        
        return $registrations;
    }
    
    /**
     * Check if user is registered for an event
     * @param int $userId
     * @param int $eventId
     * @return bool
     */
    private function isUserRegistered($userId, $eventId) {
        $query = "SELECT COUNT(*) FROM event_registrations WHERE user_id = ? AND event_id = ? AND status != 'cancelled'";
        $stmt = $this->db->query($query, [$userId, $eventId]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Get registration statistics for an event
     * @param int $eventId
     * @param Database $db
     * @return array
     */
    public static function getEventStatistics($eventId, Database $db) {
        $stats = [];
        
        // Total registrations
        $query = "SELECT COUNT(*) FROM event_registrations WHERE event_id = ?";
        $stmt = $db->query($query, [$eventId]);
        $stats['total'] = $stmt->fetchColumn();
        
        // Confirmed registrations
        $query = "SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'confirmed'";
        $stmt = $db->query($query, [$eventId]);
        $stats['confirmed'] = $stmt->fetchColumn();
        
        // Waitlist
        $query = "SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'waitlist'";
        $stmt = $db->query($query, [$eventId]);
        $stats['waitlist'] = $stmt->fetchColumn();
        
        // Cancelled
        $query = "SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'cancelled'";
        $stmt = $db->query($query, [$eventId]);
        $stats['cancelled'] = $stmt->fetchColumn();
        
        return $stats;
    }
    
    /**
     * Populate object from array
     * @param array $data
     */
    private function populateFromArray($data) {
        $this->id = $data['id'];
        $this->eventId = $data['event_id'];
        $this->userId = $data['user_id'];
        $this->registrationDate = $data['registration_date'];
        $this->status = $data['status'];
        $this->paymentStatus = $data['payment_status'];
        $this->notes = $data['notes'];
        $this->createdAt = $data['created_at'];
        $this->updatedAt = $data['updated_at'] ?? null;
    }
}
?>
