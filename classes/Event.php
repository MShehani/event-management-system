<?php
/**
 * Event class
 * Handles event operations and database interactions
 */
class Event {
    private $id;
    private $title;
    private $description;
    private $eventDate;
    private $eventTime;
    private $location;
    private $maxAttendees;
    private $currentAttendees;
    private $ticketPrice;
    private $category;
    private $status;
    private $createdBy;
    private $createdAt;
    private $updatedAt;
    private $db;
    
    /**
     * Constructor
     * @param Database $database
     */
    public function __construct(Database $database) {
        $this->db = $database;
        $this->status = 'active';
        $this->currentAttendees = 0;
        $this->ticketPrice = 0.00;
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getTitle() { return $this->title; }
    public function getDescription() { return $this->description; }
    public function getEventDate() { return $this->eventDate; }
    public function getEventTime() { return $this->eventTime; }
    public function getLocation() { return $this->location; }
    public function getMaxAttendees() { return $this->maxAttendees; }
    public function getCurrentAttendees() { return $this->currentAttendees; }
    public function getTicketPrice() { return $this->ticketPrice; }
    public function getCategory() { return $this->category; }
    public function getStatus() { return $this->status; }
    public function getCreatedBy() { return $this->createdBy; }
    public function getCreatedAt() { return $this->createdAt; }
    public function getUpdatedAt() { return $this->updatedAt; }
    
    // Setters with validation
    public function setTitle($title) {
        if (empty($title) || strlen($title) < 3) {
            throw new Exception("Event title must be at least 3 characters long");
        }
        $this->title = trim($title);
    }
    
    public function setDescription($description) {
        if (empty($description)) {
            throw new Exception("Event description is required");
        }
        $this->description = trim($description);
    }
    
    public function setEventDate($date) {
        $eventDate = DateTime::createFromFormat('Y-m-d', $date);
        if (!$eventDate || $eventDate < new DateTime('today')) {
            throw new Exception("Event date must be today or in the future");
        }
        $this->eventDate = $date;
    }
    
    public function setEventTime($time) {
        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
            throw new Exception("Invalid time format. Use HH:MM format");
        }
        $this->eventTime = $time;
    }
    
    public function setLocation($location) {
        if (empty($location)) {
            throw new Exception("Event location is required");
        }
        $this->location = trim($location);
    }
    
    public function setMaxAttendees($maxAttendees) {
        if (!is_numeric($maxAttendees) || $maxAttendees < 1) {
            throw new Exception("Maximum attendees must be a positive number");
        }
        $this->maxAttendees = (int)$maxAttendees;
    }
    
    public function setTicketPrice($price) {
        if (!is_numeric($price) || $price < 0) {
            throw new Exception("Ticket price must be a non-negative number");
        }
        $this->ticketPrice = (float)$price;
    }
    
    public function setCategory($category) {
        $allowedCategories = ['conference', 'workshop', 'seminar', 'party', 'meeting', 'other'];
        $category = trim(strtolower($category));
        if (!in_array($category, $allowedCategories)) {
            throw new Exception("Invalid category. Allowed: " . implode(', ', $allowedCategories));
        }
        $this->category = $category;
    }
    
    public function setStatus($status) {
        $allowedStatuses = ['active', 'cancelled', 'completed', 'postponed'];
        if (!in_array($status, $allowedStatuses)) {
            throw new Exception("Invalid status. Allowed: " . implode(', ', $allowedStatuses));
        }
        $this->status = $status;
    }
    
    public function setCreatedBy($userId) {
        $this->createdBy = (int)$userId;
    }
    
    /**
     * Save event to database (Create/Update)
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
            throw new Exception("Failed to save event: " . $e->getMessage());
        }
    }
    
    /**
     * Create new event
     * @return bool
     */
    private function create() {
        $query = "INSERT INTO events (title, description, event_date, event_time, location, max_attendees, ticket_price, category, status, created_by, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $params = [
            $this->title,
            $this->description,
            $this->eventDate,
            $this->eventTime,
            $this->location,
            $this->maxAttendees,
            $this->ticketPrice,
            $this->category,
            $this->status,
            $this->createdBy
        ];
        
        $stmt = $this->db->query($query, $params);
        $this->id = $this->db->lastInsertId();
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Update existing event
     * @return bool
     */
    private function update() {
        $query = "UPDATE events SET 
                    title = ?, description = ?, event_date = ?, event_time = ?, location = ?, 
                    max_attendees = ?, ticket_price = ?, category = ?, status = ?, updated_at = NOW() 
                  WHERE id = ?";
        
        $params = [
            $this->title,
            $this->description,
            $this->eventDate,
            $this->eventTime,
            $this->location,
            $this->maxAttendees,
            $this->ticketPrice,
            $this->category,
            $this->status,
            $this->id
        ];
        
        $stmt = $this->db->query($query, $params);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Delete event
     * @return bool
     */
    public function delete() {
        if (!$this->id) {
            throw new Exception("Cannot delete event: No ID specified");
        }
        
        // First delete all registrations for this event
        $query = "DELETE FROM event_registrations WHERE event_id = ?";
        $this->db->query($query, [$this->id]);
        
        // Then delete the event
        $query = "DELETE FROM events WHERE id = ?";
        $stmt = $this->db->query($query, [$this->id]);
        
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Find event by ID
     * @param int $id
     * @param Database $db
     * @return Event|null
     */
    public static function findById($id, Database $db) {
        $query = "SELECT e.*, COUNT(er.id) as current_attendees 
                  FROM events e 
                  LEFT JOIN event_registrations er ON e.id = er.event_id 
                  WHERE e.id = ? 
                  GROUP BY e.id";
        
        $stmt = $db->query($query, [$id]);
        $eventData = $stmt->fetch();
        
        if (!$eventData) {
            return null;
        }
        
        $event = new self($db);
        $event->populateFromArray($eventData);
        
        return $event;
    }
    
    /**
     * Get all events
     * @param Database $db
     * @param string $status
     * @return array
     */
    public static function getAll(Database $db, $status = null) {
        $query = "SELECT e.*, COUNT(er.id) as current_attendees 
                  FROM events e 
                  LEFT JOIN event_registrations er ON e.id = er.event_id";
        
        $params = [];
        if ($status) {
            $query .= " WHERE e.status = ?";
            $params[] = $status;
        }
        
        $query .= " GROUP BY e.id ORDER BY e.event_date ASC, e.event_time ASC";
        
        $stmt = $db->query($query, $params);
        $events = [];
        
        while ($eventData = $stmt->fetch()) {
            $event = new self($db);
            $event->populateFromArray($eventData);
            $events[] = $event;
        }
        
        return $events;
    }
    
    /**
     * Get events by user
     * @param int $userId
     * @param Database $db
     * @return array
     */
    public static function getByUser($userId, Database $db) {
        $query = "SELECT e.*, COUNT(er.id) as current_attendees 
                  FROM events e 
                  LEFT JOIN event_registrations er ON e.id = er.event_id 
                  WHERE e.created_by = ? 
                  GROUP BY e.id 
                  ORDER BY e.created_at DESC";
        
        $stmt = $db->query($query, [$userId]);
        $events = [];
        
        while ($eventData = $stmt->fetch()) {
            $event = new self($db);
            $event->populateFromArray($eventData);
            $events[] = $event;
        }
        
        return $events;
    }
    
    /**
     * Search events by title or description
     * @param string $searchTerm
     * @param Database $db
     * @return array
     */
    public static function search($searchTerm, Database $db) {
        $query = "SELECT e.*, COUNT(er.id) as current_attendees 
                  FROM events e 
                  LEFT JOIN event_registrations er ON e.id = er.event_id 
                  WHERE (e.title LIKE ? OR e.description LIKE ?) AND e.status = 'active'
                  GROUP BY e.id 
                  ORDER BY e.event_date ASC";
        
        $searchParam = '%' . $searchTerm . '%';
        $stmt = $db->query($query, [$searchParam, $searchParam]);
        $events = [];
        
        while ($eventData = $stmt->fetch()) {
            $event = new self($db);
            $event->populateFromArray($eventData);
            $events[] = $event;
        }
        
        return $events;
    }
    
    /**
     * Check if event has available spots
     * @return bool
     */
    public function hasAvailableSpots() {
        return $this->currentAttendees < $this->maxAttendees;
    }
    
    /**
     * Get available spots
     * @return int
     */
    public function getAvailableSpots() {
        return max(0, $this->maxAttendees - $this->currentAttendees);
    }
    
    /**
     * Populate object from array
     * @param array $data
     */
    private function populateFromArray($data) {
        $this->id = $data['id'];
        $this->title = $data['title'];
        $this->description = $data['description'];
        $this->eventDate = $data['event_date'];
        $this->eventTime = $data['event_time'];
        $this->location = $data['location'];
        $this->maxAttendees = $data['max_attendees'];
        $this->currentAttendees = $data['current_attendees'] ?? 0;
        $this->ticketPrice = $data['ticket_price'];
        $this->category = $data['category'];
        $this->status = $data['status'];
        $this->createdBy = $data['created_by'];
        $this->createdAt = $data['created_at'];
        $this->updatedAt = $data['updated_at'] ?? null;
    }
}
?>
