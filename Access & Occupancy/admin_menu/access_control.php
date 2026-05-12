<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Global Access Control - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Access Control Rules - <span id="roleName">Admin</span>
        </h1>
    </header>

    <div class="container">
        
        <div class="card full-width">
            <h3>Global Policy Settings</h3>
            
            <div class="setting-row">
                <div>
                    <strong>Auto-Lock Main Gate</strong>
                    <div style="font-size: 0.9rem; color: #666;">Automatically lock main gate after 10PM</div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="slider"></span>
                </label>
            </div>

            <div class="setting-row">
                <div>
                    <strong>Guest Entry Allowed</strong>
                    <div style="font-size: 0.9rem; color: #666;">Allow students to generate guest passes</div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="slider"></span>
                </label>
            </div>

            <div class="setting-row">
                <div>
                    <strong>Biometric Requirement</strong>
                    <div style="font-size: 0.9rem; color: #666;">Require fingerprint for room access (2FA)</div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox">
                    <span class="slider"></span>
                </label>
            </div>

            <div class="setting-row">
                <div>
                    <strong>Curfew Enforcement</strong>
                    <div style="font-size: 0.9rem; color: #666;">Flag all entries after 11:00 PM</div>
                </div>
                <label class="toggle-switch">
                    <input type="checkbox" checked>
                    <span class="slider"></span>
                </label>
            </div>
        </div>

        <div class="card full-width">
            <h3>Role-Based Access Matrix</h3>
            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                <thead>
                    <tr style="background: #f1f1f1;">
                        <th style="padding: 10px;">Area</th>
                        <th style="padding: 10px;">Student</th>
                        <th style="padding: 10px;">Warden</th>
                        <th style="padding: 10px;">Admin</th>
                    </tr>
                </thead>
                <tbody style="text-align: center;">
                    <tr>
                        <td style="padding: 8px;">Main Gate</td>
                        <td style="color: green;">✔</td>
                        <td style="color: green;">✔</td>
                        <td style="color: green;">✔</td>
                    </tr>
                    <tr>
                        <td style="padding: 8px;">Server Room</td>
                        <td style="color: red;">✘</td>
                        <td style="color: red;">✘</td>
                        <td style="color: green;">✔</td>
                    </tr>
                    <tr>
                        <td style="padding: 8px;">Warden Office</td>
                        <td style="color: red;">✘</td>
                        <td style="color: green;">✔</td>
                        <td style="color: green;">✔</td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { auth } from "../js/firebase-init.js";

  requireAuthAndRole("admin");

  const nameEl = document.getElementById('roleName');
  onAuthStateChanged(auth, (user) => {
    if (!nameEl) return;
    nameEl.textContent = user ? (user.displayName || 'Admin') : 'Admin';
  });
</script>

</body>
</html>
