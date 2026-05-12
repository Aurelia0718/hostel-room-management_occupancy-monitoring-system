<?php
// sidebar.php
// Get current page name
$current_page = basename($_SERVER['PHP_SELF']);

// Detect if we are in a subdirectory (checks if student_dashboard.php exists in current dir)
$path_prefix = '';
if (!file_exists('student_dashboard.php') && file_exists('../student_dashboard.php')) {
    $path_prefix = '../';
}
?>

<!-- Ionicons -->
<script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
<script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>

<!-- // Define menu items for different user roles -->
<?php $student_menu = [
    ['title' => 'Dashboard', 'url' => $path_prefix . 'student_dashboard.php', 'icon' => '<ion-icon name="stats-chart-sharp"></ion-icon>'],

    ['title' => 'Room Access', 'url' => $path_prefix . 'student_menu/room_access.php', 'icon' => '<ion-icon name="lock-closed-sharp"></ion-icon>'],

    ['title' => 'Occupancy Status', 'url' => $path_prefix . 'student_menu/occupancy.php', 'icon' => '<ion-icon name="bed-sharp"></ion-icon>'],

    ['title' => 'Access History', 'url' => $path_prefix . 'student_menu/access_history.php', 'icon' => '<ion-icon name="clipboard-sharp"></ion-icon>'],

    ['title' => 'Payments', 'url' => $path_prefix . 'student_menu/payments.php', 'icon' => '<ion-icon name="card-sharp"></ion-icon>'],

    // ['title' => 'Notifications', 'url' => $path_prefix . 'student_menu/notifications.php', 'icon' => '<ion-icon name="notifications-sharp"></ion-icon>']

];

$warden_menu = [
    ['title' => 'Dashboard', 'url' => $path_prefix . 'warden_dashboard.php', 'icon' => '<ion-icon name="stats-chart-sharp"></ion-icon>'],

    // ['title' => 'Live Monitoring', 'url' => $path_prefix . 'warden_menu/live_monitoring.php', 'icon' => '<ion-icon name="eye-sharp"></ion-icon>'],

    ['title' => 'Access Logs', 'url' => $path_prefix . 'warden_menu/access_logs.php', 'icon' => '<ion-icon name="clipboard-sharp"></ion-icon>'],

    ['title' => 'Occupancy Overview', 'url' => $path_prefix . 'warden_menu/occupancy_overview.php', 'icon' => '<ion-icon name="bed-sharp"></ion-icon>'],

    ['title' => 'Visitor Management', 'url' => $path_prefix . 'warden_menu/visitor_management.php', 'icon' => '<ion-icon name="people-sharp"></ion-icon>'],

    // ['title' => 'Alerts', 'url' => $path_prefix . 'warden_menu/alerts.php', 'icon' => '<ion-icon name="warning-sharp"></ion-icon>'],

    // ['title' => 'Emergency Controls', 'url' => $path_prefix . 'warden_menu/emergency_controls.php', 'icon' => '<ion-icon name="alert-circle-sharp"></ion-icon>']
];

$admin_menu = [
    ['title' => 'Dashboard', 'url' => $path_prefix . 'admin_dashboard.php', 'icon' => '<ion-icon name="stats-chart-sharp"></ion-icon>'],

    ['title' => 'Student Management', 'url' => $path_prefix . 'admin_menu/student_management.php', 'icon' => '<ion-icon name="school-sharp"></ion-icon>'],

    ['title' => 'Room Management', 'url' => $path_prefix . 'admin_menu/room_management.php', 'icon' => '<ion-icon name="home-sharp"></ion-icon>'],

    ['title' => 'RFID Management', 'url' => $path_prefix . 'admin_menu/rfid_management.php', 'icon' => '<ion-icon name="id-card-sharp"></ion-icon>'],

    // ['title' => 'Access Control', 'url' => $path_prefix . 'admin_menu/access_control.php', 'icon' => '<ion-icon name="key-sharp"></ion-icon>'],

    ['title' => 'Access Logs', 'url' => $path_prefix . 'admin_menu/access_logs.php', 'icon' => '<ion-icon name="clipboard-sharp"></ion-icon>'],

    ['title' => 'Payment Approvals', 'url' => $path_prefix . 'admin_menu/payment_approvals.php', 'icon' => '<ion-icon name="card-sharp"></ion-icon>'],

    ['title' => 'Reports', 'url' => $path_prefix . 'admin_menu/reports.php', 'icon' => '<ion-icon name="bar-chart-sharp"></ion-icon>'],
];

$menu_items = [];
$role_title = "User";
?>

<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3>Ho Ho Hostel<br><small><span id="roleTitle"><?php echo $role_title; ?></span> Panel</small></h3>
    </div>
    
    <ul class="sidebar-menu" id="sidebarMenu">
    </ul>
    
    <div class="sidebar-footer">
        <a href="<?php echo $path_prefix; ?>profile.php">
            <span class="icon"><ion-icon name="person-sharp"></ion-icon></span> My Profile
        </a>
        <a href="#" onclick="handleLogout(event, '<?php echo $path_prefix; ?>logout.php')">
            <span class="icon"><ion-icon name="log-out-outline"></ion-icon></span> Logout
        </a>
    </div>
</div>

<!-- Global System Modal -->
<div id="globalSystemModal" class="system-modal-overlay">
    <div class="system-modal">
        <h3 id="systemModalTitle">Alert</h3>
        <p id="systemModalMessage"></p>
        <div class="system-modal-actions">
            <button id="systemModalCancel" class="system-modal-btn system-btn-cancel">Cancel</button>
            <button id="systemModalConfirm" class="system-modal-btn system-btn-confirm">OK</button>
        </div>
    </div>
</div>

<!-- System Wide Toast Notifications Container -->
<div id="toastContainer" class="toast-container"></div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.querySelector('.main-content');
    sidebar.classList.toggle('active');
    mainContent.classList.toggle('sidebar-active');
}

// Global Modal Functions using Promises
window.showSystemModal = function(message, title = 'Alert', isConfirm = false, confirmText = 'OK', cancelText = 'Cancel', isDanger = false) {
    return new Promise((resolve) => {
        const modal = document.getElementById('globalSystemModal');
        const titleEl = document.getElementById('systemModalTitle');
        const msgEl = document.getElementById('systemModalMessage');
        const confirmBtn = document.getElementById('systemModalConfirm');
        const cancelBtn = document.getElementById('systemModalCancel');

        titleEl.textContent = title;
        msgEl.innerHTML = message; // Use innerHTML to allow basic formatting if needed
        confirmBtn.textContent = confirmText;
        cancelBtn.textContent = cancelText;

        // Styling based on type
        cancelBtn.style.display = isConfirm ? 'inline-block' : 'none';
        
        if (isDanger) {
            confirmBtn.className = 'system-modal-btn system-btn-danger';
        } else {
            confirmBtn.className = 'system-modal-btn system-btn-confirm';
        }

        // Show modal
        modal.classList.add('show');

        // Handlers
        const cleanupAndResolve = (value) => {
            modal.classList.remove('show');
            // Remove listeners so they don't stack up
            confirmBtn.onclick = null;
            cancelBtn.onclick = null;
            resolve(value);
        };

        confirmBtn.onclick = () => cleanupAndResolve(true);
        cancelBtn.onclick = () => cleanupAndResolve(false);
    });
};

// Convenience Wrappers (Replace standard alert/confirm)
window.systemAlert = async function(message, title = 'Notice') {
    await window.showSystemModal(message, title, false);
};

window.systemConfirm = async function(message, title = 'Confirm Action', confirmText = 'Yes', cancelText = 'Cancel', isDanger = false) {
    return await window.showSystemModal(message, title, true, confirmText, cancelText, isDanger);
};

window.handleLogout = async function(e, logoutUrl) {
    e.preventDefault();
    const confirmed = await window.systemConfirm("Are you sure you want to logout?", "Logout", "Logout", "Cancel", true);
    if (confirmed) {
        window.location.href = logoutUrl;
    }
};

window.showNotification = function(title, message, isError = true) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    if (!isError) toast.style.borderLeftColor = '#28a745';

    toast.innerHTML = `
        <div class="toast-icon" style="color: ${isError ? '#dc3545' : '#28a745'}">
            <ion-icon name="${isError ? 'warning' : 'checkmark-circle'}"></ion-icon>
        </div>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
    `;

    container.appendChild(toast);

    // Trigger animation
    setTimeout(() => toast.classList.add('toast-show'), 10);

    // Auto-remove after 5s
    setTimeout(() => {
        toast.classList.remove('toast-show');
        toast.classList.add('toast-hide');
        setTimeout(() => toast.remove(), 400); // Wait for transition out
    }, 5000);
};
</script>

<script type="importmap">
  {
    "imports": {
      "local-firebase-init": "<?php echo file_exists('js/firebase-init.js') ? './js/firebase-init.js' : '../js/firebase-init.js'; ?>"
    }
  }
</script>
<script type="module">
import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
import { get, ref, onValue, query, limitToLast } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
import { auth, db } from "local-firebase-init";

const currentPage = <?php echo json_encode($current_page); ?>;
const menus = {
    student: <?php echo json_encode($student_menu); ?>,
    warden: <?php echo json_encode($warden_menu); ?>,
    admin: <?php echo json_encode($admin_menu); ?>
};
const roleTitles = {
    student: "Student",
    warden: "Warden",
    admin: "Administrator"
};

function renderMenu(items) {
    const ul = document.getElementById('sidebarMenu');
    if (!ul) return;

    ul.innerHTML = '';
    (items || []).forEach((item) => {
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = item.url;
        // Check if the item URL matches the current page (handling relative paths)
        // We strip '../' prefixes from item.url to compare with the clean filename, 
        // OR we check if item.url ends with the current page filename
        if (item.url.endsWith(currentPage) || (currentPage === 'student_dashboard.php' && item.url === 'student_dashboard.php')) { 
            a.classList.add('active'); 
        }

        const icon = document.createElement('span');
        icon.className = 'icon';
        icon.innerHTML = item.icon;
        icon.style.marginRight = '10px';
        a.appendChild(icon);

        a.appendChild(document.createTextNode(' ' + item.title));
        li.appendChild(a);
        ul.appendChild(li);
    });
}

async function fetchRole(uid) {
    const snap = await get(ref(db, `users/${uid}/role`));
    return snap.exists() ? snap.val() : null;
}

onAuthStateChanged(auth, async (user) => {
    if (!user) {
        const roleTitleEl = document.getElementById('roleTitle');
        if (roleTitleEl) roleTitleEl.textContent = 'User';
        renderMenu([]);
        return;
    }

    const role = await fetchRole(user.uid);
    const roleTitleEl = document.getElementById('roleTitle');
    if (roleTitleEl) roleTitleEl.textContent = roleTitles[role] || 'User';
    renderMenu(menus[role] || menus.student);

    // Global Security Monitoring (Real-time Toasts)
    if (role === 'admin' || role === 'warden') {
        let isInitialLoad = true;
        const latestLogRef = query(ref(db, "access_logs"), limitToLast(1));
        
        onValue(latestLogRef, (snapshot) => {
            if (!snapshot.exists()) return;
            
            // Skip the initial pull, we only want new events
            if (isInitialLoad) {
                isInitialLoad = false;
                return;
            }

            snapshot.forEach(child => {
                const log = child.val();
                
                // If it's a security alert, notify!
                if (log.status === "Intrusion detected") {
                    window.showNotification("INTRUSION DETECTED!", `Target: ${log.uid || 'Unknown'}<br>${new Date(log.timestamp).toLocaleTimeString()}`);
                } else if (log.status === "Wrong card") {
                    window.showNotification("UNAUTHORIZED ACCESS", `Wrong card scanned: ${log.uid || '?'}<br>${new Date(log.timestamp).toLocaleTimeString()}`);
                }
            });
        });
    }
});
</script>