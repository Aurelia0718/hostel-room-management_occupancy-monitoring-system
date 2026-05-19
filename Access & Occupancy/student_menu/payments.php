<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payments - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/student_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Make Payment</h1>
    </header>

    <div class="payment-wrapper">
        <div class="payment-container">
        
        <div class="card payment-card">
            <h3>Accommodation Fees</h3>
            <p>Securely pay your hostel fees via mobile money or bank transfer.</p>

            <form id="paymentForm" onsubmit="window.processPayment(event)">
                <div class="form-group">
                    <label for="studentName">Student Name</label>
                    <input type="text" id="studentName" placeholder="Loading..." required readonly style="background: #f1f1f1;">
                </div>

                <div class="form-group">
                    <label for="studentId">Student ID</label>
                    <input type="text" id="studentId" placeholder="Loading..." required readonly style="background: #f1f1f1;">
                </div>
                
                <div class="form-group">
                    <label for="method">Payment Method</label>
                    <select id="method" required>
                        <option value="Airtel Money">Airtel Money</option>
                        <option value="TNM Mpamba">TNM Mpamba</option>
                        <!-- <option value="Visa/Mastercard">Visa/Mastercard</option> -->
                        <option value="Bank Transfer">Bank Transfer</option>
                        <!-- <option value="Cash">Cash</option> -->
                    </select>
                </div>

                <div class="form-group">
                    <label for="reference">Payment Reference Number</label>
                    <input type="text" id="reference" placeholder="e.g. TXN12345678" required>
                </div>

                <div class="form-group">
                    <label for="amount">Amount Paid (MWK)</label>
                    <input type="number" id="amount" placeholder="e.g. 50000" required min="10000">
                </div>

                <div class="form-group">
                    <label for="paymentDate">Payment Date</label>
                    <input type="date" id="paymentDate" required>
                </div>

                <div class="form-group">
                    <label for="proofFile">Proof of Payment (Image Only: JPG, PNG)</label>
                    <input type="file" id="proofFile" accept=".jpg,.jpeg,.png" required style="padding: 10px; border: 1px solid #928f8fff; border-radius: 4px; width: 100%; box-sizing: border-box; margin-top: 5px;">
                    <!-- <small style="color:#666; display:block; margin-top:5px;">Image will be auto-compressed (max 300KB).</small> -->
                </div>

                <button type="submit" class="btn-pay">Submit for Verification</button>
            </form>
        </div><br><br>

        <div class="card full-width">
            <h3>Payment History</h3>
            <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
                <thead>
                    <tr style="background: #f8f9fa; text-align: left;">
                        <th style="padding: 10px;">Date</th>
                        <th style="padding: 10px;">Reference/Transaction ID</th>
                        <th style="padding: 10px;">Amount</th>
                        <th style="padding: 10px;">Status</th>
                    </tr>
                </thead>
                <tbody id="paymentHistory">
                    <tr><td colspan="4" style="padding:10px; text-align:center;">Loading...</td></tr>
                </tbody>
            </table>
        </div>

        </div>

    </div>
</div>

<!-- Simulation Overlay -->
<div id="processingOverlay" class="processing-overlay">
    <div id="spinnerContent">
        <div class="spinner"></div>
        <h3>Processing Payment...</h3>
        <p>Please check your phone for the prompt.</p>
    </div>
    
    <div id="successContent" class="success-message">
        <div class="success-icon"><ion-icon name="checkmark-circle"></ion-icon></div>
        <h2>Payment Successful!</h2>
        <p>Transaction ID: <span id="transId"></span></p>
        <button class="btn-pay" onclick="window.location.reload()" style="margin-top:20px; width:auto; padding: 10px 30px;">Done</button>
    </div>
</div>

<script type="module">
    import { ref as dbRef, push, set, onValue, query, orderByChild, equalTo } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
    import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
    import { db, auth } from "../js/firebase-init.js";

    import { get } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
    let currentUser = null;
    const autoApproveTimers = {}; // Track auto-approval timers

    onAuthStateChanged(auth, async (user) => {
        if (user) {
            currentUser = user;
            
            // Auto-fill Student Name and ID
            const nameEl = document.getElementById('studentName');
            const idEl = document.getElementById('studentId');
            
            try {
                const snap = await get(dbRef(db, `users/${user.uid}`));
                if (snap.exists()) {
                    const data = snap.val();
                    nameEl.value = data.fullname || user.displayName || 'Unknown';
                    // Fallback to 'Not Assigned' if null
                    idEl.value = data.studentId || 'Not Assigned';
                }
            } catch(e) {
                console.error("Failed to load user profile", e);
            }
            
            loadPayments();
        } else {
            window.location.href = '../login.php';
        }
    });

    function loadPayments() {
        const historyBody = document.getElementById('paymentHistory');
        
        onValue(dbRef(db, "payments"), (snapshot) => {
             historyBody.innerHTML = '';
             let hasData = false;
             
             if (snapshot.exists()) {
                 const payments = [];
                 snapshot.forEach(child => {
                     const p = child.val();
                     // Filter: Show all for now or filter by user?
                     // Verify if p.uid matches current user or p.studentId matches
                     // Let's match by uid if we start saving it, or studentId if we can.
                     // For this demo, let's show all payments made by this User UID
                     if (p.uid === currentUser.uid) {
                         payments.push(p);
                     }
                 });

                 payments.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

                 if (payments.length === 0) {
                     historyBody.innerHTML = '<tr><td colspan="4" style="padding:10px; text-align:center;">No payment history found.</td></tr>';
                     return;
                 }

                 payments.forEach(p => {
                     const row = document.createElement('tr');
                     row.style.borderBottom = "1px solid #eee";
                     const statusColor = p.status === 'Approved' ? 'green' : (p.status === 'Rejected' ? 'red' : 'darkorange');
                     row.innerHTML = `
                        <td style="padding: 10px;">${p.paymentDate || new Date(p.timestamp).toLocaleDateString()}</td>
                        <td style="padding: 10px;">${p.reference || p.transactionId}</td>
                        <td style="padding: 10px;">MWK ${p.amount}</td>
                        <td style="padding: 10px;"><span style="font-weight: bold; color: ${statusColor};">${p.status}</span></td>
                     `;
                     historyBody.appendChild(row);

                     // System auto-approves after 10 seconds to simulate admin action
                     if (p.status === 'Pending Verification' && !autoApproveTimers[p.transactionId]) {
                         autoApproveTimers[p.transactionId] = setTimeout(() => {
                             import("https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js").then(({ update, remove, ref }) => {
                                 update(ref(db, `payments/${p.transactionId}`), {
                                     status: 'Approved',
                                     processedAt: new Date().toISOString()
                                 }).catch(console.error);
                                 remove(ref(db, `payment_proofs/${p.transactionId}`)).catch(console.error);
                             });
                         }, 10000);
                     }
                 });
             } else {
                 historyBody.innerHTML = '<tr><td colspan="4" style="padding:10px; text-align:center;">No payments found.</td></tr>';
             }
        });
    }

    // Utility to compress image and return Base64 promise
    function compressImageToBase64(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = event => {
                const img = new Image();
                img.src = event.target.result;
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    
                    // Max dimensions
                    const MAX_WIDTH = 800;
                    const MAX_HEIGHT = 800;
                    let width = img.width;
                    let height = img.height;

                    if (width > height) {
                        if (width > MAX_WIDTH) {
                            height *= MAX_WIDTH / width;
                            width = MAX_WIDTH;
                        }
                    } else {
                        if (height > MAX_HEIGHT) {
                            width *= MAX_HEIGHT / height;
                            height = MAX_HEIGHT;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;
                    ctx.drawImage(img, 0, 0, width, height);

                    // Compress as JPEG 70% quality
                    const dataUrl = canvas.toDataURL('image/jpeg', 0.7);
                    resolve(dataUrl);
                };
                img.onerror = error => reject(error);
            };
            reader.onerror = error => reject(error);
        });
    }

    window.processPayment = async function(e) {
        e.preventDefault();
        
        const amount = document.getElementById('amount').value;
        const refId = document.getElementById('reference').value;
        const paymentDate = document.getElementById('paymentDate').value;
        const studentName = document.getElementById('studentName').value.trim();
        const studentId = document.getElementById('studentId').value.trim();
        const method = document.getElementById('method').value;
        
        const fileInput = document.getElementById('proofFile');
        const file = fileInput.files[0];

        if (!file) {
            await window.systemAlert("Please upload proof of payment.", "Validation Error");
            return;
        }

        // Show processing
        document.getElementById('processingOverlay').style.display = 'flex';
        
        try {
            // 1. Compress the image to Base64
            document.getElementById('spinnerContent').querySelector('h3').textContent = "Compressing Image...";
            const base64String = await compressImageToBase64(file);
            
            // Check size (Base64 string size: every 4 chars is 3 bytes)
            const sizeInBytes = (base64String.length * (3/4)) - 2; // approximation padding
            const sizeInKB = sizeInBytes / 1024;
            
            if (sizeInKB > 300) {
                // If still too big, reject
                throw new Error(`Image is still too large after compression (${Math.round(sizeInKB)}KB). Please upload a simpler or smaller image.`);
            }
            
            document.getElementById('spinnerContent').querySelector('h3').textContent = "Saving Payment...";

            const transactionId = 'TXN-' + Date.now().toString().slice(-6) + Math.floor(Math.random() * 1000);
            
            // 2. Save Heavy Base64 to ISOLATED node (payment_proofs/TXN_ID)
            await set(dbRef(db, `payment_proofs/${transactionId}`), {
                proofBase64: base64String
            });

            // 3. Save Lightweight record to Realtime Database "payments" node
            await set(dbRef(db, `payments/${transactionId}`), {
                transactionId: transactionId,
                reference: refId, 
                uid: currentUser ? currentUser.uid : null, 
                studentName: studentName,
                studentId: studentId,
                method: method,
                amount: amount,
                paymentDate: paymentDate,
                hasProof: true,
                status: 'Pending Verification',
                timestamp: new Date().toISOString()
            });

            document.getElementById('spinnerContent').style.display = 'none';
            document.getElementById('successContent').style.display = 'block';
            document.getElementById('transId').textContent = transactionId;
        } catch (err) {
            console.error(err);
            await window.systemAlert("Payment Upload Failed: " + err.message, "Upload Error");
            document.getElementById('processingOverlay').style.display = 'none';
        }
    }
</script>



</body>
</html>
