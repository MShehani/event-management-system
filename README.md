# Event Management System

A comprehensive web-based Event Management System built with PHP, MySQL, HTML, CSS, and JavaScript using Object-Oriented Programming (OOP) concepts, inheritance, and CRUD operations.

## 🚀 Features

- **User Management**: Registration, login, profile management
- **Admin Panel**: Administrative controls and user management
- **Event Management**: Create, read, update, delete events
- **Event Registration**: Users can register for events
- **Search & Filter**: Search events by title, description, location, and category
- **Responsive Design**: Mobile-friendly interface
- **Real-time Validation**: Form validation and error handling
- **Security**: Password hashing, SQL injection prevention

## 📁 Project Structure

```
EMS/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom CSS styles
│   └── js/
│       └── main.js            # JavaScript functionality
├── classes/
│   ├── Database.php           # Database connection class
│   ├── Person.php             # Base Person class (abstract)
│   ├── User.php               # User class (extends Person)
│   ├── Admin.php              # Admin class (extends User)
│   ├── Event.php              # Event management class
│   └── EventRegistration.php  # Event registration class
├── controllers/
│   ├── UserController.php     # User operations controller
│   └── EventController.php    # Event operations controller
├── Database/
│   └── setup.sql              # Database schema and setup
├── admin/                     # Admin panel (to be implemented)
├── uploads/                   # File uploads directory
├── index.php                  # Home page
├── login.php                  # User login page
├── register.php               # User registration page
├── events.php                 # Events listing page
├── dashboard.php              # User dashboard
├── logout.php                 # Logout functionality
└── README.md                  # This file
```

## 🏗️ Object-Oriented Architecture

### Class Hierarchy and Inheritance

1. **Person (Abstract Base Class)**
   - Properties: id, firstName, lastName, email, phone, etc.
   - Methods: Validation, getters, setters
   - Abstract methods: save(), delete(), findById()

2. **User (extends Person)**
   - Additional properties: username, password, userType, isActive
   - Methods: Authentication, profile management, CRUD operations
   - Implements abstract methods from Person class

3. **Admin (extends User)**
   - Additional properties: adminLevel, lastLogin
   - Methods: User management, elevated privileges
   - Overrides parent methods for admin-specific functionality

4. **Event (Standalone Class)**
   - Properties: title, description, eventDate, location, maxAttendees, etc.
   - Methods: Event CRUD operations, search, validation

5. **EventRegistration (Standalone Class)**
   - Properties: eventId, userId, registrationDate, status, etc.
   - Methods: Registration management, user-event relationships

### CRUD Operations

Each class implements full CRUD operations:
- **Create**: Insert new records
- **Read**: Retrieve and display data
- **Update**: Modify existing records
- **Delete**: Remove records with proper cleanup

## 🛠️ Setup Instructions

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Web browser

### Installation Steps

1. **Clone/Download the project**
   ```bash
   # Place the EMS folder in your web server directory
   # (htdocs for XAMPP, www for WAMP, etc.)
   ```

2. **Database Setup**
   ```sql
   # Import the database schema
   # Run the SQL file: Database/setup.sql
   # This will create the database and tables
   ```

3. **Configure Database Connection**
   ```php
   # Edit classes/Database.php if needed
   # Default settings:
   # Host: localhost
   # Username: root
   # Password: (empty)
   # Database: event_management_system
   ```

4. **Set Permissions**
   ```bash
   # Ensure uploads directory is writable
   chmod 755 uploads/
   ```

5. **Access the Application**
   ```
   # Open in browser:
   http://localhost/EMS/
   ```

### Default Admin Account

- **Username**: admin
- **Password**: password
- **Email**: admin@eventms.com

## 🎯 Key OOP Concepts Implemented

### 1. Inheritance
- `User` class extends `Person` class
- `Admin` class extends `User` class
- Demonstrates IS-A relationships

### 2. Encapsulation
- Private/protected properties
- Public methods for controlled access
- Data validation in setters

### 3. Abstraction
- Abstract `Person` class
- Abstract methods for common operations
- Interface-like structure for consistent implementation

### 4. Polymorphism
- Method overriding in child classes
- Different behavior for same method names
- Runtime method resolution

### 5. Composition
- Database class used within other classes
- Event and EventRegistration relationship
- Dependency injection pattern

## 🔧 Technical Implementation

### Database Design
- Normalized database structure
- Foreign key relationships
- Indexes for performance
- Views for complex queries

### Security Features
- Password hashing (PHP password_hash)
- Prepared statements (SQL injection prevention)
- Input validation and sanitization
- Session management
- CSRF protection ready

### Validation System
- Server-side validation in PHP classes
- Client-side validation with JavaScript
- Real-time form validation
- Custom error messages

### Responsive Design
- Bootstrap 5 framework
- Mobile-first approach
- Cross-browser compatibility
- Accessible UI components

## 📱 Pages and Functionality

### Public Pages
- **Home Page** (`index.php`): Landing page with featured events
- **Events Listing** (`events.php`): Browse and search events
- **Login** (`login.php`): User authentication
- **Register** (`register.php`): User registration

### Authenticated Pages
- **Dashboard** (`dashboard.php`): User overview and quick actions
- **Create Event**: Event creation form
- **Profile Management**: User profile editing
- **My Events**: User's created events
- **Event Registration**: Register for events

### Admin Pages
- **Admin Dashboard**: System overview and statistics
- **User Management**: Manage all users
- **Event Management**: Manage all events
- **System Settings**: Configuration options

## 🚀 Future Enhancements

- Payment integration for paid events
- Email notifications and reminders
- Event categories and tags
- Advanced reporting and analytics
- Mobile app integration
- Social media sharing
- Event reviews and ratings
- Calendar integration
- Multi-language support

## 🤝 Contributing

This project was created as an academic assignment for CST 226-2 Web Application Development. It demonstrates:

- PHP OOP concepts and best practices
- Database design and relationships
- Web application security
- Responsive web design
- User experience considerations

## 📄 Assignment Requirements Met

✅ **Dynamic Web Application**: PHP, MySQL, HTML, CSS, JavaScript
✅ **Three+ Pages**: Home, Events, Login, Register, Dashboard
✅ **Information Display**: Events listing with search/filter
✅ **Add/Update/Delete**: Full CRUD operations for events and users
✅ **Database Integration**: MySQL with proper relationships
✅ **PHP Backend**: User input handling and database interactions
✅ **Clean Design**: Consistent, responsive UI/UX
✅ **Code Quality**: Well-organized, commented code
✅ **OOP Implementation**: Classes, inheritance, encapsulation
✅ **Security Features**: Input validation, SQL injection prevention

## 📞 Support

For questions or issues related to this academic project, please refer to the course materials or contact the instructor.

---

**Event Management System** - CST 226-2 Web Application Development Assignment
*August 2025*
