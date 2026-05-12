<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Emergency Controls - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/warden_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Emergency Controls - <span id="roleName">Warden</span>
        </h1>
    </header>

    <div class="container">
        
        <div class="card full-width">
            <div class="warning-text">
                <ion-icon name="warning"></ion-icon>
                WARNING: Actions performed here have immediate effect on the physical security of the hostel. Use with extreme caution.
            </div>

            <div class="emergency-grid">
                
                <button class="emergency-btn btn-lockdown" onclick="startEmergencyAction('LOCKDOWN')">
                    <ion-icon name="lock-closed" size="large"></ion-icon>
                    Initiate Lockdown
                    <span style="font-size: 0.8rem; text-transform: none; font-weight: normal; margin-top: 5px;">Secure all doors immediately</span>
                </button>

                <button class="emergency-btn btn-open-all" onclick="startEmergencyAction('EVACUATE')">
                    <ion-icon name="walk" size="large"></ion-icon>
                    Emergency Evacuation
                    <span style="font-size: 0.8rem; text-transform: none; font-weight: normal; margin-top: 5px;">Unlock ALL doors for exit</span>
                </button>

                <button class="emergency-btn btn-alarm" onclick="startEmergencyAction('ALARM')">
                    <ion-icon name="megaphone" size="large"></ion-icon>
                    Trigger Alarm
                    <span style="font-size: 0.8rem; text-transform: none; font-weight: normal; margin-top: 5px;">Sound sirens in all blocks</span>
                </button>

                 <button class="emergency-btn btn-reset" onclick="startEmergencyAction('RESET')">
                    <ion-icon name="refresh" size="large"></ion-icon>
                    System Reset
                    <span style="font-size: 0.8rem; text-transform: none; font-weight: normal; margin-top: 5px;">Clear alarm state and revert to normal</span>
                </button>

            </div>
        </div>

    </div>
</div>

    async function startEmergencyAction(action) {
        const confirmMsg = "CRITICAL WARNING: You are about to initiate " + action + ". Are you absolutely sure?";
        if (await window.systemConfirm(confirmMsg, "Emergency Action", "Proceed", "Cancel", true)) {
            // Second confirmation for safety
            if (await window.systemConfirm("Please confirm again to execute " + action + ".", "Final Confirmation", "Execute", "Cancel", true)) {
                await window.systemAlert(action + " Signal Sent to IoT Controller.", "Signal Sent");
                // Here we would interact with the backend API to trigger ESP32s
            }
        }
    }
</script>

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
