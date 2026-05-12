<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Room Management - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <!-- <h1>Room Management (Live)</h1> -->
          <h1>Room Management</h1>
    </header>

    <div class="container">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; margin-bottom: 20px; grid-column: 1 / -1; width: 100%;">
            <!-- New Bulk Price Update Section -->
            <div class="card" style="height: 100%;">
                <h3>Price Update</h3>
                <p style="font-size: 0.9rem; color: #666; margin-bottom: 15px;">Update the price for ALL rooms of a specific type at once.</p>
                <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">Room Type</label>
                        <select id="bulkRoomType" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;">
                            <option value="standard">Standard</option>
                            <option value="self-contained">Self-Contained</option>
                        </select>
                    </div>
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">New Price (MWK)</label>
                        <input type="number" id="bulkNewPrice" placeholder="e.g. 75000" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;">
                    </div> <br>
                    <button onclick="window.bulkUpdatePrice()" style="padding: 10px 25px; background: #1a2e5c; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; height: 40px; white-space: nowrap;">Update All Rooms</button>
                </div>
            </div>

            <!-- Add New Room Section -->
            <div class="card" style="height: 100%;">
                <h3>Add New Room</h3>
                <p style="font-size: 0.9rem; color: #666; margin-bottom: 15px;">Create a new room in a specific block.</p>
                
                <div style="display: flex; gap: 15px; margin-bottom: 10px; flex-wrap: wrap;">
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">Block</label>
                        <input type="text" id="newRoomBlock" placeholder="e.g. A" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;" required>
                    </div> <br>
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">Room Number</label>
                        <input type="text" id="newRoomNumber" placeholder="e.g. 15" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;" required>
                    </div>
                </div>

                <div style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">Room Type</label>
                        <select id="newRoomType" onchange="window.handleNewRoomTypeChange()" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;">
                            <option value="">Select Category...</option>
                            <option value="standard">Standard</option>
                            <option value="self-contained">Self-Contained</option>
                        </select>
                    </div>
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">Price (MWK)</label>
                        <input type="number" id="newRoomPrice" placeholder="Auto-fills from category" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;" required>
                    </div> <br>
                    <div style="flex: 1;">
                        <label style="display:block; margin-bottom:5px; font-weight:bold;">Capacity</label>
                        <input type="number" id="newRoomCapacity" placeholder="e.g. 2" value="2" style="padding: 10px; border-radius: 4px; border: 1px solid #ccc; width: 100%;" required>
                    </div>
                </div>
                <div style="text-align: right; margin-top: 15px;">
                    <button onclick="window.addNewRoom()" style="padding: 10px 25px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Add Room</button>
                </div>
            </div>
            
            <!-- <div class="card full-width" style="padding-top: 15px; font-size: 0.9rem; color: #555; line-height: 1.5; margin-top: 0;">
                <p><strong>Note on Room Categorization:</strong> The system will categorize hostel rooms into self-contained and non-self-contained (standard) categories. Each category will have a predefined price associated with it, enabling administrators to manage room allocation and pricing efficiently. This classification will also support accurate reporting on room availability and occupancy based on room type.</p>
            </div> -->
        </div> <br>

        <div class="room-table-container">
            <table>
              <thead>
                <tr>
                  <th>Block</th>
                  <th>Room</th>
                  <th>Capacity</th>
                  <th>Occupants</th>
                  <th>Type</th>
                  <th>Price (MWK)</th>
                  <th>Status</th>
                  <th>Date Created</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="roomsTable">
                  <tr><td colspan="10" style="text-align:center;">Loading live room data...</td></tr>
              </tbody>
            </table>
        </div>
    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { ref, onValue, update, remove } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("admin");

  const blocksRef = ref(db, "blocks");
  const studentsRef = ref(db, "students");

  let blocksData = null;
  let studentsData = null;

  // Listen to both nodes
  onValue(blocksRef, (snap) => {
      blocksData = snap.val();
      renderTable();
  });

  onValue(studentsRef, (snap) => {
      studentsData = snap.val();
      renderTable();
  });

  function renderTable() {
      const table = document.getElementById("roomsTable");
      
      // Wait for both data sources
      if (!blocksData) {
          table.innerHTML = '<tr><td colspan="7" style="text-align:center;">Loading room data...</td></tr>';
          return;
      }
      
      table.innerHTML = "";

      // 1. Calculate Real-time Occupancy from Students
      const roomCounts = {}; // Key: "Block-Room" (e.g. "A-1") -> Count
      if (studentsData) {
          Object.values(studentsData).forEach(student => {
              if (student.block && student.room) {
                  const key = `${student.block}-${student.room}`;
                  roomCounts[key] = (roomCounts[key] || 0) + 1;
              }
          });
      }

      const updates = {};
      let needsUpdate = false;

      // 2. Render Table & Check for Desync
      Object.entries(blocksData).forEach(([blockKey, block]) => {
          if (!block.rooms) return;

          Object.entries(block.rooms).sort((a,b) => parseInt(a[0]) - parseInt(b[0])).forEach(([roomKey, room]) => {
              const row = document.createElement("tr");

              // Determine True Count
              const uniqueKey = `${blockKey}-${roomKey}`;
              const trueCount = roomCounts[uniqueKey] || 0;
              
              // Check for desync (Database says X, but Students list says Y)
              // Only update if different. Warning: This triggers a write!
              if (room.currentOccupants !== trueCount) {
                  console.log(`Fixing drift for Room ${blockKey}-${roomKey}: DB=${room.currentOccupants}, Real=${trueCount}`);
                  updates[`blocks/${blockKey}/rooms/${roomKey}/currentOccupants`] = trueCount;
                  
                  // Also fix status if needed
                  const newStatus = (trueCount >= room.capacity) ? 'occupied' : 'available';
                  if (room.status !== newStatus && room.status !== 'maintenance') {
                       updates[`blocks/${blockKey}/rooms/${roomKey}/status`] = newStatus;
                  }
                  needsUpdate = true;
              }

              // Also fix missing or old createdAt dates in the database
              if (!room.createdAt || room.createdAt === "-" || room.createdAt === "2024-01-01" || room.createdAt.includes("2024")) {
                  updates[`blocks/${blockKey}/rooms/${roomKey}/createdAt`] = "2026-03-01";
                  room.createdAt = "2026-03-01"; // Update locally for this render
                  needsUpdate = true;
              }

              // Use trueCount for display so user sees immediate results
              const displayCount = trueCount;
              const displayStatus = (displayCount >= room.capacity) ? 'occupied' : room.status;

              const price = room.price ? room.price.toLocaleString() : "N/A";
              const dateCreated = room.createdAt || "2026-03-01";
              
              row.innerHTML = `
                <td><b>Block ${blockKey}</b></td>
                <td>Room ${roomKey}</td>
                <td>${room.capacity}</td>
                <td>${displayCount}</td> <!-- Using calculated count -->
                <td>${room.type}</td>
                <td>${price}</td>
                <td class="${getStateClass(displayStatus)}">${displayStatus.toUpperCase()}</td>
                <td>${dateCreated}</td>
                <td>
                    <button onclick="window.removeRoom('${blockKey}', '${roomKey}')" style="background:#dc3545; color:white; border:none; padding:5px 10px; border-radius:3px; cursor:pointer;" title="Remove Room">
                        <ion-icon name="trash"></ion-icon> Remove
                    </button>
                </td>
              `;
              table.appendChild(row);
          });
      });

      // 3. Auto-heal database in background
      if (needsUpdate) {
          update(ref(db), updates)
            .then(() => console.log("Database efficiently synced."))
            .catch(err => console.error("Sync error:", err));
      }
  }

  function getStateClass(status) {
      switch(status) {
          case 'available': return 'status-available';
          case 'occupied': return 'status-occupied';
          case 'maintenance': return 'status-maintenance';
          default: return '';
      }
  }

  // Bulk Price Update Logic
  window.bulkUpdatePrice = async function() {
      const type = document.getElementById('bulkRoomType').value;
      const priceText = document.getElementById('bulkNewPrice').value;
      const price = parseFloat(priceText);

      if (isNaN(price)) {
          await window.systemAlert("Please enter a valid price.", "Invalid Input");
          return;
      }

      if (!blocksData) {
          await window.systemAlert("Wait for room data to load.", "Loading");
          return;
      }

      const formattedPrice = price.toLocaleString();
      const message = `Are you sure you want to update the price for ALL <strong>"${type}"</strong> rooms to <strong>MWK ${formattedPrice}</strong>?`;
      
      const confirmed = await window.systemConfirm(message, "Confirm Price Update", "Update All Rooms", "Cancel", false);
      if (confirmed) {
          await executeBulkUpdate(type, price);
      }
  };

  async function executeBulkUpdate(type, price) {
      const updates = {};
      let count = 0;

      Object.entries(blocksData).forEach(([blockKey, block]) => {
          if (!block.rooms) return;
          Object.entries(block.rooms).forEach(([roomKey, room]) => {
              if (room.type && room.type.toLowerCase() === type.toLowerCase()) {
                  updates[`blocks/${blockKey}/rooms/${roomKey}/price`] = price;
                  count++;
              }
          });
      });

      if (count === 0) {
          await window.systemAlert(`No rooms found for type "${type}".`, "No Rooms Found");
          return;
      }

      try {
          const btn = document.querySelector('button[onclick="window.bulkUpdatePrice()"]');
          btn.disabled = true;
          btn.textContent = "Updating...";

          await update(ref(db), updates);
          
          await window.systemAlert(`Success! Updated prices for ${count} ${type} rooms.`, "Update Successful");
          document.getElementById('bulkNewPrice').value = '';
      } catch (e) {
          console.error(e);
          await window.systemAlert("Update failed: " + e.message, "Update Failed");
      } finally {
          const btn = document.querySelector('button[onclick="window.bulkUpdatePrice()"]');
          btn.disabled = false;
          btn.textContent = "Update All Rooms";
      }
  }

  // Predefined Category Prices
  const categoryPrices = {
      'standard': 60000,
      'self-contained': 85000
  };

  // Handle New Room Type Dropdown Change
  window.handleNewRoomTypeChange = function() {
      const type = document.getElementById('newRoomType').value;
      const priceInput = document.getElementById('newRoomPrice');
      
      if (type && categoryPrices[type.toLowerCase()]) {
          priceInput.value = categoryPrices[type.toLowerCase()];
          priceInput.style.backgroundColor = '#e9f7ef'; // Light green to indicate auto-fill
      } else {
          priceInput.value = '';
          priceInput.style.backgroundColor = '#f4f4f4';
      }
  };

  // Add New Room Logic
  window.addNewRoom = async function() {
      const block = document.getElementById('newRoomBlock').value.trim().toUpperCase();
      const roomNum = document.getElementById('newRoomNumber').value.trim();
      const type = document.getElementById('newRoomType').value;
      const price = parseFloat(document.getElementById('newRoomPrice').value);
      const capacity = parseInt(document.getElementById('newRoomCapacity').value);

      if (!block || !roomNum || !type || isNaN(price) || isNaN(capacity)) {
          await window.systemAlert("Please fill in all details, select a category, and ensure Capacity is a number.", "Validation Error");
          return;
      }

      const confirmMsg = `Are you sure you want to add Room <strong>${roomNum}</strong> to Block <strong>${block}</strong>?<br><br>Type: ${type}<br>Price: MWK ${price.toLocaleString()}<br>Capacity: ${capacity}`;
      
      if (!await window.systemConfirm(confirmMsg, "Add New Room")) return;

      try {
          const btn = document.querySelector('button[onclick="window.addNewRoom()"]');
          btn.disabled = true;
          btn.textContent = "Adding...";

          const roomRef = ref(db, `blocks/${block}/rooms/${roomNum}`);
          
          await update(roomRef, {
              capacity: capacity,
              currentOccupants: 0,
              price: price,
              status: "available",
              type: type,
              createdAt: new Date().toISOString().split('T')[0]
          });

          // Also make sure the block itself exists with basic info if it's completely new.
          // By default, firebase creates paths if they don't exist, but it lacks 'floors' metadata.
          // You could optionally set default block metadata here if desired.

          await window.systemAlert(`Successfully added Room ${roomNum} to Block ${block}!`, "Room Added");
          
          // Reset form
          document.getElementById('newRoomNumber').value = '';
          document.getElementById('newRoomType').value = '';
          document.getElementById('newRoomPrice').value = '';
          document.getElementById('newRoomPrice').style.backgroundColor = '#f4f4f4';
          
      } catch (err) {
          console.error(err);
          await window.systemAlert("Failed to add room: " + err.message, "System Error");
      } finally {
          const btn = document.querySelector('button[onclick="window.addNewRoom()"]');
          btn.disabled = false;
          btn.textContent = "Add Room";
      }
  };

  // Remove Room Logic
  window.removeRoom = async function(block, roomNum) {
      const confirmMsg = `Are you absolutely sure you want to delete Room <strong>${roomNum}</strong> from Block <strong>${block}</strong>?<br><br>This action cannot be undone.`;
      if (!await window.systemConfirm(confirmMsg, "Delete Room", "Delete", "Cancel", true)) return;

      try {
          const roomPath = `blocks/${block}/rooms/${roomNum}`;
          await remove(ref(db, roomPath));
          await window.systemAlert(`Room ${roomNum} has been completely removed.`, "Room Deleted");
      } catch (err) {
          console.error(err);
          await window.systemAlert("Failed to remove room: " + err.message, "System Error");
      }
  };
</script>

</body>
</html>
