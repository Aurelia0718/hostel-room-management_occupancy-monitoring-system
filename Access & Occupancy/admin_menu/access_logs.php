<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Access Logs - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

<?php include __DIR__ . '/../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Access Logs</h1>
        
    </header>

    <div class="container">
        <div class="card full-width">
            <h3>Digital Access Records </h3>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding:10px; text-align:left;">Timestamp</th>
                        <th style="padding:10px; text-align:left;">RFID UID</th>
                        <th style="padding:10px; text-align:left;">Student Name</th>
                        <th style="padding:10px; text-align:left;">Room</th>
                        <th style="padding:10px; text-align:left;">Status</th>
                    </tr>
                </thead>
                <tbody id="accessLogsBody">
                    <tr><td colspan="5" style="padding:10px;">Loading logs...</td></tr>
                </tbody>
            </table>
            <div style="margin-top: 10px;">
            <!-- <button onclick="refreshLogs()" style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">Refresh Logs</button> -->
            <button onclick="exportLogs()" style="padding: 8px 16px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Export CSV</button>
        </div>
        </div>
    </div>
</div>

<script type="module">
  import { ref, onValue, query, limitToLast, get } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { db } from "../js/firebase-init.js";

  requireAuthAndRole("admin");

  const logsBody = document.getElementById('accessLogsBody');
  let allLogs = [];

  // Fetch last 100 logs
  const logsRef = query(ref(db, "access_logs"), limitToLast(100));

  // Function to format timestamp
  function formatTimestamp(timestamp) {
    if (!timestamp) return "-";
    try {
      // Handle different timestamp formats
      if (typeof timestamp === 'string') {
        return new Date(timestamp).toLocaleString();
      } else if (typeof timestamp === 'number') {
        return new Date(timestamp).toLocaleString();
      }
      return timestamp;
    } catch (e) {
      return timestamp;
    }
  }

  // Function to get status class
  function getStatusClass(status) {
    if (!status) return "status-error";
    const statusLower = status.toLowerCase();
    if (statusLower.includes("granted")) return "status-granted";
    if (statusLower.includes("revoked")) return "status-revoked";
    if (statusLower.includes("denied") || statusLower.includes("wrong")) return "status-denied";
    if (statusLower.includes("intrusion")) return "status-intrusion";
    return "status-error";
  }

  // Listen for real-time updates
  onValue(logsRef, (snapshot) => {
      console.log("Logs snapshot received:", snapshot.exists());
      logsBody.innerHTML = '';
      
      if (!snapshot.exists()) {
          logsBody.innerHTML = '<tr><td colspan="5" style="padding:10px; text-align:center;">No access logs found.</td></tr>';
          return;
      }

      const logs = [];
      snapshot.forEach(child => {
          const logData = child.val();
          logData.key = child.key;
          logs.push(logData);
      });
      
      // Sort by timestamp descending
      logs.sort((a, b) => {
          const timeA = a.timestamp || a.key || 0;
          const timeB = b.timestamp || b.key || 0;
          return (timeB > timeA) ? 1 : -1;
      });

      allLogs = logs;

      let html = '';
      logs.forEach(log => {
          const statusClass = getStatusClass(log.status);
          
          html += `
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding:10px;">${formatTimestamp(log.timestamp) || log.key || "-"}</td>
                <td style="padding:10px; font-family: monospace;">${log.uid || "-"}</td>
                <td style="padding:10px;">${log.student_name || "-"}</td>
                <td style="padding:10px;">${log.room || "-"}</td>
                <td style="padding:10px;" class="${statusClass}">
                    ${log.status || "Unknown"}
                </td>
            </tr>
          `;
      });
      
      logsBody.innerHTML = html;
      
  }, (error) => {
      console.error("Firebase error:", error);
      logsBody.innerHTML = `<tr><td colspan="5" style="padding:10px; color:red; text-align:center;">
          Error loading logs: ${error.message}<br>
          <small>Check console for details</small>
      </td></tr>`;
  });

  // Manual refresh function
  window.refreshLogs = async () => {
      try {
          const snapshot = await get(logsRef);
          console.log("Manual refresh - logs exist:", snapshot.exists());
          if (snapshot.exists()) {
              console.log("Number of logs:", snapshot.size);
          }
      } catch (error) {
          console.error("Refresh error:", error);
      }
  };

  // Export to CSV
  window.exportLogs = () => {
      if (allLogs.length === 0) {
          alert("No logs to export");
          return;
      }
      
      let csv = "Timestamp,RFID UID,Student Name,Room,Status\n";
      allLogs.forEach(log => {
          csv += `"${formatTimestamp(log.timestamp)}","${log.uid || ''}","${log.student_name || ''}","${log.room || ''}","${log.status || ''}"\n`;
      });
      
      const blob = new Blob([csv], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `access_logs_${new Date().toISOString().split('T')[0]}.csv`;
      a.click();
  };

  // Debug: Check if we can access the database at all
  setTimeout(() => {
      console.log("Testing database connection...");
      const testRef = ref(db, "access_logs");
      get(testRef).then(snapshot => {
          console.log("Test connection successful, logs exist:", snapshot.exists());
          if (snapshot.exists()) {
              console.log("Log count:", snapshot.size);
          }
      }).catch(err => {
          console.error("Test connection failed:", err);
      });
  }, 2000);
</script>

</body>
</html>