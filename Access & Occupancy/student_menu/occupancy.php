<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Occupancy Status - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/student_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Occupancy - <span id="studentName">Student</span>
        </h1>
    </header>

    <div class="container">
        <!-- My Room Info -->
        <div class="card">
            <h3 id="roomTitle">My Room...</h3>
            <p id="roomDetails">Loading...</p>
        </div>

        <!-- Roommates -->
        <div class="card">
            <h3>Roommates</h3>
            <ul class="roommate-list" id="roommateList">
                <li style="padding: 10px;">Loading roommates...</li>
            </ul>
        </div>
        
        <!-- Hostel Capacity Stats -->
        <div class="card">
            <h3>Hostel Overview</h3>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span>Total Capacity:</span>
                <strong id="totalCapacity" style="color: #666;">Calculating...</strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span>Currently Occupied:</span>
                <strong id="occupiedCapacity" style="color: #666;">Calculating...</strong>
            </div>
            <div style="width: 100%; background-color: #e2e8f0; height: 10px; border-radius: 5px; overflow: hidden;">
                <div id="capacityBar" style="width: 0%; background-color: #1a2e5c; height: 100%; transition: width 0.5s;"></div>
            </div>
        </div>

        <!-- Check-out Info -->
        <div class="card">
            <h3>Next Actions</h3>
            <p>Contract ends: <strong id="contractEndsTxt">Loading...</strong></p>
            <button style="margin-top: 10px; background-color: #e0e0e0; color: #333; cursor: not-allowed;" disabled>Extend Stay (Unavailable)</button>
        </div>
    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { get, ref, onValue } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("student");

  const nameEl = document.getElementById('studentName');
  const roomTitle = document.getElementById('roomTitle');
  const roomDetails = document.getElementById('roomDetails');
  const roommateList = document.getElementById('roommateList');

  // Load block specific stats
  function loadBlockStats(myBlock) {
      if (!myBlock) return;
      
      // Update Title to be block specific
      document.querySelector('h3:contains("Hostel Overview")') 
        ? document.querySelector('h3:contains("Hostel Overview")').textContent = `Block ${myBlock} Overview` 
        : null;

      onValue(ref(db, `blocks/${myBlock}`), (snapshot) => {
          let totalBeds = 0;
          let occupiedBeds = 0;

          if (snapshot.exists()) {
              const block = snapshot.val();
              if (block.rooms) {
                  Object.values(block.rooms).forEach(room => {
                      const capacity = parseInt(room.capacity || 0);
                      const occupancy = parseInt(room.currentOccupants || room.occupancy || 0);
                      totalBeds += capacity;
                      occupiedBeds += occupancy;
                  });
              }
          }

          document.getElementById('totalCapacity').textContent = `${totalBeds} Beds`;
          
          if (totalBeds > 0) {
              const perc = Math.round((occupiedBeds / totalBeds) * 100);
              document.getElementById('occupiedCapacity').textContent = `${occupiedBeds} Beds (${perc}%)`;
              document.getElementById('capacityBar').style.width = `${perc}%`;
          } else {
              document.getElementById('occupiedCapacity').textContent = `0 Beds (0%)`;
          }
      });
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
            const myBlock = userData.assignedBlock;
            const studentKey = userData.studentKey;
            
            // Check out date
            let checkoutDisplay = "N/A";

            if (myRoom && myBlock) {
                // Initialize block stats
                loadBlockStats(myBlock);
                document.querySelector('h3:contains("Hostel Overview")') 
                  ? document.querySelector('h3:contains("Hostel Overview")').textContent = `Block ${myBlock} Overview` 
                  : null;

                // Fetch Room details for capacity
                roomTitle.textContent = `My Room: ${myRoom}`;
                
                const roomSnap = await get(ref(db, `blocks/${myBlock}/rooms/${myRoom}`));
                if (roomSnap.exists()) {
                    const roomData = roomSnap.val();
                    const occupancy = roomData.currentOccupants || roomData.occupancy || 0;
                    const isFull = occupancy >= roomData.capacity;
                    roomDetails.innerHTML = `
                        <strong>Block:</strong> ${myBlock}<br>
                        <strong>Type:</strong> ${roomData.type || 'Standard'}<br>
                        <strong>Capacity:</strong> ${roomData.capacity} Person<br>
                        <strong>Status:</strong> <span class="occupancy-badge ${isFull ? 'badge-occupied' : 'badge-vacant'}">${isFull ? 'Fully Occupied' : 'Space Available'}</span>
                    `;
                } else {
                    roomDetails.innerHTML = `<strong>Block:</strong> ${myBlock}<br><em>Room details not found in layout.</em>`;
                }

                // Fetch Roommates
                roommateList.innerHTML = '';
                const studentsSnap = await get(ref(db, 'students'));
                if (studentsSnap.exists()) {
                    let foundRoommates = 0;
                    studentsSnap.forEach(child => {
                        const s = child.val();
                        // If they are in the same block and room
                        if (s.block === myBlock && s.room === myRoom) {
                            foundRoommates++;
                            
                            // If it's me, snag the specific checkOut date
                            if (child.key === studentKey || s.name.toLowerCase() === (userData.fullname || '').toLowerCase()) {
                                checkoutDisplay = s.checkOut || s.checkout || "Unknown";
                            }
                            
                            const isMe = s.name.toLowerCase() === (userData.fullname || '').toLowerCase();
                            
                            const li = document.createElement('li');
                            li.className = 'roommate-item';
                            li.innerHTML = `
                                <div class="roommate-avatar">👤</div>
                                <div>
                                    <div style="font-weight: bold;">${s.name} ${isMe ? '(You)' : ''}</div>
                                    <div style="font-size: 0.9rem; color: #666;">Student ID: ${s.studentId || s.id || 'N/A'}</div>
                                </div>
                            `;
                            roommateList.appendChild(li);
                        }
                    });

                    if (foundRoommates === 0) {
                        roommateList.innerHTML = '<li style="padding: 10px;">No roommates found.</li>';
                    }
                }
            } else {
                roomTitle.textContent = "Not Assigned";
                roomDetails.innerHTML = "<span style='color:red;'>You have not been assigned to a room yet.</span>";
                roommateList.innerHTML = '<li style="padding: 10px;">Waiting for room assignment.</li>';
            }
            
            document.getElementById('contractEndsTxt').textContent = checkoutDisplay;
        }
    } catch (e) {
        console.error(e);
        roomDetails.textContent = "Error loading details.";
        roommateList.innerHTML = '<li style="padding: 10px; color:red;">Failed to load roommates.</li>';
    }
  });
</script>

</body>
</html>
