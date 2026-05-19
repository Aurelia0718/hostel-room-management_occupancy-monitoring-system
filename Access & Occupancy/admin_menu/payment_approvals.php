<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Approvals - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Payment Approvals</h1>
    </header>

    <div class="container" style="display: flex; justify-content: center;">
        
        <div class="card full-width" style="max-width: 1200px; width: 100%;">
            <h3>Pending & Recent Payments</h3>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; margin-top: 15px; white-space: nowrap;">
                    <thead>
                        <tr style="background: #f8f9fa; text-align: left;">
                            <th style="padding: 12px 15px;">Date & Ref</th>
                            <th style="padding: 12px 15px;">Student info</th>
                            <th style="padding: 12px 15px;">Amount (MWK)</th>
                            <th style="padding: 12px 15px;">Proof</th>
                            <th style="padding: 12px 15px;">Status</th>
                            <th style="padding: 12px 15px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="approvalsList">
                        <tr><td colspan="6" style="padding:15px; text-align:center;">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Proof Viewer Modal -->
<div id="proofModal" class="proof-modal-overlay">
    <div class="proof-modal-content">
        <h3 style="margin-top:0;">Payment Proof</h3>
        <p id="proofLoadingText">Loading image securely...</p>
        <img id="proofImage" src="" alt="Proof" style="display:none;">
        <button class="close-modal" onclick="closeProofModal()">Close</button>
    </div>
</div>

<script type="module">
    import { ref, onValue, update, get, remove } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
    import { requireAuthAndRole } from "../js/auth-guard.js";
    import { db } from "../js/firebase-init.js";

    requireAuthAndRole("admin");

    const approvalsBody = document.getElementById('approvalsList');
    window.autoApproveTimers = window.autoApproveTimers || {};

    onValue(ref(db, "payments"), (snapshot) => {
        approvalsBody.innerHTML = '';
        if (!snapshot.exists()) {
            approvalsBody.innerHTML = '<tr><td colspan="5" style="padding:10px; text-align:center;">No payments found.</td></tr>';
            return;
        }

        const payments = [];
        snapshot.forEach(child => payments.push({ id: child.key, ...child.val() }));
        
        // Sort newest first
        payments.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

        payments.forEach(p => {
            const row = document.createElement('tr');
            row.style.borderBottom = "1px solid #eee";
            
            let statusClass = 'status-pending';
            if(p.status === 'Approved') statusClass = 'status-approved';
            if(p.status === 'Rejected') statusClass = 'status-rejected';

            let proofLink = 'No File';
            if (p.hasProof && p.status === 'Pending Verification') {
                proofLink = `<button onclick="window.viewProof('${p.id}')" style="background:none; border:none; color:#007bff; text-decoration:underline; cursor:pointer; padding:0;">View Proof</button>`;
            } else if (p.hasProof) {
                proofLink = `<span style="color:#28a745; font-size:0.9em;">Verified & Deleted</span>`;
            }

            let actionsHtml = '';
            if (p.status === 'Pending Verification') {
                actionsHtml = `<span style="color:#007bff; font-style:italic; font-size:0.9em;">System Auto-Approving...</span>`;
                
                if (!window.autoApproveTimers[p.id]) {
                    window.autoApproveTimers[p.id] = setTimeout(() => {
                        window.updatePaymentStatus(p.id, 'Approved', true);
                    }, 10000); // 10s auto approve simulation
                }
            } else {
                actionsHtml = `<span style="color:#666; font-size:0.9em;">Processed</span>`;
            }

            row.innerHTML = `
                <td style="padding: 10px;">
                    <strong>${p.paymentDate || new Date(p.timestamp).toLocaleDateString()}</strong><br>
                    <small style="color:#666;">Ref: ${p.reference || p.transactionId}</small>
                </td>
                <td style="padding: 10px;">
                    <strong>${p.studentName || 'Unknown Name'}</strong><br>
                    <small style="color:#666;">${p.studentId || '?'} - ${p.method || 'Unknown Method'}</small>
                </td>
                <td style="padding: 10px;">${p.amount}</td>
                <td style="padding: 10px;">${proofLink}</td>
                <td style="padding: 10px;"><span class="status-badge ${statusClass}">${p.status}</span></td>
                <td style="padding: 10px;">${actionsHtml}</td>
            `;
            approvalsBody.appendChild(row);
        });
    });

    window.viewProof = async function(paymentId) {
        document.getElementById('proofModal').style.display = 'flex';
        document.getElementById('proofLoadingText').style.display = 'block';
        document.getElementById('proofLoadingText').textContent = "Loading image securely...";
        document.getElementById('proofImage').style.display = 'none';

        try {
            const snap = await get(ref(db, `payment_proofs/${paymentId}`));
            if (snap.exists() && snap.val().proofBase64) {
                document.getElementById('proofImage').src = snap.val().proofBase64;
                document.getElementById('proofImage').style.display = 'block';
                document.getElementById('proofLoadingText').style.display = 'none';
            } else {
                document.getElementById('proofLoadingText').textContent = "Error: Proof image not found or was deleted.";
            }
        } catch (e) {
            console.error(e);
            document.getElementById('proofLoadingText').textContent = "Failed to load proof.";
        }
    };

    window.closeProofModal = function() {
        document.getElementById('proofModal').style.display = 'none';
        document.getElementById('proofImage').src = '';
    };

    window.updatePaymentStatus = async function(paymentId, newStatus, isAuto = false) {
        if (!isAuto) {
            if (!await window.systemConfirm(`Are you sure you want to mark this payment as ${newStatus}?\n\nNOTE: This will securely delete the proof image from the database to save space.`, "Confirm Action", newStatus, "Cancel", newStatus === 'Rejected')) return;
        }
        
        try {
            // 1. Update lightweight record
            await update(ref(db, `payments/${paymentId}`), {
                status: newStatus,
                processedAt: new Date().toISOString()
            });

            // 2. Delete heavy Base64 image
            await remove(ref(db, `payment_proofs/${paymentId}`));
            
        } catch (e) {
            console.error(e);
            if (!isAuto) {
                await window.systemAlert("Error updating status: " + e.message, "Update Failed");
            }
        }
    };
</script>

</body>
</html>
