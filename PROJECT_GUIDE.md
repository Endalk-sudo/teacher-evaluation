# Teacher Evaluation System: Complete User Guide & Technical Documentation

Welcome to the **Teacher Evaluation System**! This comprehensive guide serves two purposes:

1. **User Guide**: Step-by-step instructions for students, teachers, and administrators to use the system effectively
2. **Technical Documentation**: Understanding how the system is built and the underlying concepts

---

## 📖 User Guide: How to Use the Teacher Evaluation System

### 🎓 For Students: Complete Evaluation Workflow

#### **Getting Started: Registration & Login**
1. **Register as a Student**:
   - Visit the registration page (`auth/register.php`)
   - Fill in your details: Full Name, Institutional ID (e.g., "STU/2024/001"), Username, Email
   - Select your role as "Student"
   - Choose your Department and Section
   - Create a strong password (use the show/hide toggle)
   - Click "Register Account"

2. **Account Approval**:
   - New accounts start with "Pending" status
   - Wait for administrator approval
   - You'll see "Your account is pending approval" when trying to log in

3. **Login Process**:
   - Go to login page (`auth/login.php`)
   - Enter your username/email and password
   - Use demo accounts if available (Admin: admin/123, Teacher: teacher/123, Student: student/123)

#### **Daily Student Workflow**

**Scenario 1: Viewing Your Teachers & Courses**
```
Login → Dashboard → "My Teachers" → View assigned teachers and classes
```
- See all teachers you're enrolled with
- View class details and schedules
- Access evaluation forms when periods are open

**Scenario 2: Submitting an Evaluation**
```
"My Teachers" → Click "Evaluate" → Fill evaluation form → Submit
```
Example: Evaluating "Prof. Abebe Kebede" for "CS101 - Introduction to Programming"

1. **Access Evaluation Form**:
   - Click "Evaluate" button next to the teacher
   - System checks if evaluation period is open
   - Shows 10 standard criteria with 5-star ratings

2. **Rate Each Criterion**:
   - **Teaching Quality**: ⭐⭐⭐⭐⭐ (5 stars)
   - **Communication Skills**: ⭐⭐⭐⭐ (4 stars)
   - **Subject Knowledge**: ⭐⭐⭐⭐⭐ (5 stars)
   - And so on for all 10 criteria...

3. **Add Comments** (Optional):
   - "Professor Abebe explains complex topics very clearly and is always available for questions."

4. **Submit Evaluation**:
   - Click "Submit Evaluation"
   - Receive confirmation: "Evaluation submitted successfully!"
   - Evaluation becomes anonymous to the teacher

**Scenario 3: Viewing Completed Evaluations**
```
Dashboard → "Completed Evaluations" → View past submissions
```
- See all evaluations you've submitted
- View submission dates and teacher names
- Cannot modify submitted evaluations

#### **Student Tips & Best Practices**
- **Complete evaluations promptly** when periods are open
- **Be honest and constructive** in your feedback
- **Use the comment box** for specific examples
- **Check evaluation status** regularly on your dashboard

---

### 👨‍🏫 For Teachers: Managing Your Evaluations

#### **Teacher Dashboard Overview**
After logging in, teachers see:
- **Welcome message** with current academic year
- **Quick stats**: Number of classes, pending evaluations
- **Recent activity**: Latest student feedback

#### **Key Teacher Workflows**

**Scenario 1: Viewing Evaluation Results**
```
Login → Dashboard → "View Results" → Select evaluation period
```
Example: Viewing results for "Fall 2023 Semester"

1. **Select Evaluation Period**:
   - Choose from dropdown: "Fall 2023 Evaluation"
   - System shows all your classes for that period

2. **View Detailed Results**:
   - **Overall Rating**: 4.7/5.0 stars
   - **Response Rate**: 85% (34 out of 40 students)
   - **Criteria Breakdown**:
     - Teaching Quality: 4.8/5
     - Communication: 4.6/5
     - Subject Knowledge: 4.9/5

3. **Read Student Comments**:
   - "Excellent explanations of algorithms"
   - "Could improve homework feedback time"
   - Comments are anonymous for honest feedback

**Scenario 2: Comparing Performance Across Classes**
```
"View Results" → Compare multiple classes
```
- Compare "CS101 Section A" vs "CS101 Section B"
- Identify strengths and areas for improvement
- Track progress over semesters

#### **Teacher Best Practices**
- **Review feedback regularly** to improve teaching
- **Use comments** to understand specific student needs
- **Compare results** across different courses
- **Focus on low-scoring criteria** for improvement

---

### 👑 For Administrators: System Management

#### **Admin Dashboard Overview**
Administrators see comprehensive system statistics:
- **Total Users**: 1,247 (892 students, 156 teachers, 199 admins)
- **Active Evaluation Periods**: 3 open, 12 completed
- **System Health**: All departments, courses, and sections active

#### **Core Administrative Tasks**

**Scenario 1: Setting Up a New Academic Year**
```
Dashboard → "Academic Years" → "Add New Year"
```
1. **Create Academic Year**:
   - Name: "2024-2025"
   - Start Date: "2024-09-01"
   - End Date: "2025-06-30"
   - Status: Active

2. **Set Up Departments**:
   - Add "Computer Science", "Mathematics", "Physics"
   - Assign department heads

3. **Create Sections**:
   - "CS Year 1 Section A", "CS Year 1 Section B"
   - Link to departments and academic years

**Scenario 2: Managing User Accounts**
```
"Users" → Search/Filter → Approve Pending Accounts
```
1. **Review Pending Registrations**:
   - Student: "John Doe" (STU/2024/045)
   - Teacher: "Dr. Sarah Johnson" (TCH/2024/012)

2. **Approve or Reject**:
   - Approved accounts get "Active" status
   - Rejected accounts get "Inactive" status

3. **Bulk Operations**:
   - Activate multiple students at once
   - Assign teachers to departments

**Scenario 3: Creating Evaluation Periods**
```
"Evaluations" → "Create New Period"
```
1. **Define Period**:
   - Name: "Spring 2024 Mid-term Evaluation"
   - Academic Year: "2023-2024"
   - Semester: "Semester 2"
   - Start: "2024-03-01 00:00"
   - End: "2024-03-15 23:59"

2. **Configure Criteria**:
   - Ensure all 10 evaluation criteria are active
   - Criteria include: Teaching Quality, Communication, Subject Knowledge, etc.

**Scenario 4: Monitoring System Usage**
```
Dashboard → Review Statistics → Generate Reports
```
- **User Activity**: Login frequency, evaluation completion rates
- **Course Performance**: Average ratings per department
- **System Health**: Database size, backup status

#### **Advanced Admin Features**

**Managing Courses & Classes**:
```
"Classes" → "Create New Class"
```
- Course: "CS101 - Introduction to Programming"
- Teacher: "Prof. Abebe Kebede"
- Section: "Year 1 Section A"
- Academic Year: "2024-2025"
- Max Students: 45

**Evaluation Criteria Management**:
```
"Evaluations" → "Manage Criteria"
```
- Add new criteria: "Use of Technology in Teaching"
- Reorder criteria priority
- Deactivate unused criteria

---

### 🔄 Complete System Workflow Examples

#### **End-to-End Evaluation Process**

**Week 1: Setup Phase (Admin)**
1. Admin creates academic year "2024-2025"
2. Creates departments and sections
3. Approves teacher registrations
4. Creates courses and assigns teachers

**Week 2: Enrollment Phase (Students)**
1. Students register and get approved
2. Admin enrolls students in classes
3. Students can view their teachers via "My Teachers"

**Week 8: Evaluation Phase (All Users)**
1. Admin opens evaluation period "Mid-term 2024"
2. Students receive notifications (dashboard indicators)
3. Students complete evaluations for each teacher
4. Teachers can view real-time progress

**Week 10: Results Phase (Teachers & Admins)**
1. Admin closes evaluation period
2. Teachers access detailed results and comments
3. Admin generates system-wide reports

#### **Common User Scenarios**

**Scenario: Student Forgot Password**
- Students cannot reset passwords themselves
- Must contact administrator
- Admin can update password or provide temporary access

**Scenario: Teacher Wants to Respond to Feedback**
- System currently doesn't support teacher responses
- Teachers should use feedback for self-improvement
- Can discuss concerns with department head

**Scenario: Admin Needs to Archive Old Data**
- Use database backup tools
- Set old academic years to "completed" status
- Generate final reports before archiving

---

## 🛠 Technical Documentation

### Project Overview

The Teacher Evaluation System is a web-based application that allows students to evaluate their teachers, teachers to view their feedback, and administrators to manage the entire process (users, courses, and evaluation periods).

### Key Features:
- **Student Module**: View enrolled courses, submit anonymous evaluations, and manage profile settings.
- **Teacher Module**: View evaluation results, statistics, and student comments.
- **Admin Module**: Manage users, departments, courses, sections, and evaluation criteria.
### Project Structure:
The project is organized into logical folders to keep the code clean:
- `/admin`: All pages and logic for the Administrator.
- `/student`: All pages and logic for the Student.
- `/teacher`: All pages and logic for the Teacher.
- `/auth`: Login, Logout, and Registration logic.
- `/backend`: Core configuration, database connection, and schema files.
- `/includes`: Reusable components (Partial headers, sidebars, and session controls).
- `/img`: Storage for profile pictures and system icons.

---

## 🔧 Technical Documentation: System Architecture & Implementation

### System Architecture

The project follows a standard **Client-Server Architecture** with modern web development practices. Below is a visual representation of how data flows between the user and the system:

```mermaid
graph TD
    User((User/Browser))
    WebUI[Frontend: HTML/CSS/JS]
    PHP[Backend: PHP Logic]
    DB[(Database: MySQL)]
    Session[Session Storage]

    User <--> WebUI
    WebUI -- Request --> PHP
    PHP -- SQL Query --> DB
    DB -- Result Set --> PHP
    PHP -- Get/Set --> Session
    PHP -- Rendered HTML --> WebUI
```

### Component Interaction Flow:

#### **1. Request Phase**
- User clicks a link (e.g., "My Teachers" in student dashboard)
- Browser sends HTTP GET/POST request to server
- Example URL: `student/my-teachers.php`

#### **2. Authentication Phase**
- PHP loads `includes/session_control.php`
- Checks if `$_SESSION['user_id']` exists and is valid
- Verifies user role permissions using `checkRole()`
- If authentication fails → Redirect to `auth/login.php`

#### **3. Processing Phase**
- PHP connects to database using `backend/config.php`
- Executes prepared SQL statements with PDO
- Processes business logic (calculations, validations, formatting)
- Example: Fetching teacher list with enrollment data

#### **4. Response Phase**
- PHP renders HTML template with dynamic data
- Uses `echo` statements to insert database results
- Sends complete HTML page back to browser
- Browser renders the page with CSS styling and JavaScript functionality

### Code Example: Student Dashboard Data Flow

```php
// 1. Authentication Check
require_once '../includes/session_control.php';
checkRole('student');

// 2. Database Connection
require_once '../backend/config.php';
$db = (new Database())->getConnection();

// 3. Data Retrieval
$stmt = $db->prepare("
    SELECT t.full_name, c.name as class_name, ta.assigned_at
    FROM teacher_assignments ta
    JOIN users t ON ta.teacher_id = t.id
    JOIN classes c ON ta.class_id = c.id
    JOIN student_enrollments se ON c.id = se.class_id
    WHERE se.student_id = :student_id
    ORDER BY t.full_name
");
$stmt->execute(['student_id' => $_SESSION['user_id']]);
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 4. Template Rendering
foreach ($teachers as $teacher) {
    echo "<div class='teacher-card'>";
    echo "<h3>" . htmlspecialchars($teacher['full_name']) . "</h3>";
    echo "<p>Class: " . htmlspecialchars($teacher['class_name']) . "</p>";
    echo "</div>";
}
```

---

## 🗄️ Database Design & Schema

### Entity Relationship Diagram (ERD)

The database structure is designed to handle complex relationships between people, courses, and feedback while maintaining data integrity and performance.

```mermaid
erDiagram
    USERS ||--o{ DEPARTMENTS : "belongs to"
    USERS ||--o{ SECTIONS : "belongs to"
    DEPARTMENTS ||--o{ COURSES : "offered by"
    SECTIONS ||--o{ STUDENT_ENROLLMENTS : "contains"
    USERS ||--o{ STUDENT_ENROLLMENTS : "as student"
    COURSES ||--o{ STUDENT_ENROLLMENTS : "enrolled in"
    USERS ||--o{ TEACHER_ASSIGNMENTS : "as teacher"
    COURSES ||--o{ TEACHER_ASSIGNMENTS : "taught by"
    EVALUATION_PERIODS ||--o{ EVALUATIONS : "governs"
    USERS ||--o{ EVALUATIONS : "evaluated by"
    EVALUATION_CRITERIA ||--o{ EVALUATION_ANSWERS : "rated by"
    EVALUATIONS ||--o{ EVALUATION_ANSWERS : "contains"
    ACADEMIC_YEARS ||--o{ SECTIONS : "organizes"
    ACADEMIC_YEARS ||--o{ EVALUATION_PERIODS : "contains"
    CLASSES ||--o{ STUDENT_ENROLLMENTS : "has students"
    CLASSES ||--o{ TEACHER_ASSIGNMENTS : "assigned to"
    CLASSES ||--o{ EVALUATIONS : "evaluated for"
```

### Core Tables & Relationships

#### **Users Table** - Central Identity Management
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(50) UNIQUE NOT NULL,        -- Public ID (STU/2024/001)
    username VARCHAR(50) UNIQUE NOT NULL,       -- Login username
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'teacher', 'admin') NOT NULL,
    department_id INT,                          -- For teachers
    section_id INT,                             -- For students
    academic_year_id INT,                       -- For students
    profile_pic VARCHAR(500) DEFAULT 'default_avatar.png',
    status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```
**Relationships:**
- `role` determines user permissions and available features
- `status` controls account access ('pending' for new registrations)
- Hierarchical links connect users to organizational structure

#### **Evaluation System Tables**

**Evaluation Criteria** - Flexible Question Management
```sql
CREATE TABLE evaluation_criteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    order_number INT DEFAULT 0,
    is_required BOOLEAN DEFAULT TRUE,
    status ENUM('active', 'inactive') DEFAULT 'active'
);
```
**Example Criteria:**
1. Teaching Quality - "How effectively does the teacher deliver course content?"
2. Communication Skills - "How clearly does the teacher explain concepts?"
3. Subject Knowledge - "How well does the teacher demonstrate mastery of the subject?"

**Evaluations vs Evaluation Answers** - Header/Detail Pattern
```sql
-- Header: Who, When, What
CREATE TABLE evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    evaluation_period_id INT NOT NULL,
    additional_comments TEXT,
    is_submitted BOOLEAN DEFAULT FALSE,
    submitted_at TIMESTAMP NULL,
    FOREIGN KEY (student_id) REFERENCES users(id),
    FOREIGN KEY (evaluation_period_id) REFERENCES evaluation_periods(id)
);

-- Detail: Individual Ratings
CREATE TABLE evaluation_answers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT NOT NULL,
    criterion_id INT NOT NULL,
    rating_value TINYINT NULL,  -- 1-5 stars, NULL if N/A
    is_na BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id),
    FOREIGN KEY (criterion_id) REFERENCES evaluation_criteria(id)
);
```

#### **Organizational Structure**

**Departments, Sections, & Academic Years**
- **Departments**: "Computer Science", "Mathematics", "Physics"
- **Sections**: "CS Year 1 Section A", "Math Year 2 Section B"
- **Academic Years**: "2024-2025" with start/end dates

**Classes & Assignments**
```sql
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,          -- "CS101 - Section A"
    course_id INT NOT NULL,
    teacher_id INT NOT NULL,
    section_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    semester ENUM('Semester 1', 'Semester 2', 'Semester 3'),
    max_students INT DEFAULT 50,
    status ENUM('active', 'inactive', 'completed') DEFAULT 'active'
);
```

### Data Flow Examples

#### **Student Evaluation Submission**
1. **Student logs in** → `users` table queried for role verification
2. **Opens evaluation form** → `evaluation_criteria` fetches active questions
3. **Submits ratings** → New record in `evaluations` + multiple in `evaluation_answers`
4. **Teacher views results** → Complex JOIN across evaluation tables

#### **Admin User Management**
1. **Registration** → Insert into `users` with status='pending'
2. **Approval** → Update status to 'active'
3. **Enrollment** → Insert into `student_enrollments` linking student↔class

### Database Best Practices Implemented

- **Foreign Key Constraints**: Maintain referential integrity
- **ENUM Types**: Controlled vocabularies for status fields
- **Unique Constraints**: Prevent duplicate enrollments/evaluations
- **Indexing**: Performance optimization for common queries
- **Normalization**: Eliminate data redundancy

---

## ⚙️ Technical Implementation Details

### Authentication & Security System

#### **Password Security Implementation**
```php
// Registration: Hash password before storing
$password_hash = password_hash($password, PASSWORD_DEFAULT);
// Result: "$2y$10$nOU2sWw9Hc5VGMwJcVzOreVL8yM0xk5F3ZjVPjOyLxBJgk8tCc6"

// Login: Verify password
if (password_verify($submitted_password, $user['password_hash'])) {
    // Password is correct
}
```
**Security Benefits:**
- **One-way hashing**: Cannot be reversed to get original password
- **Salt included**: Each hash is unique even for same password
- **Timing attack protection**: Constant-time comparison

#### **Role-Based Access Control (RBAC)**
```php
// In includes/session_control.php
function checkRole($allowed_roles) {
    if (!isset($_SESSION['user_role'])) {
        header("Location: ../auth/login.php");
        exit();
    }

    if (!in_array($_SESSION['user_role'], $allowed_roles)) {
        header("Location: ../index.php");
        exit();
    }
}

// Usage in admin pages
checkRole(['admin']);

// Usage allowing multiple roles
checkRole(['admin', 'teacher']);
```

#### **Session Management**
```php
// Login success
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_role'] = $user['role'];
$_SESSION['user_fullname'] = $user['full_name'];

// Page access check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
```

### Dynamic Evaluation Form Generation

#### **How Evaluation Forms Are Built**
```php
// 1. Fetch active criteria
$stmt = $db->prepare("SELECT * FROM evaluation_criteria WHERE status = 'active' ORDER BY order_number");
$stmt->execute();
$criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Generate form dynamically
foreach ($criteria as $criterion) {
    echo "<div class='criterion-item'>";
    echo "<h4>" . htmlspecialchars($criterion['title']) . "</h4>";
    echo "<p>" . htmlspecialchars($criterion['description']) . "</p>";

    // Generate 5-star rating input
    echo "<div class='star-rating'>";
    for ($i = 5; $i >= 1; $i--) {
        echo "<input type='radio' name='criteria_{$criterion['id']}' value='$i' id='star{$i}_{$criterion['id']}'>";
        echo "<label for='star{$i}_{$criterion['id']}'>⭐</label>";
    }
    echo "</div>";
    echo "</div>";
}
```

**Benefits of Dynamic Forms:**
- **Admin can modify questions** without code changes
- **Consistent UI** across all criteria
- **Easy to add new criteria** (e.g., "Online Learning Effectiveness")
- **Version control** through database instead of code

#### **Form Submission Processing**
```php
// 1. Create evaluation header
$eval_stmt = $db->prepare("INSERT INTO evaluations (student_id, class_id, teacher_id, evaluation_period_id, additional_comments, is_submitted, submitted_at) VALUES (?, ?, ?, ?, ?, 1, NOW())");
$eval_stmt->execute([$student_id, $class_id, $teacher_id, $period_id, $comments]);
$evaluation_id = $db->lastInsertId();

// 2. Insert individual ratings
foreach ($criteria as $criterion) {
    $rating = $_POST["criteria_{$criterion['id']}"];
    $is_na = isset($_POST["na_{$criterion['id']}"]);

    $answer_stmt = $db->prepare("INSERT INTO evaluation_answers (evaluation_id, criterion_id, rating_value, is_na) VALUES (?, ?, ?, ?)");
    $answer_stmt->execute([$evaluation_id, $criterion['id'], $is_na ? null : $rating, $is_na]);
}
```

### Real-time Statistics Calculation

#### **Teacher Results Aggregation**
```php
// Complex query to calculate averages
$stmt = $db->prepare("
    SELECT
        ec.title,
        AVG(ea.rating_value) as avg_rating,
        COUNT(ea.rating_value) as total_responses,
        SUM(CASE WHEN ea.is_na = 1 THEN 1 ELSE 0 END) as na_count
    FROM evaluation_answers ea
    JOIN evaluation_criteria ec ON ea.criterion_id = ec.id
    JOIN evaluations e ON ea.evaluation_id = e.id
    WHERE e.teacher_id = ? AND e.evaluation_period_id = ?
    GROUP BY ec.id
    ORDER BY ec.order_number
");
$stmt->execute([$teacher_id, $period_id]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
```

#### **Dashboard Statistics**
```php
// Admin dashboard counts
$total_students = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn();
$total_teachers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active'")->fetchColumn();

// Recent evaluations
$recent_evals = $db->query("
    SELECT e.id, s.full_name as student_name, t.full_name as teacher_name,
           c.name as class_name, e.submitted_at
    FROM evaluations e
    JOIN users s ON e.student_id = s.id
    JOIN users t ON e.teacher_id = t.id
    JOIN classes c ON e.class_id = c.id
    WHERE e.is_submitted = 1
    ORDER BY e.submitted_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
```

---

## 5. Security Best Practices Applied

To learn web development correctly, you must understand these three common attacks and how we prevent them:

| Attack Type | Explanation | Our Prevention |
| :--- | :--- | :--- |
| **SQL Injection** | Attacker types SQL commands into a search bar to steal data. | **Prepared Statements**: We use `?` or `:name` placeholders in PDO instead of direct variables. |
| **XSS (Cross-Site Scripting)** | Attacker injects `<script>` tags into a comment to steal cookies. | **`htmlspecialchars()`**: This turns `<` into `&lt;`, making the script harmless text. |
| **Session Hijacking** | Someone steals your "logged-in" cookie to impersonate you. | **`session_start()`** with secure settings and role verification on every page. |

---

## 6. How to Debug and Learn from This Project

If you want to understand how a specific page works, follow these steps:

1.  **Open the Config**: Check `backend/config.php` to see the database name.
2.  **Trace the Logic**: Open a page (e.g., `student/student.php`) and read from the top.
    - Look for `require_once` to see what helper files it needs.
    - Find the `$stmt = $db->prepare(...)` lines to see what data it's asking for.
3.  **Use `var_dump()`**: This is the best tool for beginners!
    - Type `var_dump($teacher);` in your PHP code to see exactly what information is stored in that variable.
4.  **Check the Network Tab**: Press `F12` in your browser and go to the "Network" tab to see if there are any 404 (file not found) or 500 (server error) messages.

---

## 7. Future Enhancements (Ideas for You to Build!)

To improve your skills, try adding these features to the project:
- **Admin Reports**: Use a library like [Chart.js](https://www.chartjs.org/) to create visual bar charts for teacher performance.
- **Profile Image Upload**: Allow users to upload their own profile pictures using PHP `$_FILES`.
- **Email Notifications**: Send an email to teachers when a new evaluation is submitted.
- **Export to PDF**: Create a button to download evaluation results as a PDF report.

---

## 8. Commonly Used PHP Functions in This Project

If you are new to PHP, you will see these functions used frequently. Here's what they do:

- **`isset()`**: Checks if a variable "exists" and isn't empty. (e.g., `isset($_SESSION['user_id'])`).
- **`empty()`**: Checks if a string or array is empty.
- **`header("Location: ...")`**: Used to send the user to a different page (Redirect).
- **`exit()`**: Stops the script immediately. Always used after a `header()` redirect.
- **`PDO::prepare()`**: Prepares an SQL query with placeholders for security.
- **`PDOStatement::execute()`**: Runs the prepared query with real data.
- **`fetch()` vs `fetchAll()`**:
    - `fetch()`: Gets one row from the database (e.g., finding a single user).
    - `fetchAll()`: Gets a list of many rows (e.g., listing all courses).
- **`number_format()`**: Formats scores (like 4.66666) to be pretty (like 4.7).

---

## 9. Resources for Further Learning

- **PHP Documentation**: [php.net](https://www.php.net/manual/en/index.php) - The ultimate guide.
- **Mermaid Diagrams**: [mermaid.js.org](https://mermaid.js.org/) - Learn how to make diagrams with code.
- **PDO Tutorial**: [phpdelusions.net/pdo](https://phpdelusions.net/pdo) - Best practices for database security.
- **SQL ZOO**: [sqlzoo.net](https://sqlzoo.net/) - Interactive SQL learning.

---

---

## 🐛 How to Debug and Learn from This Project

### Systematic Debugging Approach

If you want to understand how a specific page works, follow these steps:

#### **1. Start with Configuration**
```php
// Check backend/config.php to see database settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'web_project');
define('DB_USER', 'root');
define('DB_PASS', '');
```

#### **2. Trace the Code Execution**
Open a page (e.g., `student/student.php`) and read from the top:

- **Includes**: Look for `require_once` statements
  ```php
  require_once '../includes/session_control.php';  // Authentication
  require_once '../backend/config.php';            // Database connection
  ```

- **Authentication Check**:
  ```php
  checkRole('student');  // Ensures only students can access
  ```

- **Data Retrieval**: Find SQL queries
  ```php
  $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
  $stmt->execute([$_SESSION['user_id']]);
  ```

#### **3. Use Debugging Tools**

**var_dump() - Your Best Friend**
```php
// Add this anywhere to see what's in a variable
$user = $stmt->fetch(PDO::FETCH_ASSOC);
var_dump($user);  // Shows all user data
die();           // Stop execution to see output
```

**Common Debug Locations**:
```php
// After database query
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
var_dump($teachers); // See what data was retrieved

// After form submission
var_dump($_POST); // See what form data was sent

// Check session data
var_dump($_SESSION); // See current user session
```

#### **4. Browser Developer Tools**
- **Network Tab**: Check for 404 (file not found) or 500 (server error) responses
- **Console Tab**: JavaScript errors and `console.log()` messages
- **Sources Tab**: Debug JavaScript code

#### **5. Common Issues & Solutions**

| Problem | Symptom | Solution |
| :--- | :--- | :--- |
| **White Page** | Page loads but shows nothing | Check PHP error logs, add `error_reporting(E_ALL)` |
| **Database Error** | "Could not connect" | Verify database credentials in `config.php` |
| **Permission Denied** | Redirected to login | Check `checkRole()` call and user session |
| **Form Not Submitting** | Button click does nothing | Check JavaScript console for errors |
| **Data Not Saving** | Form submits but no database change | Verify SQL query and parameter binding |

### Learning Path for Beginners

#### **Week 1: Understanding the Basics**
1. Read `PROJECT_GUIDE.md` completely
2. Set up the development environment (Laragon/XAMPP)
3. Run the database schema (`backend/database_schema.sql`)
4. Try logging in with demo accounts

#### **Week 2: Exploring User Flows**
1. Register a new student account
2. Login and explore the student dashboard
3. View "My Teachers" page
4. Try submitting a demo evaluation

#### **Week 3: Understanding Code Structure**
1. Study `includes/session_control.php` - authentication system
2. Examine `backend/config.php` - database connection
3. Look at a simple page like `student/student.php`
4. Try modifying CSS to change colors

#### **Week 4: Making Changes**
1. Add a new field to the registration form
2. Create a simple admin report
3. Modify evaluation criteria
4. Add input validation

---

## 🚀 Future Enhancements & Development Ideas

### High-Impact Features to Build

#### **1. Advanced Analytics Dashboard**
```php
// Generate charts using Chart.js
$monthly_evals = $db->query("
    SELECT DATE_FORMAT(submitted_at, '%Y-%m') as month,
           COUNT(*) as evaluations
    FROM evaluations
    WHERE is_submitted = 1
    GROUP BY month
    ORDER BY month DESC
    LIMIT 12
")->fetchAll(PDO::FETCH_ASSOC);
```
- **Visual Charts**: Bar graphs, pie charts, trend lines
- **Export Options**: PDF reports, Excel spreadsheets
- **Real-time Updates**: AJAX-powered live statistics

#### **2. Email Notification System**
```php
// Send evaluation reminders
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);
$mail->addAddress($student_email);
$mail->Subject = 'Evaluation Period Opens Tomorrow';
$mail->Body = 'Please complete your teacher evaluations...';
$mail->send();
```
- **Automated Reminders**: Evaluation period notifications
- **Teacher Alerts**: New evaluation submissions
- **Admin Reports**: Weekly summary emails

#### **3. Advanced Evaluation Features**
- **Comparative Analysis**: Teacher performance over time
- **Peer Comparisons**: Rankings within departments
- **Custom Criteria**: Department-specific questions
- **Multi-language Support**: Localized interfaces

#### **4. Mobile Responsiveness**
- **Progressive Web App**: Installable on mobile devices
- **Touch Gestures**: Swipe navigation, tap-to-rate
- **Offline Mode**: Cache evaluations for later sync

#### **5. Integration Capabilities**
- **LMS Integration**: Connect with Moodle/Canvas
- **SSO Support**: Institutional login systems
- **API Endpoints**: RESTful API for third-party tools

### Code Quality Improvements

#### **Security Enhancements**
- **CSRF Protection**: Anti-forgery tokens
- **Rate Limiting**: Prevent brute force attacks
- **Input Sanitization**: Advanced filtering
- **HTTPS Enforcement**: Secure connections only

#### **Performance Optimizations**
- **Database Indexing**: Optimize query performance
- **Caching Layer**: Redis/Memcached integration
- **CDN Integration**: Static asset delivery
- **Lazy Loading**: On-demand content loading

#### **User Experience**
- **Progressive Enhancement**: Works without JavaScript
- **Accessibility**: WCAG compliance
- **Dark Mode**: User preference toggle
- **Keyboard Navigation**: Full keyboard support

---

## 📚 Commonly Used PHP Functions & Concepts

### Essential Functions You'll Encounter

| Function | Purpose | Example Usage |
| :--- | :--- | :--- |
| **`isset()`** | Check if variable exists and isn't null | `if (isset($_SESSION['user_id']))` |
| **`empty()`** | Check if variable is empty | `if (empty($username))` |
| **`header()`** | Send HTTP headers (redirects) | `header("Location: login.php")` |
| **`exit()`** | Stop script execution | `exit()` (always after redirects) |
| **`PDO::prepare()`** | Prepare SQL statement | `$stmt = $db->prepare("SELECT * FROM users")` |
| **`PDOStatement::execute()`** | Execute prepared statement | `$stmt->execute(['param' => $value])` |
| **`fetch()`** | Get one database row | `$user = $stmt->fetch(PDO::FETCH_ASSOC)` |
| **`fetchAll()`** | Get all database rows | `$users = $stmt->fetchAll(PDO::FETCH_ASSOC)` |
| **`htmlspecialchars()`** | Escape HTML characters | `echo htmlspecialchars($comment)` |
| **`password_hash()`** | Hash passwords securely | `password_hash($pass, PASSWORD_DEFAULT)` |
| **`password_verify()`** | Verify password against hash | `password_verify($pass, $hash)` |
| **`session_start()`** | Initialize session | `session_start()` (first line of PHP) |
| **`number_format()`** | Format numbers | `number_format(4.666, 1)` → "4.7" |

### Important Concepts

#### **Prepared Statements vs Direct Queries**
```php
// ❌ INSECURE - Direct query (SQL Injection vulnerable)
$name = $_POST['name'];
$query = "SELECT * FROM users WHERE name = '$name'";
$db->query($query);

// ✅ SECURE - Prepared statement
$stmt = $db->prepare("SELECT * FROM users WHERE name = ?");
$stmt->execute([$name]);
```

#### **Session Management**
```php
// Start session (must be first)
session_start();

// Store user data
$_SESSION['user_id'] = $user['id'];
$_SESSION['user_role'] = $user['role'];

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Logout
session_destroy();
```

#### **Error Handling**
```php
try {
    $stmt->execute();
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error = "Something went wrong. Please try again.";
}
```

---

## 📖 Resources for Further Learning

### Official Documentation
- **[PHP Manual](https://www.php.net/manual/en/)** - Comprehensive PHP reference
- **[PDO Documentation](https://www.php.net/manual/en/book.pdo.php)** - Database operations
- **[MySQL Reference](https://dev.mysql.com/doc/)** - Database design and queries

### Learning Platforms
- **[PHP: The Right Way](https://phptherightway.com/)** - Best practices guide
- **[SQLZoo](https://sqlzoo.net/)** - Interactive SQL learning
- **[FreeCodeCamp](https://www.freecodecamp.org/)** - Full-stack tutorials

### Tools & Libraries
- **[Chart.js](https://www.chartjs.org/)** - JavaScript charting library
- **[PHPMailer](https://github.com/PHPMailer/PHPMailer)** - Email sending
- **[Mermaid](https://mermaid.js.org/)** - Diagram generation
- **[Bootstrap](https://getbootstrap.com/)** - CSS framework

### Security Resources
- **[OWASP](https://owasp.org/)** - Web application security
- **[PHP Security Guide](https://phpsec.org/)** - PHP-specific security
- **[Have I Been Pwned](https://haveibeenpwned.com/)** - Password security awareness

---

## 🎯 Quick Start Checklist

### For New Developers
- [ ] Install Laragon/XAMPP/WAMP
- [ ] Clone/download the project
- [ ] Create database and run `backend/database_schema.sql`
- [ ] Configure database settings in `backend/config.php`
- [ ] Access `auth/login.php` and try demo accounts
- [ ] Register a new account and explore different user roles

### For Contributors
- [ ] Read this entire guide
- [ ] Study the existing code structure
- [ ] Understand the database relationships
- [ ] Test all user flows (student, teacher, admin)
- [ ] Check security implementations
- [ ] Review future enhancement ideas

---

> [!IMPORTANT]
> **Key Concept**: Always remember that PHP runs on the **Server** (before the page reaches the user) and JavaScript runs on the **Client** (after the page reaches the user). PHP prepares the meal; JavaScript provides the seasoning!

---

*This guide is continuously updated. Last updated: January 2026*
