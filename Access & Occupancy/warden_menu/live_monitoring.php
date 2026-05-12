<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Live Monitoring - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/warden_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Live Monitoring - <span id="roleName">Warden</span>
        </h1>
    </header>

    <div class="container">
        <!-- CCTV Feeds -->
        <div class="card full-width">
            <h3>Camera Feeds</h3>
            <div class="cctv-grid">
                <div class="cctv-feed">
                    <span class="cctv-label">CAM 01 - Main Entrance</span>
                    <span class="rec-indicator">● REC</span>
                    <ion-icon name="videocam-off-outline" size="large"></ion-icon>
                    <span>(Signal Lost)</span>
                </div>
                <div class="cctv-feed" style="background: #333;">
                    <span class="cctv-label">CAM 02 - Corridor A</span>
                    <span class="rec-indicator">● REC</span>
                     <!-- Mock image placeholder -->
                    <div style="text-align:center">
                        <ion-icon name="walk-outline" size="large"></ion-icon>
                        <br>Motion Detected
                    </div>
                </div>
                <div class="cctv-feed" style="background: #222;">
                    <span class="cctv-label">CAM 03 - Common Room</span>
                    <span class="rec-indicator">● REC</span>
                    <div>No Activity</div>
                </div>
            </div>
        </div>

        <!-- Real-time Events -->
        <div class="card full-width">
            <h3>Real-time Access Stream</h3>
            <div class="live-event-log" id="eventLog">
                <div>[10:45:12] GATE_01: Valid Access - John Doe</div>
                <div>[10:45:05] DOOR_12B: Locked</div>
                <div>[10:44:50] DOOR_12B: Unlocked - Mobile Key</div>
                <div>[10:42:15] ALERT: Door 101 forced open!</div>
                <div>[10:40:00] SYSTEM: Sync completed</div>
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

  // Mock live updates
  const log = document.getElementById('eventLog');
  setInterval(() => {
    const time = new Date().toLocaleTimeString();
    const newLog = document.createElement('div');
    newLog.innerText = `[${time}] SYSTEM: Heartbeat check - OK`;
    log.insertBefore(newLog, log.firstChild);
  }, 10000);
</script>

</body>
</html>
