<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Visitor Management - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/warden_dashboard.css">
</head>
<body>

<?php include __DIR__ . '/../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Visitor Management - <span id="roleName">Warden</span>
        </h1>
    </header>

    <div class="container">
        
        <div class="card">
            <h3>Register New Visitor</h3>
            <form class="visitor-form" onsubmit="window.saveVisitor(event)">
                <input type="text" id="vName" placeholder="Visitor Name" required>
                <input type="text" id="vContact" placeholder="Phone Number" required>
                <input type="text" id="vHost" placeholder="Visiting Student Name" required>
                <!-- <input type="text" id="vRoom" placeholder="Room Number" required> -->
                <select id="vPurpose">
                    <option value="Social">Purpose: Social</option>
                    <option value="Family">Purpose: Family</option>
                    <option value="Delivery">Purpose: Delivery</option>
                    <!-- <option value="Official">Purpose: Official</option> -->
                </select>
                <button type="submit">Log Visitor Entry</button>
            </form>
        </div>

        <div class="card">
            <h3>Active Visitors</h3>
            <ul id="activeVisitorList" style="list-style: none; padding: 0;">

            </ul>
        </div>

        <div class="card full-width">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3>Recent Visitor History</h3>
                <button onclick="window.clearVisitors()" style="background:#6c757d; color:white; border:none; padding:5px 10px; border-radius:4px; cursor:pointer;">Clear History</button>
            </div>
             <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding:8px; text-align:left;">Name</th>
                        <th style="padding:8px; text-align:left;">Visiting</th>
                        <th style="padding:8px; text-align:left;">In</th>
                        <th style="padding:8px; text-align:left;">Out</th>
                    </tr>
                </thead>
                <tbody id="visitorHistoryBody">

                </tbody>
            </table>
        </div>

    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { ref, push, onValue, update, remove, query, orderByChild, equalTo, get } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("warden");

  const nameEl = document.getElementById('roleName');
  onAuthStateChanged(auth, (user) => {
    if (!nameEl) return;
    nameEl.textContent = user ? (user.displayName || 'Warden') : 'Warden';
  });

  const activeList = document.getElementById('activeVisitorList');
  const historyBody = document.getElementById('visitorHistoryBody');

  function escapeHTML(value) {
      return String(value ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
  }

  onValue(ref(db, "visitors"), (snapshot) => {
      if (!activeList || !historyBody) return;

      if (!snapshot.exists()) {
          activeList.innerHTML = '<li style="padding:10px;">No active visitors.</li>';
          historyBody.innerHTML = '<tr><td colspan="4" style="padding:10px;">No history.</td></tr>';
          return;
      }

      const visitors = [];
      snapshot.forEach(c => visitors.push({ key: c.key, ...c.val() }));

      visitors.sort((a, b) => {
          const tA = new Date(a.entryTime).getTime() || 0;
          const tB = new Date(b.entryTime).getTime() || 0;
          return tB - tA;
      });

      let activeHTML = '';
      let historyHTML = '';
      let activeCount = 0;
      let historyCount = 0;

      visitors.forEach(v => {
          const status = (v.status || 'In').trim();
          const isOut = status === 'Out';

          let timeLabel = 'Unknown Time';
          try {
              const d = new Date(v.entryTime);
              if (!isNaN(d.getTime())) timeLabel = d.toLocaleTimeString();
          } catch (e) {}

          let exitLabel = 'Active';
          if (isOut && v.exitTime) {
              try {
                  const d = new Date(v.exitTime);
                  if (!isNaN(d.getTime())) exitLabel = d.toLocaleTimeString();
              } catch (e) {
                  exitLabel = 'Unknown Exit';
              }
          }

          const name = escapeHTML(v.name || 'Unknown');
          const host = escapeHTML(v.hostName || '?');
          const room = escapeHTML(v.room || '?');
          const purpose = escapeHTML(v.purpose || 'Visit');
          const key = String(v.key || '');

          if (!isOut) {
              activeCount++;
              activeHTML += `
                <li style="padding: 10px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong>${name}</strong> <span style="font-size:0.9em; margin-left:5px;">(Visiting ${host}, Room ${room})</span>
                        <div style="font-size: 0.8rem; color: #666;">In: ${timeLabel} - ${purpose}</div>
                    </div>
                    <button onclick="window.logOutVisitor('${key}')" style="background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer;">Log Out</button>
                </li>
              `;
          } else {
              historyCount++;
              historyHTML += `
                <tr>
                    <td style="padding:8px;">${name}</td>
                    <td style="padding:8px;">${host} (${room})</td>
                    <td style="padding:8px;">${timeLabel}</td>
                    <td style="padding:8px;">${exitLabel}</td>
                </tr>
              `;
          }
      });

      activeList.innerHTML = activeCount > 0 ? activeHTML : '<li style="padding:10px;">No active visitors.</li>';
      historyBody.innerHTML = historyCount > 0 ? historyHTML : '<tr><td colspan="4" style="padding:10px;">No visitor history.</td></tr>';
  }, (error) => {
      console.error(error);
      if (activeList) activeList.innerHTML = `<li style="color:red; padding:10px;">Error loading visitors: ${error.message}</li>`;
      window.systemAlert("Error loading visitors: " + error.message, "Database Error");
  });

  window.saveVisitor = async function(e) {
      e.preventDefault();
      const btn = e.target.querySelector('button');
      btn.disabled = true;
      btn.textContent = "Verifying Host...";

      const hostName = document.getElementById('vHost').value.trim();
      const visitorName = document.getElementById('vName').value.trim();

      try {
          const studentsRef = ref(db, 'students');
          const q = query(studentsRef, orderByChild('name'), equalTo(hostName));
          const snapshot = await get(q);

          if (!snapshot.exists()) {
              await window.systemAlert(`Error: Host student "${hostName}" not found in the system. Please verify the name.`, "Verification Failed");
              btn.textContent = "Log Visitor Entry";
              btn.disabled = false;
              return;
          }

          let roomNumber = "N/A";
          snapshot.forEach(child => {
              const s = child.val();
              if (s.room) roomNumber = s.room;
              if (s.block && s.room) roomNumber = `${s.block}-${s.room}`;
          });

          await push(ref(db, "visitors"), {
              name: visitorName,
              contact: document.getElementById('vContact').value,
              hostName: hostName,
              room: roomNumber,
              purpose: document.getElementById('vPurpose').value,
              entryTime: new Date().toISOString(),
              status: 'In'
          });

          e.target.reset();
          await window.systemAlert("Visitor Verified and Logged Successfully!", "Success");
      } catch (err) {
          console.error(err);
          await window.systemAlert("Error: " + err.message, "System Error");
      } finally {
          btn.disabled = false;
          btn.textContent = "Log Visitor Entry";
      }
  };

  window.logOutVisitor = async function(key) {
      if (!await window.systemConfirm("Are you sure you want to log out this visitor?", "Log Out Visitor")) return;
      await update(ref(db, `visitors/${key}`), {
          status: 'Out',
          exitTime: new Date().toISOString()
      });
  };

  window.clearVisitors = async function() {
      if (!await window.systemConfirm("WARNING: This will delete ALL visitor history. This action cannot be undone. Continue?", "Clear Visitor History", "Clear History", "Cancel", true)) return;
      await remove(ref(db, "visitors"));
  };
</script>

</body>
</html>