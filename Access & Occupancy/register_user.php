<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User account registration</title>
    <link rel="stylesheet" href="responsive.css" />
</head>

<body>
    <div class='row'>
        <header class='col-12'>
            <h1>DW APP</h1>
        </header>
    </div>
    <div class='row'>
        <div class='col-4'></div>
        <div class='col-4'>
           <?php
// Start session to handle error messages
session_start();

// Include database connection
include 'db_connect.php';

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $fullname = mysqli_real_escape_string($conn, $_POST["name"]);
    $email = mysqli_real_escape_string($conn, $_POST["email"]);
    $role = mysqli_real_escape_string($conn, $_POST["role"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Validate required fields
    if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        echo "Please fill in all required fields.";
        exit();
    }

    // Check if passwords match
    if ($password !== $confirm_password) {
        echo "Passwords do not match.";
        exit();
    }

    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user into database
    $sql = "INSERT INTO users (fullname, email, role, password) VALUES ('$fullname', '$email', '$role', '$hashed_password')";
    if (mysqli_query($conn, $sql)) {
        echo "<p>You have successfully registered</p>";
        echo "<a href='login.php'>Go to the login page</a>";
    } else {
        echo "Error: " . mysqli_error($conn);
    }

    mysqli_close($conn);
}
?>        </div>
        <div class='col-4'></div>
    </div>
</body>
</html>
