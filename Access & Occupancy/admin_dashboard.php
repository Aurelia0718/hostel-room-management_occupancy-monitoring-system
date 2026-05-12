<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - Ho Ho Hostel</title>
  <link rel="stylesheet" href="css/sidebar.css">
  <link rel="stylesheet" href="css/admin_dashboard.css">
  <style>
      .dashboard-stat { font-size: 2.5rem; font-weight: bold; color: #1a2e5c; margin: 10px 0; }
      .stat-label { font-size: 1rem; color: #666; }
      .alert-badge { background: #dc3545; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.8rem; margin-left: 5px; }
      .btn-simulate {
          margin-top: 10px;
          background: #e74c3c;
          color: white;
          border: none;
          padding: 8px 15px;
          border-radius: 4px;
          cursor: pointer;
      }
      .btn-simulate:hover { background: #c0392b; }
  </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Admin Dashboard - Ho Ho Hostel</h1>
    </header>

    <div class="container">
        <!-- Live Counters -->
        <div class="card">
            <h3>Total Students</h3>
            <div id="totalStudents" class="dashboard-stat">0</div>
            <div class="stat-label">Registered</div>
        </div>

        <div class="card">
            <h3>Room Status</h3>
            <div class="dashboard-stat"><span id="occupiedRooms">0</span> / <span id="totalRooms">0</span></div>
            <div class="stat-label">Rooms Occupied</div>
        </div>

        <div class="card">
            <h3>Total Access Today</h3>
            <div id="totalAccessToday" class="dashboard-stat" style="color: #28a745;">0</div>
            <div class="stat-label">Successful Entries</div>
        </div>

        <div class="card">
            <h3>Total Intrusions</h3>
            <div id="totalIntrusions" class="dashboard-stat" style="color: #dc3545;">0</div>
            <div class="stat-label">Security Breaches</div>
        </div>

        <!-- Management Links -->
        <div class="card">
            <h3>Manage Students</h3>
            <p>Add, edit or remove students.</p>
            <a href="admin_menu/student_management.php" style="display: inline-block; padding: 10px 15px; background: #1a2e5c; color: white; text-decoration: none; border-radius: 4px;">Student Records</a>
        </div>

       <!--  <div class="card">
            <h3>Simulation Tools</h3>
            <p>Test system responses.</p>
            <button class="btn-simulate" onclick="simulateRFID()">Simulate Unauthorized RFID</button>
            <div id="simStatus" style="font-size: 0.8rem; margin-top: 5px; color: green; display: none;">Scan Sent!</div>
        </div> -->

        <div class="card full-width">
            <h3>Recent Payments</h3>
            <ul id="paymentList" style="list-style: none; padding: 0;">
                <li style="color: grey; font-style: italic;">Loading payments...</li>
            </ul>
        </div>

        <!-- Recent Alerts List -->
        <!-- <div class="card full-width">
            <h3>Recent Alerts</h3>
            <ul id="alertsList" style="list-style: none; padding: 0;">
                <li style="color: grey; font-style: italic;">Monitoring system...</li>
            </ul>
        </div> -->
    </div>
</div>

<script type="module">
  import { requireAuthAndRole } from "./js/auth-guard.js";
  import { ref, onValue, push } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js"; // Mistake in import path in prompt? User said dashboard-logic. Let's use direct imports.
  // Wait, standard SDK path.
</script>

<script type="module">
    import { ref, onValue, push } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
    import { db } from "./js/firebase-init.js";
    import { requireAuthAndRole } from "./js/auth-guard.js";

    requireAuthAndRole("admin");

    // 1. Total Students
    onValue(ref(db, "students"), (snapshot) => {
        const count = snapshot.exists() ? Object.keys(snapshot.val()).length : 0;
        document.getElementById("totalStudents").innerText = count;
    });

    // 2. Rooms (Total & Occupied)
    onValue(ref(db, "blocks"), (snapshot) => {
        let total = 0;
        let occupied = 0;

        if (snapshot.exists()) {
            Object.values(snapshot.val()).forEach(block => {
                if(block.rooms) {
                    Object.values(block.rooms).forEach(room => {
                        total++;
                        if (room.status === 'occupied') occupied++;
                    });
                }
            });
        }
        document.getElementById("totalRooms").innerText = total;
        document.getElementById("occupiedRooms").innerText = occupied;
    });

    // 3. Intrusions & Access Today Logic
    const logsRef = ref(db, "access_logs");
    onValue(logsRef, (snapshot) => {
        let intrusionsCount = 0;
        let accessTodayCount = 0;
        
        const todayStr = new Date().toDateString();

        if (snapshot.exists()) {
            Object.values(snapshot.val()).forEach(log => {
                if (log.status === "Intrusion detected") {
                    intrusionsCount++;
                }

                if (log.status === "Access Granted" || log.granted === true) {
                    const logDate = new Date(log.timestamp).toDateString();
                    if (logDate === todayStr) {
                        accessTodayCount++;
                    }
                }
            });
        }

        document.getElementById("totalIntrusions").innerText = intrusionsCount;
        document.getElementById("totalAccessToday").innerText = accessTodayCount;
    });

    // 4. Payments List
    onValue(ref(db, "payments"), (snapshot) => {
        const list = document.getElementById("paymentList");
        list.innerHTML = "";
        
        if (snapshot.exists()) {
            const payments = Object.values(snapshot.val());
            // Sort new to old
            payments.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));
            
            payments.slice(0, 5).forEach(p => {
                const li = document.createElement("li");
                li.style.padding = "8px 0";
                li.style.borderBottom = "1px solid #eee";
                li.style.display = "flex";
                li.style.justifyContent = "space-between";
                li.innerHTML = `
                    <span><strong>${p.studentId || 'Unknown'}</strong> - ${p.method}</span>
                    <span style="color: green; font-weight: bold;">MWK ${p.amount}</span>
                `;
                list.appendChild(li);
            });
        } else {
            list.innerHTML = '<li style="color: grey;">No payments recorded.</li>';
        }
    });

    // 4. RFID Simulation
    window.simulateRFID = function() {
        // Random Room Details
        const rooms = ["A01", "B03", "C12", "D05"];
        const randRoom = rooms[Math.floor(Math.random() * rooms.length)];
        const randTag = "TAG-" + Math.floor(1000 + Math.random() * 9000);

        const scanData = {
            uid: randTag, // Changed to uid to match snippets
            room: randRoom,
            status: "Intrusion detected", // Trigger Real-time Notification
            event: "Hardware Scan",
            timestamp: new Date().toISOString()
        };

        // Push to Scans
        push(ref(db, "access_logs"), scanData);

        // Create Alert
        push(ref(db, "alerts"), {
            type: "Unauthorized Access",
            room: randRoom,
            rfid: randTag,
            timestamp: scanData.timestamp
        });

        // UI Feedback
        const status = document.getElementById("simStatus");
        status.style.display = "block";
        setTimeout(() => status.style.display = "none", 2000);
    };
</script>

</body>
</html>