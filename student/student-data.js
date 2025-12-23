/**
 * student-data.js
 * Student-specific Data Helpers
 * References the main DataStore and adds student-focused utilities
 */

// Default mock data if admin DataStore not loaded
const StudentDefaultData = {
    settings: {
        schoolName: "Addis Tech University - Dept of Technology",
        currentAcademicYear: "2017 E.C. (2024/25)",
        currentSemester: "Semester 1"
    },
    departments: [
        "Computer Science",
        "Software Engineering",
        "Electrical Engineering",
        "Information Systems",
        "Civil Engineering",
        "Mechanical Engineering"
    ],
    sections: [
        "Year 1 - Section A",
        "Year 1 - Section B",
        "Year 2 - Section A",
        "Year 2 - Section B",
        "Year 3 - Section A",
        "Year 3 - Stream SE",
        "Year 3 - Stream CS",
        "Year 4 - Final Year"
    ],
    users: [
        // Students
        { id: "ATR/1012/13", name: "Abebe Kebede", email: "abebe.k@uni.edu.et", role: "student", dept: "Computer Science", section: "Year 3 - Stream CS", status: "Active" },
        { id: "ATR/2301/14", name: "Tigist Alemu", email: "tigist.a@uni.edu.et", role: "student", dept: "Software Engineering", section: "Year 2 - Section A", status: "Active" },
        { id: "ATR/1100/13", name: "Dawit Melesse", email: "dawit.m@uni.edu.et", role: "student", dept: "Electrical Engineering", section: "Year 3 - Section A", status: "Active" },
        { id: "ATR/3090/15", name: "Hana Tesfaye", email: "hana.t@uni.edu.et", role: "student", dept: "Information Systems", section: "Year 1 - Section B", status: "Active" },
        { id: "ATR/4001/12", name: "Yonas Girma", email: "yonas.g@uni.edu.et", role: "student", dept: "Mechanical Engineering", section: "Year 4 - Final Year", status: "Inactive" },

        // Teachers
        { id: "INS-001", name: "Dr. Bekele Tadesse", email: "bekele.t@uni.edu.et", role: "teacher", dept: "Computer Science", status: "Active" },
        { id: "INS-002", name: "MSc. Almaz Ayana", email: "almaz.a@uni.edu.et", role: "teacher", dept: "Software Engineering", status: "Active" },
        { id: "INS-003", name: "Prof. Solomon Desta", email: "solomon.d@uni.edu.et", role: "teacher", dept: "Electrical Engineering", status: "Active" },
        { id: "INS-004", name: "Lec. Genet Haile", email: "genet.h@uni.edu.et", role: "teacher", dept: "Civil Engineering", status: "Active" },
        { id: "INS-005", name: "Dr. Mekonnen Alemu", email: "mekonnen.a@uni.edu.et", role: "teacher", dept: "Computer Science", status: "Active" },
        { id: "INS-006", name: "MSc. Hiwot Bekele", email: "hiwot.b@uni.edu.et", role: "teacher", dept: "Software Engineering", status: "Active" },

        // Admins
        { id: "ADM-001", name: "Admin Endalk", email: "admin@uni.edu.et", role: "admin", dept: "Administration", status: "Active" },
        { id: "ADM-002", name: "Dean Samuel", email: "dean.sam@uni.edu.et", role: "admin", dept: "Dean Office", status: "Active" }
    ],
    courses: [
        { id: "CS-101", name: "Introduction to Programming", dept: "Computer Science", section: "Year 1 - Section A", teacherId: "INS-001", teacherName: "Dr. Bekele Tadesse", status: "Active" },
        { id: "SE-301", name: "Software Architecture", dept: "Software Engineering", section: "Year 3 - Stream SE", teacherId: "INS-002", teacherName: "MSc. Almaz Ayana", status: "Active" },
        { id: "EE-202", name: "Circuit Analysis I", dept: "Electrical Engineering", section: "Year 2 - Section A", teacherId: "INS-003", teacherName: "Prof. Solomon Desta", status: "Active" },
        { id: "CS-205", name: "Data Structures & Algorithms", dept: "Computer Science", section: "Year 3 - Stream CS", teacherId: "INS-001", teacherName: "Dr. Bekele Tadesse", status: "Active" },
        { id: "CS-301", name: "Database Systems", dept: "Computer Science", section: "Year 3 - Stream CS", teacherId: "INS-005", teacherName: "Dr. Mekonnen Alemu", status: "Active" },
        { id: "CS-302", name: "Computer Networks", dept: "Computer Science", section: "Year 3 - Stream CS", teacherId: "INS-001", teacherName: "Dr. Bekele Tadesse", status: "Active" },
        { id: "SE-302", name: "Software Testing", dept: "Software Engineering", section: "Year 3 - Stream SE", teacherId: "INS-006", teacherName: "MSc. Hiwot Bekele", status: "Active" }
    ],
    evaluationPeriods: [
        { id: "EP-2016-2", name: "2016 E.C. Semester 2", start: "Feb 1, 2024", end: "June 30, 2024", status: "Closed", academicYear: "2016 E.C." },
        { id: "EP-2017-1", name: "2017 E.C. Semester 1", start: "Oct 15, 2024", end: "Feb 28, 2025", status: "Active", academicYear: "2017 E.C." }
    ],
    evaluationCriteria: [
        { id: "crt-1", title: "Teaching Quality", description: "How well does the teacher explain concepts and make the subject understandable?" },
        { id: "crt-2", title: "Communication", description: "Is the teacher easy to understand and willing to listen to questions?" },
        { id: "crt-3", title: "Fairness", description: "Does the teacher treat all students fairly and grade unbiasedly?" },
        { id: "crt-4", title: "Punctuality", description: "Does the teacher arrive on time and use class time effectively?" },
        { id: "crt-5", title: "Knowledge of Subject", description: "Does the teacher demonstrate strong knowledge of the subject matter?" },
        { id: "crt-6", title: "Course Materials", description: "Are the course materials, handouts, and resources helpful and well-organized?" }
    ],
    assignments: [
        // Assignments for Abebe Kebede (ATR/1012/13) - CS Year 3
        { id: "ASG-1", studentId: "ATR/1012/13", courseId: "CS-205", teacherId: "INS-001", status: "Completed" },
        { id: "ASG-2", studentId: "ATR/1012/13", courseId: "CS-301", teacherId: "INS-005", status: "Pending" },
        { id: "ASG-3", studentId: "ATR/1012/13", courseId: "CS-302", teacherId: "INS-001", status: "Pending" },
        
        // Assignments for Tigist Alemu (ATR/2301/14) - SE
        { id: "ASG-4", studentId: "ATR/2301/14", courseId: "SE-301", teacherId: "INS-002", status: "Completed" },
        { id: "ASG-5", studentId: "ATR/2301/14", courseId: "CS-101", teacherId: "INS-001", status: "Pending" },
        { id: "ASG-6", studentId: "ATR/2301/14", courseId: "SE-302", teacherId: "INS-006", status: "Pending" },
        
        // Assignments for Dawit Melesse (ATR/1100/13) - EE
        { id: "ASG-7", studentId: "ATR/1100/13", courseId: "CS-205", teacherId: "INS-001", status: "Completed" },
        { id: "ASG-8", studentId: "ATR/1100/13", courseId: "EE-202", teacherId: "INS-003", status: "Pending" }
    ],
    evaluationResults: [
        {
            id: "RES-1",
            assignmentId: "ASG-1",
            studentId: "ATR/1012/13",
            teacherId: "INS-001",
            courseId: "CS-205",
            periodId: "EP-2017-1",
            ratings: { "crt-1": 5, "crt-2": 4, "crt-3": 5, "crt-4": 4, "crt-5": 5, "crt-6": 4 },
            comment: "Dr. Bekele is amazing! He explains complex data structures very clearly.",
            submittedAt: "2024-12-15"
        },
        {
            id: "RES-2",
            assignmentId: "ASG-4",
            studentId: "ATR/2301/14",
            teacherId: "INS-002",
            courseId: "SE-301",
            periodId: "EP-2017-1",
            ratings: { "crt-1": 4, "crt-2": 5, "crt-3": 5, "crt-4": 5, "crt-5": 4, "crt-6": 4 },
            comment: "MSc. Almaz explains software architecture concepts very well. Great course!",
            submittedAt: "2024-12-18"
        },
        {
            id: "RES-3",
            assignmentId: "ASG-7",
            studentId: "ATR/1100/13",
            teacherId: "INS-001",
            courseId: "CS-205",
            periodId: "EP-2016-2",
            ratings: { "crt-1": 4, "crt-2": 3, "crt-3": 5, "crt-4": 5, "crt-5": 5, "crt-6": 3 },
            comment: "Great course, but sometimes goes a bit too fast.",
            submittedAt: "2024-06-18"
        }
    ]
};

// Student Data Store
const StudentDataStore = {
    // Mock current logged-in student (for demo purposes)
    CURRENT_STUDENT_ID: "ATR/1012/13",
    
    init: function() {
        if (!localStorage.getItem('teEval_settings')) {
            this.saveAll(StudentDefaultData);
        }
    },

    saveAll: function(data) {
        localStorage.setItem('teEval_settings', JSON.stringify(data.settings));
        localStorage.setItem('teEval_depts', JSON.stringify(data.departments));
        localStorage.setItem('teEval_sections', JSON.stringify(data.sections));
        localStorage.setItem('teEval_users', JSON.stringify(data.users));
        localStorage.setItem('teEval_courses', JSON.stringify(data.courses));
        localStorage.setItem('teEval_periods', JSON.stringify(data.evaluationPeriods));
        localStorage.setItem('teEval_criteria', JSON.stringify(data.evaluationCriteria));
        localStorage.setItem('teEval_assignments', JSON.stringify(data.assignments));
        localStorage.setItem('teEval_results', JSON.stringify(data.evaluationResults));
    },

    reset: function() {
        localStorage.clear();
        this.init();
        location.reload();
    },

    // --- Getters ---
    getSettings: () => JSON.parse(localStorage.getItem('teEval_settings')) || StudentDefaultData.settings,
    getDepartments: () => JSON.parse(localStorage.getItem('teEval_depts')) || StudentDefaultData.departments,
    getSections: () => JSON.parse(localStorage.getItem('teEval_sections')) || StudentDefaultData.sections,
    
    getUsers: function(role) {
        const users = JSON.parse(localStorage.getItem('teEval_users')) || StudentDefaultData.users;
        return role ? users.filter(u => u.role === role) : users;
    },
    
    getUserById: function(userId) {
        const users = this.getUsers();
        return users.find(u => u.id === userId);
    },
    
    getCourses: () => JSON.parse(localStorage.getItem('teEval_courses')) || StudentDefaultData.courses,
    
    getCourseById: function(courseId) {
        const courses = this.getCourses();
        return courses.find(c => c.id === courseId);
    },
    
    getPeriods: () => JSON.parse(localStorage.getItem('teEval_periods')) || StudentDefaultData.evaluationPeriods,
    
    getActivePeriod: function() {
        const periods = this.getPeriods();
        return periods.find(p => p.status === 'Active');
    },
    
    getCriteria: () => JSON.parse(localStorage.getItem('teEval_criteria')) || StudentDefaultData.evaluationCriteria,
    getAssignments: () => JSON.parse(localStorage.getItem('teEval_assignments')) || StudentDefaultData.assignments,
    getEvaluationResults: () => JSON.parse(localStorage.getItem('teEval_results')) || StudentDefaultData.evaluationResults,

    // --- Student-Specific Methods ---
    
    /**
     * Get the currently logged-in student (mock)
     */
    getCurrentStudent: function() {
        return this.getUserById(this.CURRENT_STUDENT_ID);
    },
    
    /**
     * Get all assignments for a specific student
     */
    getStudentAssignments: function(studentId) {
        const assignments = this.getAssignments();
        return assignments.filter(a => a.studentId === studentId);
    },
    
    /**
     * Get pending evaluations for a student
     */
    getPendingEvaluations: function(studentId) {
        const assignments = this.getStudentAssignments(studentId);
        const pending = assignments.filter(a => a.status === 'Pending');
        
        // Enrich with course and teacher info
        return pending.map(a => {
            const course = this.getCourseById(a.courseId);
            const teacher = this.getUserById(a.teacherId);
            return {
                ...a,
                courseName: course ? course.name : 'Unknown Course',
                teacherName: teacher ? teacher.name : 'Unknown Teacher',
                department: course ? course.dept : ''
            };
        });
    },
    
    /**
     * Get completed evaluations for a student
     */
    getCompletedEvaluations: function(studentId) {
        const results = this.getEvaluationResults();
        const studentResults = results.filter(r => r.studentId === studentId);
        
        // Enrich with course and teacher info
        return studentResults.map(r => {
            const course = this.getCourseById(r.courseId);
            const teacher = this.getUserById(r.teacherId);
            return {
                ...r,
                courseName: course ? course.name : 'Unknown Course',
                teacherName: teacher ? teacher.name : 'Unknown Teacher',
                department: course ? course.dept : ''
            };
        });
    },
    
    /**
     * Get assignment by ID with enriched data
     */
    getAssignmentById: function(assignmentId) {
        const assignments = this.getAssignments();
        const assignment = assignments.find(a => a.id === assignmentId);
        
        if (!assignment) return null;
        
        const course = this.getCourseById(assignment.courseId);
        const teacher = this.getUserById(assignment.teacherId);
        
        return {
            ...assignment,
            courseName: course ? course.name : 'Unknown Course',
            teacherName: teacher ? teacher.name : 'Unknown Teacher',
            department: course ? course.dept : ''
        };
    },
    
    /**
     * Submit an evaluation
     */
    submitEvaluation: function(assignmentId, ratings, comment) {
        const assignment = this.getAssignmentById(assignmentId);
        if (!assignment) {
            console.error('Assignment not found:', assignmentId);
            return false;
        }
        
        const activePeriod = this.getActivePeriod();
        
        // Create evaluation result
        const result = {
            id: 'RES-' + Date.now(),
            assignmentId: assignmentId,
            studentId: assignment.studentId,
            teacherId: assignment.teacherId,
            courseId: assignment.courseId,
            periodId: activePeriod ? activePeriod.id : 'EP-UNKNOWN',
            ratings: ratings,
            comment: comment,
            submittedAt: new Date().toISOString().split('T')[0]
        };
        
        // Save result
        const results = this.getEvaluationResults();
        results.push(result);
        localStorage.setItem('teEval_results', JSON.stringify(results));
        
        // Update assignment status
        const assignments = this.getAssignments();
        const updatedAssignments = assignments.map(a => {
            if (a.id === assignmentId) {
                return { ...a, status: 'Completed' };
            }
            return a;
        });
        localStorage.setItem('teEval_assignments', JSON.stringify(updatedAssignments));
        
        return true;
    },
    
    /**
     * Get evaluation statistics for a student
     */
    getStudentStats: function(studentId) {
        const assignments = this.getStudentAssignments(studentId);
        const pending = assignments.filter(a => a.status === 'Pending').length;
        const completed = assignments.filter(a => a.status === 'Completed').length;
        
        return {
            total: assignments.length,
            pending: pending,
            completed: completed,
            completionPercentage: assignments.length > 0 
                ? Math.round((completed / assignments.length) * 100) 
                : 0
        };
    }
};

// Initialize on load
StudentDataStore.init();
