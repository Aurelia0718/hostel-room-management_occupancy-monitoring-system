<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Room Access - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/student_dashboard.css">
</head>
<body>
<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Room Access - <span id="studentName">Student</span>
        </h1>
    </header>

    <div class="container">
        <!-- Current Status -->
        <div class="card">
            <h3 id="doorTitle">Current Door Status</h3>
            <p style="font-size: 1.1rem; margin-top: 15px;" id="doorStatusDisplay">
                <span class="status-indicator status-locked" id="doorIndicator"></span> 
                <strong id="doorStateText">Checking...</strong>
            </p>
            <p><small id="doorLastSecured">Connecting to lock...</small></p>
        </div>

        <!-- Digital Key -->
        <div class="card" style="text-align: center;">
            <h3>Digital Key</h3>
            <p>Tap to unlock your room door remotely.</p>
            <button class="access-control-btn" id="unlockBtn" disabled style="opacity: 0.5;">
                <ion-icon name="key-outline"></ion-icon>
                <span id="unlockBtnText">Initializing...</span>
            </button>
            <p><small>Requires Bluetooth/WiFi proximity</small></p>
        </div>
        
        <!-- Quick Actions / Keys -->
        <div class="card">
            <h3>My Access Cards</h3>
            <ul style="list-style: none; padding: 0;" id="manageKeysList">
                <li style="padding: 10px 0; color: grey;">Loading assigned cards...</li>
            </ul>
        </div>

        <!-- Recent Activity Summary -->
        <div class="card">
            <h3>Recent Activity</h3>
            <ul style="padding-left: 20px;" id="recentActivityList">
                <li style="color: grey;">Loading activity...</li>
            </ul>
            <div style="margin-top: 15px;">
                <a href="access_history.php" style="color: #1a2e5c; text-decoration: none; font-weight: bold;">View Full History &rarr;</a>
            </div>
        </div>
    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { get, ref, onValue, set } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("student");

  const nameEl = document.getElementById('studentName');
  const doorTitle = document.getElementById('doorTitle');
  const doorStatusDisplay = document.getElementById('doorStatusDisplay');
  const doorIndicator = document.getElementById('doorIndicator');
  const doorStateText = document.getElementById('doorStateText');
  const doorLastSecured = document.getElementById('doorLastSecured');
  const unlockBtn = document.getElementById('unlockBtn');
  const unlockBtnText = document.getElementById('unlockBtnText');

  let myRoomId = null;
  let myRfid = null;
  let isUnlocking = false;

  const manageKeysList = document.getElementById('manageKeysList');
  const recentActivityList = document.getElementById('recentActivityList');

  onAuthStateChanged(auth, async (user) => {
    if (!nameEl) return;
    if (!user) {
      window.location.href = '../login.php';
      return;
    }
    nameEl.textContent = user.displayName || user.email || 'Student';

    try {
        const userSnap = await get(ref(db, `users/${user.uid}`));
        if (userSnap.exists()) {
             const userData = userSnap.val();
             myRoomId = userData.assignedRoom;

             myRfid = userData.rfid;

             if (myRoomId) {
                 doorTitle.textContent = `Room ${myRoomId} Door Status`;
                 unlockBtn.disabled = false;
                 unlockBtn.style.opacity = '1';
                 unlockBtnText.textContent = 'Unlock Door';

                 // Render Access Cards
                 if (myRfid) {
                     manageKeysList.innerHTML = `
                         <li style="padding: 10px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between;">
                             <span>Primary RFID Card (${myRfid})</span>
                             <span style="color: green; font-weight: bold;">Active</span>
                         </li>
                         <li style="padding: 10px 0; display: flex; justify-content: space-between;">
                             <span>Room ${myRoomId} Digital Key</span>
                             <span style="color: green; font-weight: bold;">Active</span>
                         </li>
                     `;
                 } else {
                     manageKeysList.innerHTML = `
                         <li style="padding: 10px 0; display: flex; justify-content: space-between;">
                             <span style="color: #dc3545;">No physical RFID card requested yet.</span>
                         </li>
                     `;
                 }

                 // Connect to Access logs locally
                 onValue(ref(db, 'access_logs'), (snapshot) => {
                     recentActivityList.innerHTML = '';
                     if (snapshot.exists()) {
                         const logs = [];
                         snapshot.forEach(child => {
                             const log = child.val();
                             if (log.rfid === myRfid || log.uid === myRfid || log.room === myRoomId) {
                                 logs.push(log);
                             }
                         });

                         if (logs.length === 0) {
                             recentActivityList.innerHTML = '<li style="color: grey;">No recent scans.</li>';
                         } else {
                             logs.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));
                             logs.slice(0, 3).forEach(log => {
                                 const d = new Date(log.timestamp);
                                 const isGranted = log.status === 'Access Granted' || log.granted === true;
                                 const color = isGranted ? 'green' : 'red';
                                 
                                 const li = document.createElement('li');
                                 li.innerHTML = `<strong>Room ${log.room || myRoomId} (${log.event || 'Entry'})</strong> - <span style="color:${color}">${log.status}</span> <br><small>${d.toLocaleString()}</small>`;
                                 recentActivityList.appendChild(li);
                             });
                         }
                     } else {
                         recentActivityList.innerHTML = '<li style="color: grey;">No recent scans.</li>';
                     }
                 });

                 // Listen to Door Status Node in Firebase
                 const doorRef = ref(db, `door_status/${myRoomId}`);
                 onValue(doorRef, (snapshot) => {
                     const status = snapshot.exists() ? snapshot.val().state : 'locked';
                     const lastUpdate = snapshot.exists() ? snapshot.val().lastUpdate : Date.now();

                     if (status === 'unlocked') {
                         doorIndicator.className = 'status-indicator status-granted'; // Green
                         doorStateText.textContent = 'Unlocked';
                         // Disable button while unlocked
                         unlockBtn.disabled = true;
                         unlockBtn.style.opacity = '0.5';
                         unlockBtnText.textContent = 'Door is Open...';
                     } else {
                         doorIndicator.className = 'status-indicator status-locked'; // Red
                         doorStateText.textContent = 'Locked';
                         // Enable button if locked and not currently triggering an unlock action
                         if (!isUnlocking) {
                             unlockBtn.disabled = false;
                             unlockBtn.style.opacity = '1';
                             unlockBtnText.textContent = 'Unlock Door';
                         }
                     }

                     const d = new Date(lastUpdate);
                     doorLastSecured.textContent = `Last update: ${d.toLocaleTimeString()}`;
                 });

                 // Setup Unlock Button
                 unlockBtn.onclick = async () => {
                     if (isUnlocking) return;
                     isUnlocking = true;
                     unlockBtn.disabled = true;
                     unlockBtn.style.opacity = '0.5';
                     unlockBtnText.textContent = 'Sending Signal...';
                     
                     try {
                         // 1. Set door to unlocked
                         await set(doorRef, {
                             state: 'unlocked',
                             lastUpdate: Date.now(),
                             triggeredBy: userData.fullname
                         });

                         // 2. Simulate hardware auto-locking after 5 seconds
                         setTimeout(async () => {
                             await set(doorRef, {
                                 state: 'locked',
                                 lastUpdate: Date.now(),
                                 triggeredBy: 'Auto-Relock'
                             });
                             isUnlocking = false;
                         }, 5000);
                     } catch (err) {
                         console.error("Unlock failed", err);
                         alert("Lost connection to door lock.");
                         isUnlocking = false;
                     }
                 };

             } else {
                 doorTitle.textContent = "No Room Assigned";
                 doorStateText.textContent = "N/A";
                 doorLastSecured.textContent = "You don't have a room yet.";
                 unlockBtnText.textContent = "Digital Key Unavailable";
                 manageKeysList.innerHTML = '<li style="color: grey;">N/A</li>';
                 recentActivityList.innerHTML = '<li style="color: grey;">N/A</li>';
             }
        }
    } catch (e) {
        console.error("Door status error", e);
        doorStateText.textContent = "Error loading status.";
    }
  });
</script>

</body>
</html>
