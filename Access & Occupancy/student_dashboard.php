<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard - Ho Ho Hostel</title>
  <link rel="stylesheet" href="css/sidebar.css">
  <link rel="stylesheet" href="css/student_dashboard.css">
</head>
<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Welcome <span id="studentName">Student</span>
        </h1>
    </header>

    <div class="container">
        <div class="card">
            <h3>Room Access Status</h3>
            <p id="doorStatusText">Checking door status...</p>
        </div>

        <div class="card">
            <h3>My Room Details</h3>
            <p id="roomDetailsText">Loading...</p>
        </div>

         <div class="card">
            <h3>My Reports</h3>
            <a href="student_menu/access_history.php" style="display: inline-block; padding: 10px 15px; background: #1a2e5c; color: white; text-decoration: none; border-radius: 4px;">View Access History</a>
        </div>

        <div class="card">
            <h3>Notifications</h3>
            <ul>
                <!-- <li>Door tampering detected (Aug 18)</li>
                <li>System maintenance Aug 21</li> -->
            </ul>
        </div>
    </div>
</div>

</body>
<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { get, ref } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { requireAuthAndRole } from "./js/auth-guard.js";
  import { auth, db } from "./js/firebase-init.js";
  import { requireAuthAndRole } from "./js/auth-guard.js";
  import { auth } from "./js/firebase-init.js";

  requireAuthAndRole("student");

  const nameEl = document.getElementById('studentName');
  const detailsEl = document.getElementById('roomDetailsText');
  const doorEl = document.getElementById('doorStatusText');

  onAuthStateChanged(auth, async (user) => {
    if (!nameEl) return;
    if (!user) {
      window.location.href = 'login.php';
      return;
    }
    
    // Default
    nameEl.textContent = user.displayName || 'Student';
    
    // Fetch User Details for Room
    try {
        const snap = await get(ref(db, `users/${user.uid}`));
        if (snap.exists()) {
             const data = snap.val();
             if (data.assignedRoom && data.assignedBlock) {
                 // Update Header
                 const headerH1 = document.querySelector('header h1');
                 headerH1.innerHTML = `Welcome <span id="studentName">${data.fullname}</span> <br> <span style="font-size: 1rem; opacity: 0.8;">Room: ${data.assignedRoom} (Block ${data.assignedBlock})</span>`;
                 detailsEl.innerHTML = `<strong>Room:</strong> ${data.assignedRoom} <br> <strong>Block:</strong> ${data.assignedBlock} <br> <strong>Student ID:</strong> ${data.studentId || 'Pending'}`;
                 doorEl.innerHTML = `<strong>Door Locked:</strong> System Secured.`;
             } else {
                 detailsEl.innerHTML = `<span style="color:red">No room assigned yet by Admin.</span>`;
                 doorEl.innerHTML = `N/A - Room not assigned`;
             }
        }
    } catch (e) {
        console.error(e);
    }
  });
</script>
</html>