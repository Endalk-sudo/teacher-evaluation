# Teacher Evaluation System: Official User Guide

Welcome to the **Teacher Evaluation System**! This guide provides step-by-step instructions for Students, Teachers, and Administrators to use the platform effectively.

---

## 🚀 Getting Started

### 1. Login & Access
The system provides a secure and user-friendly login experience (`auth/login.php`).

- **Demo Access**: The login page includes **Quick Demo Tools**. You can instantly log in as a test user by clicking the buttons:
  - **Abebe Kebede** (Admin)
  - **Dawit Yohannes** (Teacher)
  - **Bereket Assefa** (Student)
- **Standard Login**: Enter your registered **Username** and **Password**.
- **Security**: The system uses real-time validation. If you miss a field, the form will shake and highlight the error immediately.
- **Password Visibility**: Click the eye icon (👁️) to reveal your password while typing.

### 2. Registration
New users can create an account via the Registration page (`auth/register.php`).

- **Dynamic Forms**: The form adjusts based on your role.
  - If you select **Student**, a "Section" dropdown appears.
  - If you select **Teacher**, the "Section" field disappears.
- **Validation**:
  - Passwords must be at least **6 characters**.
  - Passwords must match the confirmation field.
  - Usernames and Emails are checked for uniqueness.
- **Account Status**: Newly registered accounts are set to **Pending** (or Active depending on configuration). Contact an admin if you cannot log in immediately.

---

## 📚 Tutorial: How to Add Data & Evaluate (End-to-End)

This section guides you through the complete lifecycle: creating users, setting up classes, and submitting an evaluation.

### Step 1: Add New Users (Admin)
1.  Log in as **Admin**.
2.  Navigate to **Users** in the sidebar.
3.  Click **Add New User**:
    -   **Teacher**: Create a user (e.g., Name: "Dr. Almaz", Role: "Teacher", ID: "TCH/001").
    -   **Student**: Create a user (e.g., Name: "Kaleb", Role: "Student", ID: "STU/001").
4.  *Tip*: You can also Approve pending self-registered users from this list.

### Step 2: Set Up Data - Classes & Enrollments (Admin)
Before a student can evaluate, they must be enrolled in a class taught by a teacher.
1.  Navigate to **Classes**.
2.  Click **Add New Class**:
    -   **Course**: Select or Create a Course (e.g., "Biology 101").
    -   **Teacher**: Select the teacher you created ("Dr. Almaz").
    -   **Section**: Choose the section the student belongs to (e.g., "Year 1 - Section A").
    -   **Academic Year**: Ensure the current year is active.
3.  **Enroll Students**:
    -   Often automatic based on Section, but you can manually verify in **Manage Enrollments**.
    -   Ensure "Kaleb" is listed in "Biology 101".

### Step 3: Open an Evaluation Period (Admin)
1.  Navigate to **Evaluations**.
2.  Look for **Evaluation Periods**.
3.  Click **Create New Period** (or edit an existing one).
    -   **Title**: "Semester 1 Finals".
    -   **Status**: Set to **Active** (Open).
    -   **Dates**: Ensure today's date falls within the Start/End range.

### Step 4: Submit Evaluation (Student)
1.  Log out and log back in as the **Student** ("Kaleb").
2.  Go to **My Teachers**.
3.  You should see "Biology 101 - Dr. Almaz".
4.  Click the **Evaluate** button.
5.  Fill out the form (rate 1-5 stars) and click **Submit**.

### Step 5: View Results (Teacher/Admin)
1.  Log in as the **Teacher** ("Dr. Almaz") or **Admin**.
2.  Go to **Evaluation Results**.
3.  Select the period ("Semester 1 Finals").
4.  You will see the new rating and any comments submitted by Kaleb.

---

## 🎓 Student Module

### Dashboard
The Student Dashboard (`student/student.php`) is your central hub.
- **Overview**: View your profile details (Name, ID, Department).
- **Navigation**: Use the sidebar to access 'My Teachers', 'Completed Evaluations', and 'Settings'.

### Evaluating Teachers
1.  Navigate to **My Teachers**.
2.  You will see a list of courses and teachers you are enrolled in.
3.  **Active Evaluations**: If an evaluation period is **OPEN**, you will see an "Evaluate" button.
4.  **The Form**:
    -   Criteria are listed in a clear table or card format.
    -   Rate each criterion from **1 (Poor)** to **5 (Excellent)**.
    -   All fields are required.
    -   Add optional text comments at the bottom.
5.  **Submission**: Click "Submit Evaluation". once submitted, it cannot be changed.

### History
- Check **Completed Evaluations** to see a log of who you have evaluated and when.

---

## 👨‍🏫 Teacher Module

### Dashboard
The Teacher interface (`teacher/dashboard.php`) features a **Minimalist Black & White Design** for focus and clarity.
- **Stats at a Glance**: View total Assigned Classes and Pending Evaluations.
- **Recent Feedback**: See the latest anonymous comments from students.

### Viewing Results
1.  Go to **Evaluation Results**.
2.  **Select Period**: Choose an evaluation period (e.g., "Semester 1 2026").
3.  **Visual Reports**:
    -   Results are displayed in elegant, high-contrast cards.
    -   See your **Average Rating** per class.
    -   View breakdown by criteria (e.g., "Subject Knowledge: 4.8/5").
    -   Read anonymous student comments to understand feedback.

---

## 👑 Admin Module

### Dashboard
The Admin Dashboard (`admin/dashboard.php`) provides a bird's-eye view of the system.
- **Metrics**: Total Students, Teachers, and Active Evaluation Periods.
- **Quick Actions**: Links to manage users, classes, and settings.

### User Management
-   **Add Users**: Create Students, Teachers, or Admins.
-   **Search**: Filter users by name or ID.
-   **Edit/Delete**: Update user details.
    -   *Note*: You cannot delete a user if they have active dependencies (e.g., evaluations). The system will warn you.
-   **Reset Password**: Admins can reset user passwords if forgotten.

### Evaluation Management
1.  **Periods**:
    -   Create new Evaluation Periods (e.g., "Finals 2026").
    -   **Open/Close**: Toggle the status to allow or stop student submissions.
2.  **Criteria**:
    -   Add or Edit evaluation questions (e.g., "Punctuality", "Clarity").
    -   Mark criteria as Required or Optional.
3.  **Submissions**:
    -   Monitor real-time submission progress.

### Reports & Settings
-   **Reports**: Generate summaries of teacher performance.
-   **Settings**: Manage your own admin profile and security.

---

## 🛠 Troubleshooting & FAQ

### Q: I can't log in!
-   **Check Credentials**: Ensure your username is correct.
-   **Account Status**: If you just registered, your account might be **Pending**. Ask an admin to activate it.
-   **Password**: Ask an admin to reset your password.

### Q: I don't see any teachers to evaluate.
-   **Enrollment**: You might not be enrolled in any classes. Contact an admin.
-   **Closed Period**: The evaluation period might be closed. Evaluations are only allowed during specific windows.

### Q: Can I change my evaluation after submitting?
-   **No**. To ensure integrity, submitted evaluations are final.

---

## 🔒 Technical Notes

-   **Browser Support**: Chrome, Firefox, Edge, Safari (latest versions).
-   **Mobile Friendly**: The system is fully responsive and works on phones and tablets.
-   **Security**: All passwords are hashed (encrypted). Forms are protected against common web attacks.

---

*Teacher Evaluation System © 2026*
