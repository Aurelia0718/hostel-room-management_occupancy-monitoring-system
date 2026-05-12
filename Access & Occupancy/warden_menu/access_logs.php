<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Access Logs - Warden View</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/warden_dashboard.css">
</head>
<body>

<?php include __DIR__ . '/../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Access Logs - <span id="roleName">Warden</span></h1>
    </header>

    <div class="container">
        <div class="card full-width">
            <h3>Digital Access Records</h3>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding:10px; text-align:left;">Timestamp</th>
                        <th style="padding:10px; text-align:left;">User ID / RFID</th>
                        <th style="padding:10px; text-align:left;">Status</th>
                    </tr>
                </thead>
                <tbody id="accessLogsBody">
                    <tr><td colspan="4" style="padding:10px;">Loading logs...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { ref, onValue, query, limitToLast } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("warden");

  const nameEl = document.getElementById('roleName');
  onAuthStateChanged(auth, (user) => {
    if (!nameEl) return;
    nameEl.textContent = user ? (user.displayName || 'Warden') : 'Warden';
  });

  const logsBody = document.getElementById('accessLogsBody');

  // Fetch last 50 logs of ALL events (same as Admin)
  const logsRef = query(ref(db, "access_logs"), limitToLast(50));

  onValue(logsRef, (snapshot) => {
      logsBody.innerHTML = '';
      if (!snapshot.exists()) {
          logsBody.innerHTML = '<tr><td colspan="4" style="padding:10px;">No access logs found.</td></tr>';
          return;
      }

      const logs = [];
      snapshot.forEach(child => {
          logs.push(child.val());
      });
      
      // Sort desc
      logs.reverse();

      let html = '';
      let displayedCount = 0;
      
      logs.forEach(log => {
          // Strict Role Filtering for Warden: Only security issues
          if (log.status !== "Intrusion detected" && log.status !== "Wrong card" && log.status !== "unauthorized") {
              return; // Skip non-security logs
          }
          
          displayedCount++;

          let color = "black";
          if (log.status === "Access Granted") color = "green";
          else if (log.status === "Wrong card") color = "orange";
          else if (log.status === "Intrusion detected" || log.status === "unauthorized") color = "red";
          
          html += `
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding:10px;">${log.timestamp ? new Date(log.timestamp).toLocaleString() : "-"}</td>
                <td style="padding:10px;">${log.uid || "-"}</td>
                <td style="padding:10px; color:${color}; font-weight:bold;">
                    ${log.status || "-"}
                </td>
            </tr>
          `;
      });
      
      if (displayedCount === 0) {
          logsBody.innerHTML = '<tr><td colspan="3" style="padding:10px;">No security alerts found.</td></tr>';
      } else {
          logsBody.innerHTML = html;
      }
  }, (error) => {
      console.error(error);
      logsBody.innerHTML = '<tr><td colspan="4" style="padding:10px; color:red;">Error loading logs: ' + error.message + '</td></tr>';
  });
</script>

</body>
</html>
