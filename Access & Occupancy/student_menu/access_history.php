<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Access History - Ho Ho Hostel</title>
  <!-- Corrected paths for CSS -->
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/student_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Access History - <span id="studentName">Student</span>
        </h1>
    </header>

    <div class="container">
        <div class="card full-width">
            <h3>Recent Access Logs</h3>
            <table class="access-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Event</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="accessHistoryBody">
                    <!-- Placeholder data, replaced by JS if DB connected -->
                    <tr><td colspan="5" style="padding:15px; text-align:center;">Loading history...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { get, ref, onValue, query, orderByChild } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { auth, db } from "../js/firebase-init.js";

  // Check auth
  requireAuthAndRole("student");

  // Update name in header
  const nameEl = document.getElementById('studentName');
  const tbody = document.getElementById('accessHistoryBody');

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
             const myRfid = userData.rfid;
             const myRoom = userData.assignedRoom;

             // Fetch access logs
             onValue(ref(db, 'access_logs'), (snapshot) => {
                 tbody.innerHTML = '';
                 if (snapshot.exists()) {
                     const logs = [];
                     snapshot.forEach(child => {
                         const log = child.val();
                         // Show if they used their RFID, OR if someone accessed their specific room
                         if (log.rfid === myRfid || log.uid === myRfid || log.room === myRoom) {
                             logs.push(log);
                         }
                     });

                     if (logs.length === 0) {
                         tbody.innerHTML = '<tr><td colspan="5" style="padding:15px; text-align:center;">No access history found.</td></tr>';
                         return;
                     }

                     // Sort newest first
                     logs.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

                     logs.slice(0, 50).forEach(log => {
                         const d = new Date(log.timestamp);
                         const dateStr = d.toLocaleDateString();
                         const timeStr = d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
                         
                         const tr = document.createElement('tr');
                         
                         let color = "black";
                         if (log.status === "Access Granted") color = "green";
                         else if (log.status === "Wrong card") color = "orange";
                         else if (log.status === "Intrusion detected") color = "red";
                         
                         const displayStatus = log.status || (log.granted ? 'Access Granted' : 'Denied');

                         tr.innerHTML = `
                             <td>${dateStr}</td>
                             <td>${timeStr}</td>
                             <td>${log.room || 'Unknown'}</td>
                             <td>${log.event || 'Access'}</td>
                             <td style="color:${color}; font-weight:bold;">${displayStatus}</td>
                         `;
                         tbody.appendChild(tr);
                     });
                 } else {
                     tbody.innerHTML = '<tr><td colspan="5" style="padding:15px; text-align:center;">No access history.</td></tr>';
                 }
             });
        }
    } catch (e) {
        console.error(e);
        tbody.innerHTML = '<tr><td colspan="5" style="padding:15px; text-align:center; color:red;">Failed to load history.</td></tr>';
    }
  });
</script>

</body>
</html>