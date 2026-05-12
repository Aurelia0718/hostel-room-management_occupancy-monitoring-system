<?php
// Start the session
session_start();

// Include database connection
include 'db_connect.php';

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get form data
    $username = mysqli_real_escape_string($conn, $_POST["email"]); // Using email as username
    $password = $_POST["password"];
    $remember = isset($_POST["remember_me"]) ? 1 : 0;

    // Validate inputs
    if (empty($username) || empty($password)) {
        $_SESSION['login_error'] = "Please enter both email and password.";
        header("Location: login.php");
        exit();
    }

    // Prepare and execute query
    $sql = "SELECT user_id, fullname, password, role FROM users WHERE email = '$username'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['isloggedin'] = true;

            // Set remember me cookie if requested
            if ($remember == 1) {
                setcookie("user_id", $user['user_id'], time() + (86400 * 30), "/"); // 30 days
            }

            // Redirect based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: admin_dashboard.php");
                    break;
                case 'warden':
                    header("Location: warden_dashboard.php");
                    break;
                default:
                    header("Location: student_dashboard.php");
            }
            exit();
        } else {
            $_SESSION['login_error'] = "Invalid password.";
            header("Location: login.php");
            exit();
        }
    } else {
        $_SESSION['login_error'] = "No account found with that email.";
        header("Location: login.php");
        exit();
    }

    // Close connection
    mysqli_close($conn);
} else {
    // If not a POST request, redirect to login page
    header("Location: login.php");
    exit();
}
?>