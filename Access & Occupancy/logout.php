<?php
session_start();
// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Delete the user_id cookie
setcookie("user_id", "", time() - 3600, "/");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging out...</title>
</head>
<body>
    <p>Logging out...</p>

    <script type="module">
        import { signOut } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
        import { auth } from "./js/firebase-init.js";

        try {
            await signOut(auth);
        } catch (e) {
        }

        window.location.href = "login.php";
    </script>

    <noscript>
        <a href="login.php">Continue</a>
    </noscript>
</body>
</html>