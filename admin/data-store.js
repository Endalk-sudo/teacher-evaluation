/**
 * data-store.js
 * Central Mock Data Store using localStorage
 * Context: Ethiopian University Technology Department
 */

const DefaultData = {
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
        { id: "INS-004", name: "Lec.  Genet Haile", email: "genet.h@uni.edu.et", role: "teacher", dept: "Civil Engineering", status: "Active" },

        // Admins
        { id: "ADM-001", name: "Admin Endalk", email: "admin@uni.edu.et", role: "admin", dept: "Administration", status: "Active" },
        { id: "ADM-002", name: "Dean Samuel", email: "dean.sam@uni.edu.et", role: "admin", dept: "Dean Office", status: "Active" }
    ],
    courses: [
        { id: "CS-101", name: "Introduction to Programming", dept: "Computer Science", section: "Year 1 - Section A", teacherId: "INS-001", teacherName: "Dr. Bekele Tadesse", status: "Active" },
        { id: "SE-301", name: "Software Architecture", dept: "Software Engineering", section: "Year 3 - Stream SE", teacherId: "INS-002", teacherName: "MSc. Almaz Ayana", status: "Active" },
        { id: "EE-202", name: "Circuit Analysis I", dept: "Electrical Engineering", section: "Year 2 - Section A", teacherId: "INS-003", teacherName: "Prof. Solomon Desta", status: "Active" },
        { id: "CS-205", name: "Data Structures & Algorithms", dept: "Computer Science", section: "Year 2 - Section B", teacherId: "INS-001", teacherName: "Dr. Bekele Tadesse", status: "Active" }
    ],
    evaluationPeriods: [
        { id: "EP-2016-2", name: "2016 E.C. Semester 2", start: "Feb 1, 2024", end: "June 30, 2024", status: "Closed", academicYear: "2016 E.C." },
        { id: "EP-2017-1", name: "2017 E.C. Semester 1", start: "Oct 15, 2024", end: "Feb 28, 2025", status: "Active", academicYear: "2017 E.C." }
    ],
    evaluationCriteria: [
        { id: "crt-1", title: "Teaching Quality", description: "How well does the teacher explain concepts and make the subject understandable?" },
        { id: "crt-2", title: "Communication", description: "Is the teacher easy to understand and willing to listen to questions?" },
        { id: "crt-3", title: "Fairness", description: "Does the teacher treat all students fairly and grade unbiasedly?" },
        { id: "crt-4", title: "Punctuality", description: "Does the teacher arrive on time and use class time effectively?" }
    ],
    assignments: [ 
        // Mock assignment linking Students to Courses/Teachers
        // status: Pending, Completed
        { id: "ASG-1", studentId: "ATR/1012/13", courseId: "CS-205", teacherId: "INS-001", status: "Completed" },
        { id: "ASG-2", studentId: "ATR/2301/14", courseId: "SE-301", teacherId: "INS-002", status: "Completed" },
        { id: "ASG-3", studentId: "ATR/2301/14", courseId: "CS-101", teacherId: "INS-001", status: "Pending" },
        { id: "ASG-4", studentId: "ATR/1100/13", courseId: "CS-205", teacherId: "INS-001", status: "Completed" }
    ],
    evaluationResults: [
        {
            id: "RES-1",
            assignmentId: "ASG-1",
            teacherId: "INS-001",
            courseId: "CS-205",
            periodId: "EP-2016-2",
            ratings: { "crt-1": 5, "crt-2": 4, "crt-3": 5, "crt-4": 4 },
            comment: "Dr. Bekele is amazing! He explains complex topics very clearly.",
            submittedAt: "2024-06-15"
        },
        {
            id: "RES-2",
            assignmentId: "ASG-4",
            teacherId: "INS-001",
            courseId: "CS-205",
            periodId: "EP-2016-2",
            ratings: { "crt-1": 4, "crt-2": 3, "crt-3": 5, "crt-4": 5 },
            comment: "Great course, but sometimes goes a bit too fast.",
            submittedAt: "2024-06-18"
        }
    ]
};

const DataStore = {
    init: function() {
        if (!localStorage.getItem('teEval_settings')) {
            this.saveAll(DefaultData);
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
    getSettings: () => JSON.parse(localStorage.getItem('teEval_settings')) || DefaultData.settings,
    getDepartments: () => JSON.parse(localStorage.getItem('teEval_depts')) || DefaultData.departments,
    getSections: () => JSON.parse(localStorage.getItem('teEval_sections')) || DefaultData.sections,
    getUsers: (role) => {
        const users = JSON.parse(localStorage.getItem('teEval_users')) || DefaultData.users;
        return role ? users.filter(u => u.role === role) : users;
    },
    getCourses: () => JSON.parse(localStorage.getItem('teEval_courses')) || DefaultData.courses,
    getPeriods: () => JSON.parse(localStorage.getItem('teEval_periods')) || DefaultData.evaluationPeriods,
    getCriteria: () => JSON.parse(localStorage.getItem('teEval_criteria')) || DefaultData.evaluationCriteria,
    getAssignments: () => JSON.parse(localStorage.getItem('teEval_assignments')) || DefaultData.assignments,
    getEvaluationResults: () => JSON.parse(localStorage.getItem('teEval_results')) || DefaultData.evaluationResults,

    // --- Actions ---
    
    // Users
    addUser: function(user) {
        const users = this.getUsers();
        users.push(user);
        localStorage.setItem('teEval_users', JSON.stringify(users));
        return user;
    },
    updateUser: function(updatedUser) {
        let users = this.getUsers();
        users = users.map(u => u.id === updatedUser.id ? updatedUser : u);
        localStorage.setItem('teEval_users', JSON.stringify(users));
    },
    deleteUser: function(userId) {
        let users = this.getUsers();
        users = users.filter(u => u.id !== userId);
        localStorage.setItem('teEval_users', JSON.stringify(users));
    },

    // Settings (Depts/Sections)
    addDepartment: function(dept) {
        const depts = this.getDepartments();
        if(!depts.includes(dept)) {
            depts.push(dept);
            localStorage.setItem('teEval_depts', JSON.stringify(depts));
        }
    },
    removeDepartment: function(dept) {
        let depts = this.getDepartments();
        depts = depts.filter(d => d !== dept);
        localStorage.setItem('teEval_depts', JSON.stringify(depts));
    },
    addSection: function(sec) {
        const secs = this.getSections();
        if(!secs.includes(sec)) {
            secs.push(sec);
            localStorage.setItem('teEval_sections', JSON.stringify(secs));
        }
    },
    removeSection: function(sec) {
        let secs = this.getSections();
        secs = secs.filter(s => s !== sec);
        localStorage.setItem('teEval_sections', JSON.stringify(secs));
    },
    updateGeneralSettings: function(settings) {
        localStorage.setItem('teEval_settings', JSON.stringify(settings));
    },

    // Courses
    addCourse: function(course) {
        const courses = this.getCourses();
        courses.push(course);
        localStorage.setItem('teEval_courses', JSON.stringify(courses));
    },
    deleteCourse: function(courseId) {
        let courses = this.getCourses();
        courses = courses.filter(c => c.id !== courseId);
        localStorage.setItem('teEval_courses', JSON.stringify(courses));
    },

    // Evaluation Periods
    addPeriod: function(period) {
        const periods = this.getPeriods();
        periods.push(period);
        localStorage.setItem('teEval_periods', JSON.stringify(periods));
    },

    // Criteria
    addCriteria: function(criteria) {
        const list = this.getCriteria();
        list.push(criteria);
        localStorage.setItem('teEval_criteria', JSON.stringify(list));
    },
    deleteCriteria: function(id) {
        let list = this.getCriteria();
        list = list.filter(c => c.id !== id);
        localStorage.setItem('teEval_criteria', JSON.stringify(list));
    },
    updateCriteria: function(updated) {
        let list = this.getCriteria();
        list = list.map(c => c.id === updated.id ? updated : c);
        localStorage.setItem('teEval_criteria', JSON.stringify(list));
    },
    
    // Evaluation Results
    addEvaluationResult: function(result) {
        const results = this.getEvaluationResults();
        results.push(result);
        localStorage.setItem('teEval_results', JSON.stringify(results));
    }
};

// Initialize on load if not present
DataStore.init();
