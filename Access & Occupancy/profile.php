<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile - Ho Ho Hostel</title>
  <link rel="stylesheet" href="css/sidebar.css">
  <link rel="stylesheet" href="css/student_dashboard.css">
  <style>
      .profile-header {
          display: flex;
          align-items: center;
          gap: 20px;
          margin-bottom: 30px;
      }
      .profile-avatar {
          width: 100px;
          height: 100px;
          background: #e0e0e0;
          border-radius: 50%;
          display: flex;
          align-items: center;
          justify-content: center;
          font-size: 3rem;
          color: #666;
      }
      .profile-info h2 { margin: 0; color: #1a2e5c; }
      .profile-info p { margin: 5px 0 0; color: #666; }
      
      .detail-row {
          display: flex;
          padding: 15px 0;
          border-bottom: 1px solid #eee;
      }
      .detail-label {
          width: 150px;
          font-weight: bold;
          color: #555;
      }
      .detail-value {
          flex: 1;
          color: #333;
      }
      .edit-btn {
          margin-top: 20px;
          padding: 10px 20px;
          background: #1a2e5c;
          color: white;
          border: none;
          border-radius: 4px;
          cursor: pointer;
      }
      
      /* Modal Styles */
      .modal-overlay {
          position: fixed;
          top: 0; left: 0; right: 0; bottom: 0;
          background: rgba(0,0,0,0.5);
          display: flex;
          align-items: center;
          justify-content: center;
          z-index: 2000;
          display: none;
      }
      .modal-overlay.active { display: flex; }
      .modal-content {
          background: white;
          padding: 30px;
          border-radius: 8px;
          width: 400px;
          max-width: 90%;
          box-shadow: 0 5px 15px rgba(0,0,0,0.2);
      }
      .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
      .modal-header h2 { margin: 0; color: #1a2e5c; }
      .close-modal { background: none; border: none; font-size: 1.5rem; cursor: pointer; }
      .form-group { margin-bottom: 15px; }
      .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
      .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
      .form-buttons { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
      .btn-save { background: #1a2e5c; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
      .btn-cancel { background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
  </style>
</head>
<body>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            My Profile
        </h1>
    </header>

    <div class="container">
        
        <div class="card full-width">
            <div class="profile-header">
                <div class="profile-avatar">
                   <ion-icon name="person"></ion-icon>
                </div>
                <div class="profile-info">
                    <h2 id="displayFullname">Loading...</h2>
                    <p id="displayRole">Student</p>
                </div>
            </div>

            <h3>Personal Details</h3>
            <div class="detail-row">
                <div class="detail-label">Full Name</div>
                <div class="detail-value" id="detailName">-</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Email Address</div>
                <div class="detail-value" id="detailEmail">-</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">User ID</div>
                <div class="detail-value" id="detailUid">-</div>
            </div>
            <!-- Additional fields can be added here -->
            
            <button class="edit-btn" onclick="openEditModal()">Edit Profile</button>
        </div>

    </div>
    </div>
</div>

<div id="editProfileModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Profile</h2>
            <button class="close-modal" onclick="closeModal()">&times;</button>
        </div>
        <form id="profileForm">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="editFullname" required>
            </div>
            <!-- Email is usually not editable easily without re-auth, so we make it readonly for now or just don't show it as editable -->
            <!-- <div class="form-group">
                <label>Email</label>
                <input type="email" id="editEmail" readonly style="background: #f0f0f0;">
            </div> -->
            <div class="form-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-save">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script type="module">
  import { onAuthStateChanged, updateProfile } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { get, ref, update } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { auth, db } from "./js/firebase-init.js";

  const displayFullname = document.getElementById('displayFullname');
  const displayRole = document.getElementById('displayRole');
  const detailName = document.getElementById('detailName');
  const detailEmail = document.getElementById('detailEmail');
  const detailUid = document.getElementById('detailUid');
  
  let currentUser = null;

  onAuthStateChanged(auth, async (user) => {
    if (!user) {
        window.location.href = 'login.php';
        return;
    }
    currentUser = user;

    let fullname = user.displayName || 'User';
    let email = user.email || '';
    let uid = user.uid;
    let role = 'Student'; // Default

    // Fetch additional data from DB if available
    try {
        const snap = await get(ref(db, `users/${user.uid}`));
        if (snap.exists()) {
            const data = snap.val() || {};
            fullname = data.fullname || fullname;
            role = data.role || role;
        }
    } catch (e) {
        console.error("Error fetching user data:", e);
    }

    // Update UI
    if(displayFullname) displayFullname.textContent = fullname;
    if(detailName) detailName.textContent = fullname;
    if(detailEmail) detailEmail.textContent = email;
    if(detailUid) detailUid.textContent = uid;
    if(displayRole) displayRole.textContent = role.charAt(0).toUpperCase() + role.slice(1);
    
  });

  // Edit Modal Logic
  window.openEditModal = function() {
      if(!currentUser) return;
      document.getElementById('editFullname').value = document.getElementById('detailName').innerText;
      document.getElementById('editProfileModal').classList.add('active');
  };
  
  window.closeModal = function() {
      document.getElementById('editProfileModal').classList.remove('active');
  };

  document.getElementById('profileForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const newName = document.getElementById('editFullname').value;
      
      if(!currentUser) return;

      try {
          // 1. Update Auth Profile
          await updateProfile(currentUser, { displayName: newName });
          
          // 2. Update Database Profile
          await update(ref(db, `users/${currentUser.uid}`), {
              fullname: newName
          });

          // Update UI immediately (or wait for reload)
          document.getElementById('displayFullname').textContent = newName;
          document.getElementById('detailName').textContent = newName;
          
          await window.systemAlert('Profile updated successfully!', "Success");
          window.closeModal();
          
      } catch(err) {
          console.error(err);
          await window.systemAlert("Error updating profile: " + err.message, "Update Failed");
      }
  });
</script>

</body>
</html>
