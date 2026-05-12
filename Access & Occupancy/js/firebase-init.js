import { initializeApp } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-app.js";
import { getAuth } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-auth.js";
import { getDatabase } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
import { getStorage } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-storage.js";

const firebaseConfig = {
  apiKey: "AIzaSyDEm_yDj9WYzCND2LnrJ9yxZ4JZTau1q6o",
  authDomain: "access-and-occupancy.firebaseapp.com",
  databaseURL: "https://access-and-occupancy-default-rtdb.firebaseio.com",
  projectId: "access-and-occupancy",
  storageBucket: "access-and-occupancy.firebasestorage.app",
  messagingSenderId: "674299069310",
  appId: "1:674299069310:web:ac5f0252b61a352792a92f"
};

export const app = initializeApp(firebaseConfig);
export const auth = getAuth(app);
export const db = getDatabase(app);
export const storage = getStorage(app);
