// #include <ESP8266WiFi.h>        // atau <WiFi.h> untuk ESP32
// #include <ESP8266HTTPClient.h>  // atau <HTTPClient.h> untuk ESP32
// #include <DHT.h>
// #include <ArduinoJson.h>

// // ── Konfigurasi — ganti sesuai environment ───────────────
// const char* WIFI_SSID     = "NamaWiFiAnda";
// const char* WIFI_PASS     = "PasswordWiFi";
// const char* API_URL       = "https://yourdomain.com/api/v1/sensor/dht/data";
// const char* API_KEY       = "nsk_xxxxxxxxxxxxxxxxxxxx";  // dari generate-device-key
// const char* DEVICE_ID     = "ESP-KEBUN-01";              // harus sama dengan yang di DB
// const int   SEND_INTERVAL = 30000;                        // kirim tiap 30 detik

// #define DHTPIN  D4
// #define DHTTYPE DHT22
// DHT dht(DHTPIN, DHTTYPE);

// WiFiClientSecure client;  // HTTPS

// void setup() {
//   Serial.begin(115200);
//   dht.begin();

//   WiFi.begin(WIFI_SSID, WIFI_PASS);
//   Serial.print("Menghubungkan ke WiFi");
//   while (WiFi.status() != WL_CONNECTED) {
//     delay(500); Serial.print(".");
//   }
//   Serial.println("\nTerhubung! IP: " + WiFi.localIP().toString());

//   // Di production gunakan sertifikat CA; ini untuk development
//   client.setInsecure();
// }

// void sendSensorData(float suhu, float kelembaban) {
//   if (WiFi.status() != WL_CONNECTED) return;

//   HTTPClient http;
//   http.begin(client, API_URL);
//   http.addHeader("Content-Type", "application/json");
//   http.addHeader("X-API-Key", API_KEY);

//   // Buat JSON payload
//   StaticJsonDocument<256> doc;
//   doc["device_id"] = DEVICE_ID;
//   JsonObject values = doc.createNestedObject("values");
//   values["suhu"]       = suhu;
//   values["kelembaban"] = kelembaban;

//   String payload;
//   serializeJson(doc, payload);

//   int httpCode = http.POST(payload);
//   Serial.printf("HTTP %d | Response: %s\n", httpCode, http.getString().c_str());
//   http.end();
// }

// void loop() {
//   float suhu       = dht.readTemperature();
//   float kelembaban = dht.readHumidity();

//   if (isnan(suhu) || isnan(kelembaban)) {
//     Serial.println("Gagal baca sensor DHT!");
//   } else {
//     Serial.printf("Suhu: %.1f°C | Kelembaban: %.1f%%\n", suhu, kelembaban);
//     sendSensorData(suhu, kelembaban);
//   }

//   delay(SEND_INTERVAL);
// }