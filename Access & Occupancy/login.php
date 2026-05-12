<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hostel Room Management System</title>
    <style>
        * {
            /* margin: 0;
            padding: 0;
            box-sizing: border-box; */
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
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .form-title {
            text-align: center;
            margin-bottom: 25px;
            color: #2c3e50;
            font-size: 1.8rem;
        }
        
        /* Form Styles */
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #34495e; }
        input {
            width: 100%;
            padding: 14px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box; /* Ensure padding doesn't affect width */
        }
        input:focus { border-color: #3498db; outline: none; }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn:hover { background: #2980b9; }
        
        .links {
            margin-top: 20px;
            text-align: center;
            font-size: 16px;
        }
        .links a { color: #3498db; text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; }

        /* Responsive */
        @media (max-width: 850px) {
            .split-wrapper {
                flex-direction: column;
                text-align: center;
                gap: 30px;
            }
            header {
                text-align: center;
                padding-right: 0;
            }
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
         <h2 class="form-title">Login to Your Account</h2>
        
        <form id="loginForm" action="#" method="POST" onsubmit="return validateLogin()">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
            </div>
            
            <!-- <div class="remember-forgot">
                <div class="remember">
                    <input type="checkbox" id="remember_me" name="remember_me" value="1">
                    <label for="remember_me">Remember me</label>
                </div>
                
                <a href="#" class="forgot-password">Forgot password?</a>
            </div> -->
            
            <button type="submit" class="btn">Sign in</button>
        </form>
        
        <div class="links">
            Don't have an account? <a href="register.php">Create account</a>
        </div>
    </div>

        </div>
    </div> <!-- End split-wrapper -->

    <script>
        /* function togglePassword() {
            const passwordField = document.getElementById("password");
            const toggle = document.querySelector(".password-toggle");
            if (passwordField.type === "password") {
                passwordField.type = "text";
                toggle.textContent = "Hide";
            } else {
                passwordField.type = "password";
                toggle.textContent = "Show";
            }
        } */

        // Form validation
        function validateLogin() {
            const email = document.getElementById("email").value;
            const password = document.getElementById("password").value;
            
            if (!email || !password) {
                alert("Please fill in both email and password fields.");
                return false;
            }
            
            // Basic email validation
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email)) {
                alert("Please enter a valid email address.");
                return false;
            }
            
            return true;
        }
    </script>

    <script type="module">
        import { signInWithEmailAndPassword, setPersistence, browserLocalPersistence, browserSessionPersistence } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
        import { get, ref } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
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

        async function getUserRole(uid) {
            const snap = await get(ref(db, `users/${uid}/role`));
            return snap.exists() ? snap.val() : null;
        }

        const form = document.getElementById("loginForm");
        if (form) {
            form.addEventListener("submit", async (e) => {
                e.preventDefault();

                if (!validateLogin()) return;

                const email = document.getElementById("email").value;
                const password = document.getElementById("password").value;
                const remember = document.getElementById("remember_me")?.checked;

                try {
                    await setPersistence(auth, remember ? browserLocalPersistence : browserSessionPersistence);
                    const cred = await signInWithEmailAndPassword(auth, email, password);
                    const role = await getUserRole(cred.user.uid);

                    if (!role) {
                        alert("Login succeeded, but no role was found for this user.");
                        return;
                    }

                    alert("Login successful");
                    window.location.href = roleToDashboard(role);
                } catch (err) {
                    alert("Wrong password or username");
                }
            });
        }
    </script>
</body>
</html>