<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>System Reports - Ho Ho Hostel</title>
  <link rel="stylesheet" href="../css/sidebar.css">
  <link rel="stylesheet" href="../css/admin_dashboard.css">
</head>
<body>

<?php include '../sidebar.php'; ?>

<div class="main-content">
    <header>
        <h1>Reports Center</h1>
    </header>

    <div class="container">
        
        <!-- Monthly Overview Section -->
        <div class="monthly-overview-section">
            <h3>Monthly Overview (Live)</h3>
            <div class="report-stats">
                <div class="stat-card">
                    <div class="stat-num" id="monthlyAlerts">0</div>
                    <div class="stat-label">Alerts This Month</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" id="monthlyAccessLogs">0</div>
                    <div class="stat-label">Access Logs This Month</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" id="monthlySignups">0</div>
                    <div class="stat-label">New Students This Month</div>
                </div>
            </div>
            
            <div class="card full-width" style="margin-top: 20px; display: flex; justify-content: center; align-items: center; padding: 20px;">
                <div style="width: 350px; height: 350px;">
                    <canvas id="monthlyPieChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Generate Reports Section -->
        <div class="generate-section">
            <h3>Generate Detailed Reports</h3>
            <p style="color: #666;">Download logs for audit and analysis.</p>

            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                
                <!-- Occupancy -->
                <div class="report-type">
                    <h4><ion-icon name="bed"></ion-icon> Occupancy Report</h4>
                    <p>Current room status and resident list.</p>
                    <div style="display: flex; gap: 10px;">
                        <button class="export-btn btn-pdf" onclick="window.exportOccupancy('pdf')"><ion-icon name="document"></ion-icon> PDF</button>
                        <button class="export-btn btn-excel" onclick="window.exportOccupancy('csv')"><ion-icon name="grid"></ion-icon> Excel</button>
                    </div>
                </div>

                <!-- Alerts -->
                <div class="report-type">
                    <h4><ion-icon name="warning"></ion-icon> Alerts & Incidents</h4>
                    <p>Log of unauthorized access attempts.</p>
                    <button class="export-btn btn-pdf" onclick="window.exportAlerts('pdf')"><ion-icon name="document"></ion-icon> PDF</button>
                </div>

                <!-- Access Logs -->
                <div class="report-type">
                    <h4><ion-icon name="key"></ion-icon> Access Logs</h4>
                    <p>RFID entry logs for all rooms.</p>
                    <button class="export-btn btn-pdf" onclick="window.exportLogs('pdf')"><ion-icon name="document"></ion-icon> PDF</button>
                </div>

                <!-- Payments -->
                <div class="report-type">
                    <h4><ion-icon name="card"></ion-icon> Financial Report</h4>
                    <p>Fee collection status.</p>
                    <button class="export-btn btn-pdf" onclick="window.exportPayments('pdf')"><ion-icon name="document"></ion-icon> PDF</button>
                </div>

            </div>
        </div>

    </div>
</div>
<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script type="module">
  import { requireAuthAndRole } from "../js/auth-guard.js";
  import { ref, onValue, get } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
  import { db } from "../js/firebase-init.js";

  requireAuthAndRole("admin");

  // --- Export Utilities ---

  function downloadCSV(filename, headers, rows) {
      const csvContent = [
          headers.join(","),
          ...rows.map(r => r.map(c => `"${String(c).replace(/"/g, '""')}"`).join(","))
      ].join("\n");

      const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
      const link = document.createElement("a");
      const url = URL.createObjectURL(blob);
      link.setAttribute("href", url);
      link.setAttribute("download", filename);
      link.style.visibility = 'hidden';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
  }

  function downloadPDF(title, columns, rows, widths = null, chartImage = null) {
      const form = document.createElement("form");
      form.method = "POST";
      form.action = "generate_report_pdf.php";
      form.target = "_blank"; // Open in new tab or download

      const inputTitle = document.createElement("input");
      inputTitle.type = "hidden";
      inputTitle.name = "title";
      inputTitle.value = title;
      form.appendChild(inputTitle);

      const inputCols = document.createElement("input");
      inputCols.type = "hidden";
      inputCols.name = "columns";
      inputCols.value = JSON.stringify(columns);
      form.appendChild(inputCols);

      if (widths) {
          const inputWidths = document.createElement("input");
          inputWidths.type = "hidden";
          inputWidths.name = "widths";
          inputWidths.value = JSON.stringify(widths);
          form.appendChild(inputWidths);
      }

      if (chartImage) {
          const inputChart = document.createElement("input");
          inputChart.type = "hidden";
          inputChart.name = "chartImage";
          inputChart.value = chartImage;
          form.appendChild(inputChart);
      }

      const inputData = document.createElement("input");
      inputData.type = "hidden";
      inputData.name = "data";
      inputData.value = JSON.stringify(rows);
      form.appendChild(inputData);

      document.body.appendChild(form);
      form.submit();
      document.body.removeChild(form);
  }

  // --- Data Fetchers & Handlers ---

  window.exportOccupancy = async (format) => {
      try {
          const snapshot = await get(ref(db, "students"));
          if (!snapshot.exists()) {
              alert("No occupancy data found.");
              return;
          }
          
          const columns = ["Full Name", "Room Number", "Contact Number", "Check-In", "Check-Out", "RFID UID"];
          const widths = [60, 25, 40, 35, 35, 80]; // Fit in 277mm Landscape
          const data = Object.values(snapshot.val()).map(s => [
              s.name || "Unknown",
              s.room || s.assignedRoom || "Unassigned",
              s.phone || s.contact || "N/A",
              s.checkIn || s.checkin || "N/A",
              s.checkOut || s.checkout || "N/A",
              s.rfid || "N/A"
          ]);

          const title = "Occupancy Report - " + new Date().toLocaleString('default', { month: 'long', year: 'numeric' });

          if (format === 'csv') downloadCSV("Occupancy_Report.csv", columns, data);
          else downloadPDF(title, columns, data, widths);

      } catch (e) { 
          console.error(e); 
          alert("Error fetching data: " + e.message); 
      }
  };

  window.exportAlerts = async (format) => {
      try {
          // Fetch from access_logs exclusively for intrusion, denied, revoked, etc.
          const snapshot = await get(ref(db, "access_logs"));
          
          let raw = [];
          
          if (snapshot.exists()) {
              raw = Object.values(snapshot.val()).filter(l => {
                  const stat = (l.status || "").toLowerCase();
                  return stat.includes("intrusion") || stat.includes("wrong") || stat.includes("denied") || stat.includes("revoked");
              });
          }

          if (raw.length === 0) {
              alert("No alerts found.");
              return;
          }
          
          raw.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp)); // Newest first

          const columns = ["Date & Time", "Alert Type", "Location"];
          const widths = [60, 60, 150]; // Total roughly 270mm
          const data = raw.map(a => [
              new Date(a.timestamp).toLocaleString(),
              a.status || a.type || a.event,
              a.room || "Unknown Door"
          ]);

          const title = "Alerts & Incidents Report - " + new Date().toLocaleString('default', { month: 'long', year: 'numeric' });
          const chartBase64 = document.getElementById('monthlyPieChart').toDataURL('image/png');

          if (format === 'csv') downloadCSV("Alerts_Report.csv", columns, data);
          else downloadPDF(title, columns, data, widths, chartBase64);

      } catch (e) { 
          console.error(e); 
          alert("Error fetching data: " + e.message); 
      }
  };

  window.exportLogs = async (format) => {
      try {
          const snapshot = await get(ref(db, "access_logs"));
          if (!snapshot.exists()) {
              alert("No access logs found.");
              return;
          }
          
          const columns = ["Timestamp", "Tag ID", "Access Status"];
          const widths = [60, 120, 90]; 
          let raw = Object.values(snapshot.val());
          
          // Filter strictly for Granted 
          raw = raw.filter(l => l.status === "Access Granted" || l.granted === true);
          raw.sort((a,b) => new Date(b.timestamp) - new Date(a.timestamp));

          if (raw.length === 0) {
              alert("No granted access logs found.");
              return;
          }

          const data = raw.map(l => [
              new Date(l.timestamp).toLocaleString(),
              l.uid || l.rfid || "-",
              (l.status || "Granted").toUpperCase()
          ]);

         const title = "Access Logs - " + new Date().toLocaleString('default', { month: 'long', year: 'numeric' });
         const chartBase64 = document.getElementById('monthlyPieChart').toDataURL('image/png');

          if (format === 'csv') downloadCSV("Access_Logs.csv", columns, data);
          else downloadPDF(title, columns, data, widths, chartBase64);

      } catch (e) { 
          console.error(e); 
          alert("Error fetching data: " + e.message); 
      }
  };

  window.exportPayments = async (format) => {
      try {
          // Changed from 'payment_approvals' to 'payments'
          const snapshot = await get(ref(db, "payments"));
          if (!snapshot.exists()) {
              alert("No payment records found.");
              return;
          }
          
          const columns = ["Date", "Reference", "Student Name", "Amount", "Status"];
          const widths = [40, 70, 70, 40, 50]; 
          const raw = Object.values(snapshot.val());
          raw.sort((a,b) => new Date(b.submittedAt || b.date || 0) - new Date(a.submittedAt || a.date || 0));

          const data = raw.map(p => [
              new Date(p.submittedAt || p.date || p.timestamp || p.paymentDate).toLocaleDateString(),
              p.transactionRef || p.reference || p.transactionId || "-",
              p.studentName || p.fullname || "-",
              p.amount || "-",
              (p.status || "Pending").toUpperCase()
          ]);

          const title = "Financial Report - " + new Date().toLocaleString('default', { month: 'long', year: 'numeric' });

          if (format === 'csv') downloadCSV("Financial_Report.csv", columns, data);
          else downloadPDF(title, columns, data, widths);

      } catch (e) { 
          console.error(e); 
          alert("Error fetching data: " + e.message); 
      }
  };

  // --- Dashboard Stats Helpers ---
  
  const isThisMonth = (timestamp) => {
      if(!timestamp) return false;
      const d = typeof timestamp === 'number' ? new Date(timestamp) : new Date(timestamp);
      if (isNaN(d.getTime())) return false; // Invalid date
      const now = new Date();
      return d.getMonth() === now.getMonth() && d.getFullYear() === now.getFullYear();
  };
  // --- Pie Chart Initialization ---
  const ctxPie = document.getElementById('monthlyPieChart').getContext('2d');
  const pieChart = new Chart(ctxPie, {
      type: 'pie',
      data: {
          labels: ['Alerts', 'Access Logs', 'New Students'],
          datasets: [{
              data: [0, 0, 0],
              backgroundColor: [
                  'rgba(220, 53, 69, 0.8)', // Red
                  'rgba(40, 167, 69, 0.8)', // Green
                  'rgba(0, 123, 255, 0.8)'  // Blue
              ],
              borderColor: [
                  '#dc3545',
                  '#28a745',
                  '#007bff'
              ],
              borderWidth: 1
          }]
      },
      options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
              legend: {
                  position: 'bottom',
              },
              title: {
                  display: true,
                  text: 'Activity Distribution'
              }
          }
      }
  });

  function updatePieChart() {
      const alerts = parseInt(document.getElementById('monthlyAlerts').innerText) || 0;
      const access = parseInt(document.getElementById('monthlyAccessLogs').innerText) || 0;
      const signups = parseInt(document.getElementById('monthlySignups').innerText) || 0;
      
      pieChart.data.datasets[0].data = [alerts, access, signups];
      pieChart.update();
  }

  // Live Stats Hooks
  
  // Alerts and Access Logs
  onValue(ref(db, "access_logs"), (snap) => {
      let alertCount = 0;
      let accessCount = 0;
      
      if(snap.exists()) {
          Object.values(snap.val()).forEach(log => {
              if(isThisMonth(log.timestamp)) {
                  const stat = (log.status || "").toLowerCase();
                  
                  if (stat.includes("intrusion") || stat.includes("wrong") || stat.includes("denied") || stat.includes("revoked")) {
                      alertCount++;
                  } else if (stat.includes("granted") || log.granted === true) {
                      accessCount++;
                  }
              }
          });
      }
      
      const alertEl = document.getElementById('monthlyAlerts');
      if(alertEl) alertEl.innerText = alertCount;
      
      const accessEl = document.getElementById('monthlyAccessLogs');
      if(accessEl) accessEl.innerText = accessCount;
      
      updatePieChart();
  });

  // Students
  onValue(ref(db, "students"), (snap) => {
      let count = 0;
      if(snap.exists()) {
          Object.values(snap.val()).forEach(student => {
              // Admin registers students with a checkIn date. Use that to count "this month"
              if (student.checkIn && isThisMonth(student.checkIn)) {
                  count++;
              }
          });
      }
      const el = document.getElementById('monthlySignups');
      if(el) el.innerText = count;
      
      updatePieChart();
  });

</script>

</body>
</html>
