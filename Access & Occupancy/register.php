<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hostel Room Management System</title>
    <style>
        * {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #445288;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .split-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            max-width: 1100px;
            width: 100%;
            gap: 50px;
        }
        
        header {
            flex: 1;
            text-align: left;
            color: white;
            padding-right: 20px;
        }
        
        header h1 {
            font-size: 2.5rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            margin-bottom: 15px;
            line-height: 1.2;
        }
        
        header p {
            font-size: 1.3rem;
            opacity: 0.9;
        }
        
        .container {
            flex: 1;
            background: rgba(255, 255, 255, 0.95);
            max-width: 450px;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .form-title {
            text-align: center;
            margin-bottom: 20px;
            color: #2c3e50;
            font-size: 1.5rem;
        }
        
        .form-group { margin-bottom: 15px; }
        
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #34495e;
            font-size: 0.95rem;
        }
        
        input, select {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            transition: border-color 0.3s;
            box-sizing: border-box; 
        }
        
        input:focus, select:focus { border-color: #3498db; outline: none; }
        
        .password-container { position: relative; }
        .password-toggle { position: absolute; right: 12px; top: 12px; cursor: pointer; color: #7f8c8d; font-size: 13px; font-weight: 600; }
        
        .strength-meter { height: 4px; border-radius: 2px; margin-top: 6px; background: #eee; overflow: hidden; }
        .strength-meter div { height: 100%; width: 0%; transition: width 0.3s, background 0.3s; }
        .weak { width: 33.33% !important; background: #e74c3c; }
        .medium { width: 66.66% !important; background: #f39c12; }
        .strong { width: 100% !important; background: #2ecc71; }
        
        .strength-text { font-size: 11px; margin-top: 4px; font-weight: 600; text-align: right; }
        .weak-text { color: #e74c3c; }
        .medium-text { color: #f39c12; }
        .strong-text { color: #2ecc71; }
        
        .btn {
            width: 100%;
            padding: 13px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        .btn:hover { background: #2980b9; }
        
        .links { margin-top: 15px; text-align: center; font-size: 15px; }
        .links a { color: #3498db; text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; }
        .error-message { color: #e74c3c; font-size: 13px; margin-top: 4px; display: none; }
        
        @media (max-width: 850px) {
            .split-wrapper { flex-direction: column; text-align: center; gap: 30px; }
            header { text-align: center; padding-right: 0; }
            header h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>
    <div class="split-wrapper">
        <header>
        <h1>Hostel Room Management and Occupancy Monitoring System for Ho Ho Hostels</h1>
        <p>Secure access management for hostel residents and administrators</p>
    </header>
    
    <div class="container">
        <h2 class="form-title">Create Account</h2>
        
        <form id="registerForm" action="#" method="POST" onsubmit="return validateForm()">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" placeholder="Enter your full name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" placeholder="Create a strong password" required>
                </div>
                <div class="strength-meter">
                    <div id="strength-bar"></div>
                </div>
                <div id="strength-text" class="strength-text"></div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                <div id="confirm-error" class="error-message">Passwords do not match</div>
            </div>
            
            <div class="form-group">
                <label for="role">Account Type</label>
                <select id="role" name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="student">Student</option>
                    <!-- <option value="admin">Administrator</option> -->
                    <option value="warden">Warden</option>
                </select>
            </div>
            
            <button type="submit" class="btn">Sign Up</button>
        </form>
        
        <div class="links">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
    </div> <!-- End split-wrapper -->

    <script>
        // Password strength indicator
        document.getElementById("password").addEventListener("input", function() {
            const val = this.value;
            const strengthBar = document.getElementById("strength-bar");
            const strengthText = document.getElementById("strength-text");
            
            // Reset
            strengthBar.className = "";
            strengthText.className = "strength-text";
            strengthText.textContent = "";
            
            if (val.length === 0) {
                return;
            }
            
            // Check strength
            let strength = 0;
            
            // Length check
            if (val.length >= 8) strength++;
            if (val.length >= 12) strength++;
            
            // Character variety checks
            if (/[A-Z]/.test(val)) strength++; // Uppercase letters
            if (/[0-9]/.test(val)) strength++; // Numbers
            if (/[^A-Za-z0-9]/.test(val)) strength++; // Special characters
            
            // Display strength
            if (strength <= 2) {
                strengthBar.className = "weak";
                strengthText.className = "strength-text weak-text";
                strengthText.textContent = "Weak password";
            } else if (strength <= 4) {
                strengthBar.className = "medium";
                strengthText.className = "strength-text medium-text";
                strengthText.textContent = "Medium strength";
            } else {
                strengthBar.className = "strong";
                strengthText.className = "strength-text strong-text";
                strengthText.textContent = "Strong password";
            }
        });

        // Confirm password validation
        document.getElementById("confirm_password").addEventListener("input", function() {
            const password = document.getElementById("password").value;
            const confirmError = document.getElementById("confirm-error");
            
            if (this.value !== password) {
                confirmError.style.display = "block";
            } else {
                confirmError.style.display = "none";
            }
        });

        // Form validation
        function validateForm() {
            const password = document.getElementById("password").value;
            const confirmPass = document.getElementById("confirm_password").value;
            
            if (password !== confirmPass) {
                alert("Passwords do not match!");
                return false;
            }
            
            return true;
        }
    </script>

    <script type="module">
        import { createUserWithEmailAndPassword, updateProfile } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
        import { set, ref, get } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
        import { auth, db } from "./js/firebase-init.js";

        function roleToDashboard(role) {
            switch (role) {
                case "admin":
                    return "admin_dashboard.php";
                case "warden":
                    return "warden_dashboard.php";
                default:
                    return "student_dashboard.php";
            }
        }

        const form = document.getElementById("registerForm");
        if (form) {
            form.addEventListener("submit", async (e) => {
                e.preventDefault();

                if (!validateForm()) return;

                const fullname = document.getElementById("name").value.trim();
                const email = document.getElementById("email").value.trim();
                const password = document.getElementById("password").value;
                const role = document.getElementById("role").value;

                try {
                    // Pre-flight check: If role is student, they MUST exist in the Admin's students node first.
                    let studentRecord = null;
                    let studentKey = null;

                    if (role === 'student') {
                        document.querySelector('.btn').textContent = "Verifying...";
                        const studentsRef = ref(db, 'students');
                        const snapshot = await get(studentsRef);
                        
                        let matchFound = false;
                        if (snapshot.exists()) {
                            snapshot.forEach(child => {
                                const s = child.val();
                                if (s.name && s.name.toLowerCase().trim() === fullname.toLowerCase()) {
                                    matchFound = true;
                                    studentRecord = s;
                                    studentKey = child.key;
                                }
                            });
                        }

                        if (!matchFound) {
                            console.warn("Student name not found in Admin registry. Account created without automatic room linking.");
                            // We no longer block registration here, they can still create the account.
                        }
                    }

                    document.querySelector('.btn').textContent = "Creating Account...";
                    
                    // 1. Create Auth User
                    const cred = await createUserWithEmailAndPassword(auth, email, password);
                    await updateProfile(cred.user, { displayName: fullname });
                    
                    // 2. Prepare User Data
                    const userData = {
                        fullname,
                        email,
                        role,
                        createdAt: Date.now()
                    };

                    // 3. Link Student Data
                    if (role === 'student' && studentRecord) {
                        userData.studentKey = studentKey;
                        userData.assignedRoom = studentRecord.room || null;
                        userData.assignedBlock = studentRecord.block || null;
                        userData.studentId = studentRecord.studentId || null;
                        userData.rfid = studentRecord.rfid || null;
                    }

                    // 4. Save to Database
                    await set(ref(db, `users/${cred.user.uid}`), userData);

                    alert("Account created");
                    window.location.href = roleToDashboard(role);
                } catch (err) {
                    document.querySelector('.btn').textContent = "Sign Up";
                    alert(err?.message || "Registration failed.");
                }
            });
        }
    </script>
</body>
</html>