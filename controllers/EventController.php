<?php
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Event.php';
require_once __DIR__ . '/../classes/EventRegistration.php';

/**
 * EventController class
 * Handles event-related operations and CRUD functionality
 */
class EventController {
    private $db;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Create a new event
     * @param array $data
     * @return array
     */
    public function createEvent($data) {
        try {
            $event = new Event($this->db);
            
            $event->setTitle($data['title']);
            $event->setDescription($data['description']);
            $event->setEventDate($data['event_date']);
            $event->setEventTime($data['event_time']);
            $event->setLocation($data['location']);
            $event->setMaxAttendees($data['max_participants'] ?? $data['max_attendees']);
            $event->setTicketPrice($data['ticket_price'] ?? 0);
            $event->setCategory(strtolower($data['category']));
            $event->setCreatedBy($data['created_by']);
            
            if (isset($data['status'])) {
                $event->setStatus($data['status']);
            }
            
            if ($event->save()) {
                return [
                    'success' => true,
                    'message' => 'Event created successfully',
                    'event_id' => $event->getId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to create event'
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
     * Update an existing event
     * @param int $eventId
     * @param array $data
     * @param int $userId
     * @return array
     */
    public function updateEvent($eventId, $data, $userId) {
        try {
            $event = Event::findById($eventId, $this->db);
            
            if (!$event) {
                return [
                    'success' => false,
                    'message' => 'Event not found'
                ];
            }
            
            // Check if user owns the event or is admin
            if ($event->getCreatedBy() != $userId && !$this->isAdmin($userId)) {
                return [
                    'success' => false,
                    'message' => 'Permission denied'
                ];
            }
            
            // Update only provided fields
            if (isset($data['title'])) {
                $event->setTitle($data['title']);
            }
            if (isset($data['description'])) {
                $event->setDescription($data['description']);
            }
            if (isset($data['event_date'])) {
                $event->setEventDate($data['event_date']);
            }
            if (isset($data['event_time'])) {
                $event->setEventTime($data['event_time']);
            }
            if (isset($data['location'])) {
                $event->setLocation($data['location']);
            }
            if (isset($data['max_attendees'])) {
                $event->setMaxAttendees($data['max_attendees']);
            }
            if (isset($data['ticket_price'])) {
                $event->setTicketPrice($data['ticket_price']);
            }
            if (isset($data['category'])) {
                $event->setCategory($data['category']);
            }
            if (isset($data['status'])) {
                $event->setStatus($data['status']);
            }
            
            if ($event->save()) {
                return [
                    'success' => true,
                    'message' => 'Event updated successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to update event'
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
     * Delete an event
     * @param int $eventId
     * @param int $userId
     * @return array
     */
    public function deleteEvent($eventId, $userId) {
        try {
            $event = Event::findById($eventId, $this->db);
            
            if (!$event) {
                return [
                    'success' => false,
                    'message' => 'Event not found'
                ];
            }
            
            // Check if user owns the event or is admin
            if ($event->getCreatedBy() != $userId && !$this->isAdmin($userId)) {
                return [
                    'success' => false,
                    'message' => 'Permission denied'
                ];
            }
            
            if ($event->delete()) {
                return [
                    'success' => true,
                    'message' => 'Event deleted successfully'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to delete event'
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
     * Get event by ID
     * @param int $eventId
     * @return array
     */
    public function getEvent($eventId) {
        try {
            $event = Event::findById($eventId, $this->db);
            
            if (!$event) {
                return [
                    'success' => false,
                    'message' => 'Event not found'
                ];
            }
            
            return [
                'success' => true,
                'event' => [
                    'id' => $event->getId(),
                    'title' => $event->getTitle(),
                    'description' => $event->getDescription(),
                    'event_date' => $event->getEventDate(),
                    'event_time' => $event->getEventTime(),
                    'location' => $event->getLocation(),
                    'max_attendees' => $event->getMaxAttendees(),
                    'current_attendees' => $event->getCurrentAttendees(),
                    'available_spots' => $event->getAvailableSpots(),
                    'ticket_price' => $event->getTicketPrice(),
                    'category' => $event->getCategory(),
                    'status' => $event->getStatus(),
                    'created_by' => $event->getCreatedBy(),
                    'created_at' => $event->getCreatedAt()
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
     * Get all events
     * @param string $status
     * @return array
     */
    public function getAllEvents($status = null) {
        try {
            $events = Event::getAll($this->db, $status);
            $eventList = [];
            
            foreach ($events as $event) {
                $eventList[] = [
                    'id' => $event->getId(),
                    'title' => $event->getTitle(),
                    'description' => substr($event->getDescription(), 0, 100) . '...',
                    'event_date' => $event->getEventDate(),
                    'event_time' => $event->getEventTime(),
                    'location' => $event->getLocation(),
                    'max_attendees' => $event->getMaxAttendees(),
                    'current_attendees' => $event->getCurrentAttendees(),
                    'available_spots' => $event->getAvailableSpots(),
                    'ticket_price' => $event->getTicketPrice(),
                    'category' => $event->getCategory(),
                    'status' => $event->getStatus(),
                    'created_by' => $event->getCreatedBy(),
                    'created_at' => $event->getCreatedAt()
                ];
            }
            
            return [
                'success' => true,
                'events' => $eventList
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Get events by user
     * @param int $userId
     * @return array
     */
    public function getUserEvents($userId) {
        try {
            $events = Event::getByUser($userId, $this->db);
            $eventList = [];
            
            foreach ($events as $event) {
                $eventList[] = [
                    'id' => $event->getId(),
                    'title' => $event->getTitle(),
                    'description' => substr($event->getDescription(), 0, 100) . '...',
                    'event_date' => $event->getEventDate(),
                    'event_time' => $event->getEventTime(),
                    'location' => $event->getLocation(),
                    'max_attendees' => $event->getMaxAttendees(),
                    'current_attendees' => $event->getCurrentAttendees(),
                    'ticket_price' => $event->getTicketPrice(),
                    'category' => $event->getCategory(),
                    'status' => $event->getStatus(),
                    'created_at' => $event->getCreatedAt()
                ];
            }
            
            return [
                'success' => true,
                'events' => $eventList
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Search events
     * @param string $searchTerm
     * @return array
     */
    public function searchEvents($searchTerm) {
        try {
            $events = Event::search($searchTerm, $this->db);
            $eventList = [];
            
            foreach ($events as $event) {
                $eventList[] = [
                    'id' => $event->getId(),
                    'title' => $event->getTitle(),
                    'description' => substr($event->getDescription(), 0, 100) . '...',
                    'event_date' => $event->getEventDate(),
                    'event_time' => $event->getEventTime(),
                    'location' => $event->getLocation(),
                    'max_attendees' => $event->getMaxAttendees(),
                    'current_attendees' => $event->getCurrentAttendees(),
                    'available_spots' => $event->getAvailableSpots(),
                    'ticket_price' => $event->getTicketPrice(),
                    'category' => $event->getCategory(),
                    'status' => $event->getStatus()
                ];
            }
            
            return [
                'success' => true,
                'events' => $eventList
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Register user for event
     * @param int $eventId
     * @param int $userId
     * @param string $notes
     * @return array
     */
    public function registerForEvent($eventId, $userId, $notes = '') {
        try {
            $registration = new EventRegistration($this->db);
            $registration->setEventId($eventId);
            $registration->setUserId($userId);
            $registration->setNotes($notes);
            
            if ($registration->register()) {
                return [
                    'success' => true,
                    'message' => 'Successfully registered for event',
                    'registration_id' => $registration->getId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to register for event'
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
     * Get event registrations
     * @param int $eventId
     * @param string $status
     * @return array
     */
    public function getEventRegistrations($eventId, $status = null) {
        try {
            $registrations = EventRegistration::getByEvent($eventId, $this->db, $status);
            $regList = [];
            
            foreach ($registrations as $reg) {
                $regList[] = [
                    'id' => $reg->getId(),
                    'user_name' => $reg->userFirstName . ' ' . $reg->userLastName,
                    'user_email' => $reg->userEmail,
                    'registration_date' => $reg->getRegistrationDate(),
                    'status' => $reg->getStatus(),
                    'payment_status' => $reg->getPaymentStatus(),
                    'notes' => $reg->getNotes()
                ];
            }
            
            return [
                'success' => true,
                'registrations' => $regList
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check if user is admin
     * @param int $userId
     * @return bool
     */
    private function isAdmin($userId) {
        $query = "SELECT user_type FROM users WHERE id = ?";
        $stmt = $this->db->query($query, [$userId]);
        $user = $stmt->fetch();
        
        return $user && $user['user_type'] === 'admin';
    }
}
?>
