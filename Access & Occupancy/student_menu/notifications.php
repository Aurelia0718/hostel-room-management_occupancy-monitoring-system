<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Notifications - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/student_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Notifications - <span id="studentName">Student</span>
        </h1>
    </header>

    <div class="container" style="display: block; max-width: 900px; margin: 0 auto;">
        
        <div class="card full-width">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3>System Alerts & Messages</h3>
                <button class="mark-read-btn">Mark all as read</button>
            </div>
            
            <div class="notification-list" id="notificationList">
                 <div class="notification-item type-info">
                     <div class="notif-content">
                         <p>Loading notifications...</p>
                     </div>
                 </div>
            </div>
        </div>

    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { get, ref, onValue, query, orderByChild } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("student");

  const nameEl = document.getElementById('studentName');
  const notifList = document.getElementById('notificationList');

  // Simple relative time formatter
  function timeAgo(dateString) {
      if (!dateString) return 'Sometime';
      const date = new Date(dateString);
      const seconds = Math.floor((new Date() - date) / 1000);
      let interval = seconds / 31536000;
      if (interval > 1) return Math.floor(interval) + " years ago";
      interval = seconds / 2592000;
      if (interval > 1) return Math.floor(interval) + " months ago";
      interval = seconds / 86400;
      if (interval > 1) return Math.floor(interval) + " days ago";
      interval = seconds / 3600;
      if (interval > 1) return Math.floor(interval) + " hours ago";
      interval = seconds / 60;
      if (interval > 1) return Math.floor(interval) + " minutes ago";
      return Math.floor(seconds) + " seconds ago";
  }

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
             const myRoom = userData.assignedRoom;

             onValue(ref(db, 'alerts'), (snapshot) => {
                 notifList.innerHTML = '';
                 if (snapshot.exists()) {
                     const alerts = [];
                     snapshot.forEach(child => {
                         const alert = child.val();
                         // Show alerts for my room or general alerts
                         if (!alert.room || alert.room === myRoom) {
                             alerts.push(alert);
                         }
                     });

                     if (alerts.length === 0) {
                         notifList.innerHTML = `
                            <div class="notification-item type-info">
                                <div class="notif-content"><p>You have no new notifications.</p></div>
                            </div>`;
                         return;
                     }

                     // Sort newest first
                     alerts.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

                     alerts.forEach(alert => {
                         const typeClass = alert.type === 'Warning' ? 'type-warning' : (alert.type === 'Danger' || alert.type.includes('Unauthorized') ? 'type-danger' : 'type-info');
                         const iconMap = {
                             'type-warning': 'warning',
                             'type-danger': 'alert-circle',
                             'type-info': 'information-circle'
                         };
                         
                         const div = document.createElement('div');
                         div.className = `notification-item ${typeClass}`;
                         div.innerHTML = `
                            <div class="notif-icon"><ion-icon name="${iconMap[typeClass]}"></ion-icon></div>
                            <div class="notif-content">
                                <h4>${alert.type}</h4>
                                <p>${alert.message || `Alert regarding ${alert.room}`}</p>
                                <span class="notif-time">${timeAgo(alert.timestamp)}</span>
                            </div>
                         `;
                         notifList.appendChild(div);
                     });
                 } else {
                     notifList.innerHTML = `
                        <div class="notification-item type-info">
                            <div class="notif-content"><p>You have no new notifications.</p></div>
                        </div>`;
                 }
             });
        }
    } catch (e) {
        console.error(e);
        notifList.innerHTML = '<p style="color:red; padding:15px;">Failed to load notifications.</p>';
    }
  });
</script>

</body>
</html>
