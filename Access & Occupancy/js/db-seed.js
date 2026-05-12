import { ref, set } from "https://www.gstatic.com/firebasejs/12.7.0/firebase-database.js";
import { db } from "./firebase-init.js";

async function seedDatabase() {
    const blocksData = {
        "A": {
            "rooms": {
                "1": { "capacity": 8, "currentOccupants": 0, "type": "self-contained", "price": 78000, "status": "available" },
                "2": { "capacity": 8, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" }
            }
        },
        "B": {
            "rooms": {
                "1": { "capacity": 2, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "2": { "capacity": 4, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "3": { "capacity": 6, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "4": { "capacity": 6, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "5": { "capacity": 6, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" }
            }
        },
        "C": {
            "rooms": {
                "1": { "capacity": 4, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "2": { "capacity": 8, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "3": { "capacity": 10, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "4": { "capacity": 10, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" }
            }
        },
        "D": {
            "rooms": {
                "1": { "capacity": 2, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "2": { "capacity": 2, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "3": { "capacity": 2, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "4": { "capacity": 3, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" },
                "5": { "capacity": 2, "currentOccupants": 0, "type": "standard", "price": 75000, "status": "available" }
            }
        }
    };

    try {
        await set(ref(db, "blocks"), blocksData);
        console.log("Database seeded successfully!");
        window.systemAlert("Database seeded successfully with Real Hostel Structure!", "Seeding Complete");
    } catch (error) {
        console.error("Error seeding database:", error);
        window.systemAlert("Error seeding database: " + error.message, "Seeding Failed");
    }
}

// Make it available globally so it can be called from the HTML button
window.seedDatabase = seedDatabase;
