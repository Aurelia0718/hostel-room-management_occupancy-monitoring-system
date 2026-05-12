import { onAuthStateChanged } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
import { get, ref } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
import { auth, db } from "./firebase-init.js";

function roleToDashboard(role) {
  switch (role) {
    case "admin":
      return "admin_dashboard.php";
    case "warden":
      return "warden_dashboard.php";
    default:
      return "student_dashboard.php";
  }
}

export async function fetchUserRole(uid) {
  const snap = await get(ref(db, `users/${uid}/role`));
  return snap.exists() ? snap.val() : null;
}

export function requireAuthAndRole(expectedRole) {
  onAuthStateChanged(auth, async (user) => {
    if (!user) {
      window.location.href = "login.php";
      return;
    }

    const role = await fetchUserRole(user.uid);

    if (!role) {
      window.location.href = "login.php";
      return;
    }

    if (expectedRole && role !== expectedRole) {
      window.location.href = roleToDashboard(role);
    }
  });
}
