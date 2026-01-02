# Teacher Evaluation System: Comprehensive Project Guide

Welcome to the **Teacher Evaluation System** project guide! This document is designed to help you understand how the system is built, how the different parts interact, and the core concepts of web development using PHP and MySQL.

---

## 1. Project Overview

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

## 2. System Architecture

The project follows a standard **Client-Server Architecture**. Below is a visual representation of how data flows between the user and the system:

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

### Component Interaction:
1.  **Request Phase**: The user clicks a link (e.g., "My Teachers"). The browser sends an HTTP request to the server.
2.  **Authentication Phase**: PHP checks the `session_control.php` to see if a valid `$_SESSION['user_id']` exists. If not, it redirects to `login.php`.
3.  **Processing Phase**: PHP connects to the database using `config.php`, executes SQL queries to get teacher data, and processes any logic (like formatting dates).
4.  **Response Phase**: PHP "echoes" the data into the HTML template and sends the complete page back to the browser.

---

## 3. Database Design (ERD)

The database structure is designed to handle complex relationships between people, courses, and feedback.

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
```

### Table Breakdown:
- **`users`**: Central store for everyone. The `role` column ('student', 'teacher', 'admin') determines what they can see.
- **`evaluation_criteria`**: This makes the system flexible. Instead of hardcoding questions, an Admin can add new questions (e.g., "Was the teacher helpful?") directly in the database.
- **`evaluations` vs `evaluation_answers`**: 
    - `evaluations` is the "Header" (Who, When, What course).
    - `evaluation_answers` is the "Detail" (Question 1 = 5 stars, Question 2 = 4 stars).

---

## 4. Technical Workflow Deep Dive

### A. Authentication Security
We use modern standards to keep user data safe:
- **`password_hash($pass, PASSWORD_DEFAULT)`**: This turns "password123" into a long random string like `$2y$10$abc...`. Even if the database is stolen, hackers can't see the real passwords.
- **Role-Based Access Control (RBAC)**: In `session_control.php`, we have a function `checkRole(['admin'])`. You can place this at the top of any file to lock it down to specific users.

### B. Dynamic Evaluation Forms
When a student opens the evaluation page, PHP does the following:
1. Fetches all **Active** questions from `evaluation_criteria`.
2. Loops through them using a `foreach` loop to generate the star-rating inputs.
3. This ensures that if the Admin adds a 7th question tomorrow, it automatically appears on the student's page without changing any code!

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

> [!IMPORTANT]
> **Key Concept**: Always remember that PHP runs on the **Server** (before the page reaches the user) and JavaScript runs on the **Client** (after the page reaches the user). PHP prepares the meal; JavaScript provides the seasoning!
