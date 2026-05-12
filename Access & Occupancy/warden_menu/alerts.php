<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Alerts - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/warden_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            System Alerts - <span id="roleName">Warden</span>
        </h1>
    </header>

    <div class="container">
        
        <div class="card full-width">
            <h3>Active Anomalies</h3>
            
            <div class="alert-item priority-critical">
                <div>
                    <div class="alert-title"><ion-icon name="flame" style="color:red;"></ion-icon> Fire Alarm Triggered - Block B</div>
                    <div class="alert-meta">Location: 2nd Floor Kitchen | Time: 1 min ago</div>
                </div>
                <button class="resolve-btn">Acknowledge</button>
            </div>

            <div class="alert-item priority-critical">
                <div>
                    <div class="alert-title"><ion-icon name="lock-open" style="color:red;"></ion-icon> Door Forced Open</div>
                    <div class="alert-meta">Location: Main Entrance (Side) | Time: 15 mins ago</div>
                </div>
                <button class="resolve-btn">Mark Resolved</button>
            </div>

            <div class="alert-item priority-warning">
                <div>
                    <div class="alert-title"><ion-icon name="timer" style="color:orange;"></ion-icon> Door Left Ajar</div>
                    <div class="alert-meta">Location: Room 05A | Duration: > 30 mins</div>
                </div>
                <button class="resolve-btn">Dismiss</button>
            </div>

        </div>

    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { auth } from "../js/firebase-init.js";

  requireAuthAndRole("warden");

  const nameEl = document.getElementById('roleName');
  onAuthStateChanged(auth, (user) => {
    if (!nameEl) return;
    nameEl.textContent = user ? (user.displayName || 'Warden') : 'Warden';
  });
</script>

</body>
</html>
