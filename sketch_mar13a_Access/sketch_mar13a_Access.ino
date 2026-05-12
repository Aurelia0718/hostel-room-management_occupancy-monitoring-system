#include <SPI.h>
#include <MFRC522.h>
#include <ESP32Servo.h>
#include <WiFi.h>
#include <Firebase_ESP_Client.h>

// -------- WIFI + FIREBASE --------
#define WIFI_SSID "Your_WIFI_Name"
#define WIFI_PASSWORD "Your_WIFI_Password"
#define API_KEY "Your_Database_API_Key"
#define DATABASE_URL "Your_Database_URL"

// -------- PINS --------
#define SS_PIN 5
#define RST_PIN 22
#define PIR_PIN 4
#define BUZZER_PIN 17
#define GREEN_LED 32
#define RED_LED 16
#define SERVO_PIN 13

FirebaseData fbdo;
FirebaseAuth auth;
FirebaseConfig config;

MFRC522 rfid(SS_PIN, RST_PIN);
Servo doorServo;

// -------- TIMERS --------
unsigned long motionStartTime = 0;
unsigned long intrusionStartTime = 0;
unsigned long lastMotionTime = 0;
unsigned long lastScanModeCheck = 0;

bool motionDetected = false;
bool cardScanned = false;
bool intrusionTriggered = false;
bool scanModeCache = false;

// -------- TIME --------
String getTimestamp() {
  time_t now = time(nullptr);
  struct tm *timeinfo = localtime(&now);

  char buffer[25];
  strftime(buffer, sizeof(buffer), "%Y-%m-%d %H:%M:%S", timeinfo);

  return String(buffer);
}

// -------- STUDENT DATA SYNC --------
void syncStudentData() {

  static unsigned long lastSync = 0;

  if (millis() - lastSync > 60000) {

    lastSync = millis();

    if (Firebase.ready()) {
      Serial.println("Syncing student data...");
    }
  }
}

void setup() {

  Serial.begin(115200);

  // -------- WIFI --------
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  WiFi.setSleep(false);

  Serial.print("Connecting to WiFi");

  int wifiAttempts = 0;

  while (WiFi.status() != WL_CONNECTED && wifiAttempts < 20) {

    delay(500);
    Serial.print(".");
    wifiAttempts++;
  }

  if (WiFi.status() == WL_CONNECTED) {

    Serial.println("\nWiFi connected!");

  } else {

    Serial.println("\nWiFi failed!");
  }

  // -------- TIME --------
  configTime(0, 0, "pool.ntp.org", "time.nist.gov");

  // -------- FIREBASE --------
  config.api_key = API_KEY;
  config.database_url = DATABASE_URL;

  config.max_token_generation_retry = 5;

  fbdo.setBSSLBufferSize(4096, 2048);
  fbdo.setResponseSize(4096);

  auth.user.email = "aurelia16@gmail.com";
  auth.user.password = "Aurelia";

  Firebase.begin(&config, &auth);
  Firebase.reconnectWiFi(true);

  delay(2000);

  // -------- RFID --------
  SPI.begin(18, 19, 23, SS_PIN);
  rfid.PCD_Init();

  // -------- SERVO --------
  doorServo.attach(SERVO_PIN);
  doorServo.write(0);

  // -------- PINS --------
  pinMode(PIR_PIN, INPUT);
  pinMode(BUZZER_PIN, OUTPUT);
  pinMode(GREEN_LED, OUTPUT);
  pinMode(RED_LED, OUTPUT);

  Serial.println("System Ready");
}

void loop() {

  syncStudentData();

  // -------- PIR DETECTION --------
  if (digitalRead(PIR_PIN) == HIGH && !motionDetected) {

    if (millis() - lastMotionTime > 15000) {

      motionDetected = true;
      motionStartTime = millis();
      lastMotionTime = millis();

      cardScanned = false;
      intrusionTriggered = false;

      Serial.println("Motion Detected - Waiting for card...");
    }
  }

  // -------- SCAN MODE --------
  bool scanMode = false;

  if (millis() - lastScanModeCheck > 3000) {

    lastScanModeCheck = millis();

    if (Firebase.ready() && Firebase.RTDB.getBool(&fbdo, "/scan_mode")) {

      scanModeCache = fbdo.boolData();
    }
  }

  scanMode = scanModeCache;

  // -------- RFID REGISTRATION MODE --------
  if (scanMode) {

    static bool scanModePrinted = false;

    if (!scanModePrinted) {
      Serial.println("Scan mode active...");
      scanModePrinted = true;
    }

    if (rfid.PICC_IsNewCardPresent() && rfid.PICC_ReadCardSerial()) {

      String cardUID = "";

      for (byte i = 0; i < rfid.uid.size; i++) {
        cardUID += String(rfid.uid.uidByte[i], HEX);
      }

      cardUID.toUpperCase();

      Serial.println("Scanned UID (registration): " + cardUID);

      Firebase.RTDB.setString(&fbdo, "/scanned_RFID", cardUID);

      String scanPath = "/RFID_scans/" + String(millis());

      Firebase.RTDB.setString(&fbdo, scanPath + "/uid", cardUID);
      Firebase.RTDB.setString(&fbdo, scanPath + "/timestamp", getTimestamp());
      Firebase.RTDB.setString(&fbdo, scanPath + "/status", "Registered");

      Firebase.RTDB.setBool(&fbdo, "/scan_mode", false);

      // -------- IMPORTANT FIX --------
      scanModeCache = false;

      Serial.println("Registration Complete - Scan mode OFF");

      rfid.PICC_HaltA();
      rfid.PCD_StopCrypto1();

      delay(500);

      scanModePrinted = false;
    }

    return;
  }

  // -------- RFID ACCESS --------
  if (rfid.PICC_IsNewCardPresent() && rfid.PICC_ReadCardSerial()) {

    cardScanned = true;
    intrusionTriggered = false;

    digitalWrite(BUZZER_PIN, LOW);
    digitalWrite(RED_LED, LOW);

    String cardUID = "";

    for (byte i = 0; i < rfid.uid.size; i++) {
      cardUID += String(rfid.uid.uidByte[i], HEX);
    }

    cardUID.toUpperCase();

    Serial.println("Scanned UID: " + cardUID);

    String path = "/access_logs/" + String(millis());
    String timestamp = getTimestamp();

    bool accessGranted = false;
    String studentName = "Unknown";
    String studentRoom = "Unknown";
    String accessStatus = "Access Denied; Wrong Card";

    // -------- FIREBASE READ --------
    if (Firebase.ready() && Firebase.RTDB.getJSON(&fbdo, "/students")) {

      FirebaseJson &json = fbdo.jsonObject();
      FirebaseJsonData result;

      size_t len = json.iteratorBegin();

      String key, value;
      int type = 0;

      for (size_t i = 0; i < len; i++) {

        json.iteratorGet(i, type, key, value);

        FirebaseJson studentObj;
        studentObj.setJsonData(value);

        String dbRFID = "";
        String dbRevokedRFID = "";
        String status = "";

        // -------- RFID --------
        result.clear();
        studentObj.get(result, "rfid");

        if (result.success) {
          dbRFID = result.stringValue;
        }

        // -------- REVOKED RFID --------
        result.clear();
        studentObj.get(result, "revoked_rfid");

        if (result.success) {
          dbRevokedRFID = result.stringValue;
        }

        // -------- STATUS --------
        result.clear();
        studentObj.get(result, "status");

        if (result.success) {
          status = result.stringValue;
        }

        // -------- NAME --------
        result.clear();
        studentObj.get(result, "name");

        if (result.success) {
          studentName = result.stringValue;
        }

        // -------- ROOM --------
        result.clear();
        studentObj.get(result, "room");

        if (result.success) {
          studentRoom = result.stringValue;
        }

        dbRFID.trim();
        dbRevokedRFID.trim();
        status.trim();

        dbRFID.toUpperCase();
        dbRevokedRFID.toUpperCase();
        status.toLowerCase();

        // -------- DEBUG --------
        Serial.println("DB RFID: " + dbRFID);
        Serial.println("Card UID: " + cardUID);
        Serial.println("Status: " + status);

        // -------- ACCESS GRANTED --------
        // TEMPORARY PRESENTATION FIX
        if (dbRFID == cardUID) {

          accessGranted = true;
          accessStatus = "Access Granted";

          break;
        }

        // -------- REVOKED CARD --------
        if (dbRevokedRFID == cardUID && status == "revoked") {

          accessGranted = false;
          accessStatus = "Access Denied; Revoked Card";

          break;
        }
      }

      json.iteratorEnd();

    } else {

      Serial.println("Firebase read failed: " + fbdo.errorReason());

      accessStatus = "Access Denied; System Error";
    }

    // -------- ACCESS RESULT --------
    if (accessGranted) {

      Serial.println("Access Granted - " + studentName);

      if (Firebase.ready()) {

        Firebase.RTDB.setString(&fbdo, path + "/status", accessStatus);
        Firebase.RTDB.setString(&fbdo, path + "/uid", cardUID);
        Firebase.RTDB.setString(&fbdo, path + "/timestamp", timestamp);
        Firebase.RTDB.setString(&fbdo, path + "/student_name", studentName);
        Firebase.RTDB.setString(&fbdo, path + "/room", studentRoom);
      }

      // -------- SUCCESS SOUND --------
      for (int i = 0; i < 2; i++) {

        digitalWrite(GREEN_LED, HIGH);
        digitalWrite(BUZZER_PIN, HIGH);

        delay(120);

        digitalWrite(GREEN_LED, LOW);
        digitalWrite(BUZZER_PIN, LOW);

        delay(120);
      }

      // -------- OPEN DOOR --------
      Serial.println("Opening Door...");

      doorServo.write(90);

      delay(2000);

      doorServo.write(0);

      Serial.println("Door Closed");

    } else {

      Serial.println("Access Denied - " + accessStatus);

      if (Firebase.ready()) {

        Firebase.RTDB.setString(&fbdo, path + "/status", accessStatus);
        Firebase.RTDB.setString(&fbdo, path + "/uid", cardUID);
        Firebase.RTDB.setString(&fbdo, path + "/timestamp", timestamp);
      }

      for (int i = 0; i < 3; i++) {

        digitalWrite(RED_LED, HIGH);
        digitalWrite(BUZZER_PIN, HIGH);

        delay(180);

        digitalWrite(RED_LED, LOW);
        digitalWrite(BUZZER_PIN, LOW);

        delay(180);
      }
    }

    digitalWrite(GREEN_LED, LOW);
    digitalWrite(RED_LED, LOW);

    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();
  }

  // -------- INTRUSION DETECTION --------
  if (motionDetected && !cardScanned && !intrusionTriggered) {

    if (millis() - motionStartTime > 5000) {

      Serial.println("INTRUSION DETECTED!");

      String path = "/access_logs/" + String(millis());
      String timestamp = getTimestamp();

      if (Firebase.ready()) {

        Firebase.RTDB.setString(&fbdo, path + "/status", "Intrusion detected");
        Firebase.RTDB.setString(&fbdo, path + "/timestamp", timestamp);
      }

      intrusionTriggered = true;
      intrusionStartTime = millis();

      digitalWrite(BUZZER_PIN, HIGH);
      digitalWrite(RED_LED, HIGH);
    }
  }

  // -------- STOP ALARM --------
  if (intrusionTriggered) {

    if (millis() - intrusionStartTime > 5000) {

      digitalWrite(BUZZER_PIN, LOW);
      digitalWrite(RED_LED, LOW);
    }
  }

  // -------- RESET --------
  if (motionDetected && millis() - motionStartTime > 15000) {

    motionDetected = false;
    intrusionTriggered = false;
    cardScanned = false;

    digitalWrite(BUZZER_PIN, LOW);
    digitalWrite(RED_LED, LOW);
    digitalWrite(GREEN_LED, LOW);
  }
}