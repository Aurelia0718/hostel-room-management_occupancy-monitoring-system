<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Occupancy Overview - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/warden_dashboard.css">
</head>
<body>

<?php include __DIR__ . '/../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>
            Occupancy Overview - <span id="roleName">Warden</span>
        </h1>
    </header>

    <div class="container">
        
        <div class="card full-width">
            <h3>Hostel Summary</h3>
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Capacity</div>
                    <div class="stat-number">250</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Occupied Beds</div>
                    <div class="stat-number">215</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Vacant Beds</div>
                    <div class="stat-number">35</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Occupancy Rate</div>
                    <div class="stat-number" style="color: green;">86%</div>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Block A Status</h3>
            <p><strong>Rooms:</strong> 3</p>
            <p><strong>Occupancy:</strong> 90/100</p>
            <div style="background: #eee; height: 10px; border-radius: 5px; margin-top: 5px;">
                <div style="width: 90%; background: #28a745; height: 100%; border-radius: 5px;"></div>
            </div>
        </div>

        <div class="card">
            <h3>Block B Status</h3>
             <p><strong>Rooms:</strong> 4</p>
            <p><strong>Occupancy:</strong> 125/150</p>
             <div style="background: #eee; height: 10px; border-radius: 5px; margin-top: 5px;">
                <div style="width: 83%; background: #ffc107; height: 100%; border-radius: 5px;"></div>
            </div>
        </div>

        <!-- <div class="card full-width">
            <h3>Floor Plan Heatmap</h3>
            <div class="floor-plan-mock">
                [ Interactive Floor Plan Visualization Would Go Here ]<br>
                (Integration with IoT sensors required for real-time heatmap)
            </div>
        </div> -->

    </div>
</div>

<script type="module">
  import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
  import { ref, onValue } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { auth, db } from "../js/firebase-init.js";

  requireAuthAndRole("warden");

  const nameEl = document.getElementById('roleName');
  onAuthStateChanged(auth, (user) => {
    if (!nameEl) return;
    nameEl.textContent = user ? (user.displayName || 'Warden') : 'Warden';
  });

  // Occupancy Logic
  onValue(ref(db, "blocks"), (snapshot) => {
      if (!snapshot.exists()) return;

      const blocks = snapshot.val();
      let totalCap = 0;
      let totalOcc = 0;
      
      const container = document.querySelector('.container');
      
      // We will rebuild the Block Cards, but keep the Summary Card structure if possible.
      // Actually, easier to just update summary IDs if I add them, or valid by class/index.
      // Let's grab the summary elements.
      
      // Update Summary
      // I need to add IDs to the summary HTML first to make this robust, or querySelector.
      // Let's assume standard order or add IDs in another step? 
      // I can overwrite the whole Summary Card HTML.
      
      // Iterate Blocks to Calc Totals and Build Block HTML
      const blockCardsHTML = [];
      
      Object.keys(blocks).sort().forEach(blockKey => {
          const block = blocks[blockKey];
          let bCap = 0;
          let bOcc = 0;
          
          if (block.rooms) {
              Object.values(block.rooms).forEach(r => {
                  bCap += parseInt(r.capacity || 0);
                  bOcc += parseInt(r.currentOccupants || 0);
              });
          }
          
          totalCap += bCap;
          totalOcc += bOcc;
          
          const percent = bCap > 0 ? Math.round((bOcc / bCap) * 100) : 0;
          let color = '#28a745'; // Green
          if (percent > 50) color = '#ffc107'; // Yellow
          if (percent > 90) color = '#dc3545'; // Red

          blockCardsHTML.push(`
            <div class="card">
                <h3>Block ${blockKey} Status</h3>
                <p><strong>Rooms:</strong> ${Object.keys(block.rooms || {}).length}</p>
                <p><strong>Occupancy:</strong> ${bOcc}/${bCap} (${percent}%)</p>
                <div style="background: #eee; height: 10px; border-radius: 5px; margin-top: 5px;">
                    <div style="width: ${percent}%; background: ${color}; height: 100%; border-radius: 5px;"></div>
                </div>
            </div>
          `);
      });

      // Update Summary HTML
      const summaryCard = document.querySelector('.card.full-width');
      if (summaryCard) {
          const vacant = totalCap - totalOcc;
          const rate = totalCap > 0 ? Math.round((totalOcc / totalCap) * 100) : 0;
          
          summaryCard.innerHTML = `
            <h3>Hostel Summary</h3>
            <div class="stat-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Capacity</div>
                    <div class="stat-number">${totalCap}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Occupied Beds</div>
                    <div class="stat-number">${totalOcc}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Vacant Beds</div>
                    <div class="stat-number">${vacant}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Occupancy Rate</div>
                    <div class="stat-number" style="color: ${rate > 90 ? 'red' : 'green'};">${rate}%</div>
                </div>
            </div>
          `;
      }

      // Remove old block cards (hard to identify without specific container, but they are .card)
      // Strategy: Select all cards. Keep first (Summary) and Last (Heatmap). Replace middle ones?
      // Better: Create a container for block cards in HTML.
      // Use existing for now: Remove cards that are NOT full-width? 
      // The current HTML has explicit Block A and Block B cards.
      
      // Let's verify specific DOM structure.
      // Container has: Summary (full-width), Block A, Block B, Heatmap (full-width).
      
      const allCards = document.querySelectorAll('.container .card');
      
      // Remove existing "Block" cards (indices 1 to length-2)
      // Or just clear container and rebuild. But header is outside container.
      
      // Let's Clear container and append Summary + Blocks
      /*
      const heatmapHTML = `
        <div class="card full-width">
            <h3>Floor Plan Heatmap</h3>
            <div class="floor-plan-mock">
                [ Interactive Floor Plan Visualization Would Go Here ]<br>
                (Integration with IoT sensors required for real-time heatmap)
            </div>
        </div>
      `;
      */
      
      container.innerHTML = summaryCard.outerHTML + blockCardsHTML.join('');
  });
</script>

</body>
</html>
