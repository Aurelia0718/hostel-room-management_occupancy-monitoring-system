<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Warden Dashboard - Ho Ho Hostel</title>
  <link rel="stylesheet" href="css/sidebar.css">
  <link rel="stylesheet" href="css/warden_dashboard.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Security Monitoring - Ho Ho Hostel</h1>
    </header>

    <div class="container">
        
        <!-- Live Alerts -->
        <!-- <div class="card">
            <h3>Live Alerts</h3>
            <ul id="liveAlerts" class="alert-list">
                <li style="color: grey; font-style: italic;">Connecting to security feed...</li>
            </ul>
        </div> -->

        <!-- Access Logs -->
        <div class="card">
            <h3>Recent Access Attempts</h3>
            <ul id="accessLogs" class="access-list">
                <li style="color: grey; font-style: italic;">Loading logs...</li>
            </ul>
        </div>

        <!-- Occupancy -->
        <div class="card">
            <h3>Occupancy Overview</h3>
            <div id="occupancyStats" class="occupancy-list">
                <p>Loading stats...</p>
            </div>
        </div>

        <!-- Visitor Log (Placeholder/Local Link) -->
        <div class="card">
            <h3>Visitor Log</h3>
            <div id="visitorEntries">
                <p><i>Visitor system online...</i></p>
            </div>
            <a href="warden_menu/visitor_management.php" class="button-link" style="display: inline-block; padding: 10px 15px; background: #1a2e5c; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px;">Manage Visitors</a>
        </div>

       <!--  <div class="card">
            <h3>Emergency Controls</h3>
            <button onclick="window.systemAlert('Alarm Triggered! (Simulated)', 'Emergency Test')" style="background: #dc3545; color: white; border: none; padding: 10px; border-radius: 4px; cursor: pointer;">Trigger Alarm</button> 
            <button onclick="window.systemAlert('Override Activated! (Simulated)', 'Emergency Test')" style="background: #ffc107; color: #333; border: none; padding: 10px; border-radius: 4px; cursor: pointer;">Emergency Override</button>
        </div> -->
    </div>
</div>

<script type="module">
  import { requireAuthAndRole } from "./js/auth-guard.js";
  import { ref, onValue } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { db } from "./js/firebase-init.js";

  requireAuthAndRole("warden");

  // 1. Live Alerts
  onValue(ref(db, "alerts"), (snapshot) => {
      const list = document.getElementById("liveAlerts");
      list.innerHTML = "";
      
      if (!snapshot.exists()) {
          list.innerHTML = '<li style="color: grey;">No active alerts.</li>';
          return;
      }

      const alerts = [];
      snapshot.forEach(child => alerts.push(child.val()));
      
      // Sort desc by timestamp
      alerts.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

      alerts.slice(0, 5).forEach(alert => {
          const li = document.createElement("li");
          li.className = "alert-item";
          li.innerHTML = `⚠️ ${alert.type} - Room ${alert.room} <br><span style="font-weight: normal; color: #666; font-size: 0.8rem;">${new Date(alert.timestamp).toLocaleTimeString()}</span>`;
          list.appendChild(li);
      });
  });

  // 2. Access Logs (RFID Scans)
  onValue(ref(db, "access_logs"), (snapshot) => {
      const list = document.getElementById("accessLogs");
      list.innerHTML = "";

      if (!snapshot.exists()) {
          list.innerHTML = '<li style="color: grey;">No recent scans.</li>';
          return;
      }

      const logs = [];
      snapshot.forEach(child => logs.push(child.val()));
      logs.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

      logs.slice(0, 5).forEach(log => {
          const li = document.createElement("li");
          li.className = "access-item";
          
          let statusColor = "black";
          if (log.status === "Access Granted") statusColor = "green";
          else if (log.status === "Wrong card") statusColor = "orange";
          else if (log.status === "Intrusion detected" || log.status === "unauthorized") statusColor = "red";
          
          li.innerHTML = `
            <span style="color: ${statusColor}; font-weight: bold;">${(log.status || 'Unknown').toUpperCase()}</span>: Room ${log.room || '?'}
            <div style="font-size: 0.8rem; color: #888;">Tag: ${log.uid || log.rfid || '?'} • ${new Date(log.timestamp).toLocaleTimeString()}</div>
          `;
          list.appendChild(li);
      });
  });

  // 3. Occupancy Overview
  onValue(ref(db, "blocks"), (snapshot) => {
      const div = document.getElementById("occupancyStats");
      div.innerHTML = "";

      if(!snapshot.exists()) return;

      let totalCapacity = 0;
      let totalOccupants = 0;
      const blockStats = {};

      Object.entries(snapshot.val()).forEach(([blockKey, block]) => {
          let bCap = 0;
          let bOcc = 0;
          if(block.rooms) {
              Object.values(block.rooms).forEach(room => {
                  bCap += room.capacity;
                  bOcc += room.currentOccupants;
              });
          }
          blockStats[blockKey] = { cap: bCap, occ: bOcc };
          totalCapacity += bCap;
          totalOccupants += bOcc;
      });

      // Total
      div.innerHTML += `
        <div class="occupancy-stat">
            <strong>Total Occupancy</strong>
            <span>${totalOccupants} / ${totalCapacity}</span>
        </div>
      `;

      // Per Block
      Object.entries(blockStats).forEach(([key, stats]) => {
          const pct = stats.cap > 0 ? Math.round((stats.occ / stats.cap) * 100) : 0;
          div.innerHTML += `
            <div class="occupancy-stat">
                <span>Block ${key}</span>
                <span>${stats.occ}/${stats.cap} (${pct}%)</span>
            </div>
          `;
      });
  });

</script>

</body>
</html>