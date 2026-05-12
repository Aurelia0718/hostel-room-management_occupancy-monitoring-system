<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RFID Management - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

<?php include __DIR__ . '/../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>RFID Credential Management</h1>
    </header>

    <div class="container">
        <div class="card full-width">
            <h3>Student RFID Cards</h3>
            
            <div style="margin-bottom: 15px;">
                <input type="text" id="searchInput" placeholder="Search by name or ID..." style="padding: 8px; width: 300px;">
            </div>

            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa;">
                        <th style="padding:10px;">Student Name</th>
                        <th style="padding:10px;">Room</th>
                        <th style="padding:10px;">RFID Tag ID</th>
                        <th style="padding:10px;">Status</th>
                        <th style="padding:10px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="rfidTableBody">
                    <tr><td colspan="5">Loading students...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="rfidModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;">
    <div style="background:white; padding:20px; border-radius:8px; width:400px;">
        <h3>Update RFID Tag</h3>
        <p>Assigning new tag for: <strong id="modalStudentName"></strong></p>
        <input type="hidden" id="modalStudentKey">
        
        <label>New RFID UID:</label>
        <input type="text" id="newRfid" style="width:100%; padding:8px; margin: 10px 0;">
        
        <div style="display:flex; justify-content:end; gap:10px;">
             <button onclick="closeModal()">Cancel</button>
             <button onclick="saveRfid()" style="background:#28a745; color:white;">Assign</button>
        </div>
    </div>
</div>

<script type="module">
import { ref, onValue, update } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
import { requireAuthAndRole } from "../js/auth-guard.js";
import { db } from "../js/firebase-init.js";

requireAuthAndRole("admin");

const tableBody = document.getElementById('rfidTableBody');
const searchInput = document.getElementById('searchInput');

let allStudents = [];

// LOAD STUDENTS
import { get } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";

async function loadStudents() {
    tableBody.innerHTML = '<tr><td colspan="5">Loading...</td></tr>';

    const snapshot = await get(ref(db, "students"));

    if (!snapshot.exists()) {
        tableBody.innerHTML = '<tr><td colspan="5">No students found</td></tr>';
        return;
    }

    allStudents = [];
    snapshot.forEach(child => {
        allStudents.push({ key: child.key, ...child.val() });
    });

    renderTable(allStudents);
}

// call it
loadStudents();

// RENDER TABLE
function renderTable(students) {
    tableBody.innerHTML = '';

    students.forEach(s => {
        const rfid = s.rfid || '';
        const revoked_rfid = s.revoked_rfid || '';

        // fallback status
        const status = s.status || (rfid ? "active" : (revoked_rfid ? "revoked" : "none"));

        let statusHtml = '';
        let actionsHtml = '';

        if (status === "active" && rfid) {
            statusHtml = '<span class="rfid-active">Active</span>';
            actionsHtml = `
                <button class="action-btn btn-revoke" onclick="window.revokeRfid('${s.key}','${s.name}','${rfid}')">Revoke</button>
                <button class="action-btn btn-update" onclick="window.openRfidModal('${s.key}','${s.name}','${rfid}')">Change</button>
            `;
        } 
        else if (status === "revoked" && revoked_rfid) {
            statusHtml = '<span class="rfid-inactive">Revoked</span>';
            actionsHtml = `
                <button class="action-btn" style="background:#28a745;color:white;" onclick="window.restoreRfid('${s.key}','${s.name}','${revoked_rfid}')">Restore</button>
                <button class="action-btn btn-update" onclick="window.openRfidModal('${s.key}','${s.name}','')">New</button>
            `;
        } 
        else {
            statusHtml = '<span class="rfid-inactive">Not Assigned</span>';
            actionsHtml = `
                <button class="action-btn btn-update" onclick="window.openRfidModal('${s.key}','${s.name}','')">Assign</button>
            `;
        }

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>${s.name}<br><small>${s.id || ''}</small></td>
            <td>Block ${s.block || '-'}, Room ${s.room || '-'}</td>
            <td>${rfid || revoked_rfid || '---'}</td>
            <td>${statusHtml}</td>
            <td>${actionsHtml}</td>
        `;

        tableBody.appendChild(row);
    });
}


// EARCH
searchInput.addEventListener('input', (e) => {
    const term = e.target.value.toLowerCase();

    const filtered = allStudents.filter(s =>
        (s.name && s.name.toLowerCase().includes(term)) ||
        (s.id && s.id.toLowerCase().includes(term)) ||
        (s.rfid && s.rfid.toLowerCase().includes(term))
    );

    renderTable(filtered);
});


// MODAL
window.openRfidModal = (key, name, rfid) => {
    document.getElementById('modalStudentKey').value = key;
    document.getElementById('modalStudentName').textContent = name;
    document.getElementById('newRfid').value = rfid;
    document.getElementById('rfidModal').style.display = 'flex';
};

window.closeModal = () => {
    document.getElementById('rfidModal').style.display = 'none';
};


// ASSIGN
window.saveRfid = async () => {
    const key = document.getElementById('modalStudentKey').value;
    const rfid = document.getElementById('newRfid').value.trim();

    if (!rfid) return alert("Enter RFID");

    await update(ref(db, `students/${key}`), {
    rfid: rfid,
    revoked_rfid: null,
    status: "active"
});

alert("RFID assigned successfully!");
loadStudents(); // refresh table

    closeModal();
};


// REVOKE
window.revokeRfid = async (key, name, rfid) => {
    if (!confirm(`Revoke access for ${name}?`)) return;

    await update(ref(db, `students/${key}`), {
    rfid: null,
    revoked_rfid: rfid,
    status: "revoked"
});

alert("RFID access revoked!");
loadStudents();
};


// RESTORE
window.restoreRfid = async (key, name, rfid) => {
    if (!confirm(`Restore access for ${name}?`)) return;

    await update(ref(db, `students/${key}`), {
    rfid: rfid,
    revoked_rfid: null,
    status: "active"
});

alert("RFID access restored!");
loadStudents();
};

</script>

</body>
</html>