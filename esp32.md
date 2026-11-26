# SmartMMS box: ESP32 firmware

ESP32 DevKit-er jonno code. Prottek compartment-er alada LED ache. Jei somoy medicine khete hobe, **sei compartment-er LED jole ar buzzer baje**. Confirm chaple LED nibhe jay ar website-e "taken" dekhay.

Code duita file-e ache (Arduino IDE te ek folder-e rakhte hobe), ar niche ei file-eo poora code deya ache:

```
firmware/smartmms_box/smartmms_box.ino    <- main code
firmware/smartmms_box/mms_logic.h         <- somoy / tarikh-er hishab (PC-te test kora)
firmware/test_logic.cpp                   <- ei hishab PC-te check korar test
```

> **Shotti kotha:** ami asol ESP32 board-e code chalate pari ni (ei computer-e board nei). Compile (syntax) check ar PC-te simulation korechi, details niche "Ki check kora hoyeche". Prothom bar board-e upload kore ekbar test koro.

## 1. Ki ki lagbe

| Jinis | Koyta | Note |
|---|---|---|
| ESP32 DevKit V1 (30 pin, ESP32-WROOM) | 1 | WROVER hole GPIO 16/17 PSRAM use kore, tai WROOM nao |
| Compartment LED (holud) | 3 ba 4 (max 6) | prottek LED-er shathe 220 ohm resistor |
| Green LED | 1 | "taken" (confirmed) |
| Red LED | 1 | "missed" ar temperature alarm |
| Active buzzer (3.3V/5V) | 1 | |
| Push button | 2 | Confirm, Snooze |
| DS18B20 (optional) | 1 | temperature, 4.7k pull-up |

## 2. Wiring

Shob LED-r **lomba pa (+)** pin-e, chhoto pa (-) resistor diye **GND**-e.

| Ki | ESP32 pin |
|---|---|
| Compartment 1 LED | GPIO 16 |
| Compartment 2 LED | GPIO 17 |
| Compartment 3 LED | GPIO 18 |
| Compartment 4 LED | GPIO 19 |
| Compartment 5 LED (jodi lage) | GPIO 21 |
| Compartment 6 LED (jodi lage) | GPIO 22 |
| Buzzer (+) | GPIO 23 (- GND-e) |
| Confirm button | GPIO 25 ar GND |
| Snooze button | GPIO 26 ar GND |
| Green LED | GPIO 27 |
| Red LED | GPIO 14 |
| DS18B20 data (optional) | GPIO 4 |
| Board-er neel LED | GPIO 2 (nijer theke, offline hole blink kore) |

Button-er ek pa pin-e, onno pa GND-e. Pull-up code-e on kora ache, alada resistor lagbe na.

Pin bodlate chaile `smartmms_box.ino`-r upore `SLOT_LED_PINS`, `PIN_BUZZER` ... line-gulo bodlao.

## 3. Arduino IDE setup (ekbar)

1. Arduino IDE install koro. *File > Preferences > Additional boards manager URLs* e dao: `https://espressif.github.io/arduino-esp32/package_esp32_index.json`
2. *Tools > Board > Boards Manager* theke **esp32 by Espressif Systems** install koro.
3. *Tools > Manage Libraries* theke **ArduinoJson** (Benoit Blanchon) install koro, version **7.x**.
4. Temperature sensor lagle: **OneWire** ar **DallasTemperature** o install koro, tarpor code-e `#define USE_DS18B20 1` koro.
5. `smartmms_box` folder-e `smartmms_box.ino` ar `mms_logic.h` duitoi thakte hobe.
6. *Tools > Board* = **ESP32 Dev Module**. Port select koro. **Upload** chap.

## 4. Prothom setup (prottek box-e ekbar, USB diye, tomar office-e)

Serial Monitor kholo (**115200 baud**, line ending **Newline**). Type koro:

```
wifi MyOfficeWifi myOfficePassword
server https://tomar-website.com
token DEVICE_TOKEN_SETUP_SHEET_THEKE
status
```

- Wi-Fi-r naame space thakle: `wifi "My Office" password`
- `server` = website-er `WEBSITE_ADDRESS` (shesh-e `/` dibe na). Real family-r jonno **https** use koro.
- `token` = `/admin/devices` theke box-er setup sheet-e dekha token (ekbar-i dekhay).
- Box tomar Wi-Fi-te connect hoy, website-e **Online** dekhay, ar compartment LED ekbar jole check hoy.

Tarpor:
1. Website-e family page-e family-r **Home Wi-Fi** name/password dao (`/admin/families/{id}`).
2. Box porer sync-e (1 minute-er moddhe) oi Wi-Fi pay ar nijer flash-e rekhe dey. Serial Monitor-e `status` dile "home Wi-Fi (from the website)" dekhabe.
3. Box family-r basay niye power dile oi Wi-Fi-te connect hoy. Tomar office-e oi Wi-Fi nei, tai office-e ota 20 second try kore tarpor tomar office Wi-Fi-te fire ashe. Eta thik-i ache.

**Shabdhan:** Wi-Fi password **thikmoto** type koro. Box basay giye jodi vul password pay, tar kache tomar office Wi-Fi nei, tai se offline thakbe ar website theke thik korar upay thakbe na. Tokhon USB diye abar `wifi ...` command dite hobe (ba 15 second duto button chepe factory reset kore abar setup).

## 5. Box kivabe kaj kore

| Ki hole | Ki hoy |
|---|---|
| Medicine-er somoy hole | oi medicine-er **compartment-er LED** jole + buzzer-e 5 second por por 2 bar beep |
| Insulin hole | LED **druto blink** kore |
| **Confirm** chaple | joto compartment-er LED jolche shob confirm, LED nibhe, **green LED 5 second**, ek beep. Website-e "taken" |
| **Snooze** chaple | buzzer chup, LED **dhire blink**, `snooze_minutes` por abar alert |
| `missed_after_minutes`-er moddhe kichu na korle | **missed**, **red LED** jole (button chaple bondho, na hole 30 minute) |
| Temperature range-er baire (sensor thakle) | **red LED double blink** |
| Wi-Fi/website na pele | board-er neel LED blink kore. Alert tobuo cholbe, schedule flash-e save |
| Duto button 15 second dhorle | **factory reset** (Wi-Fi, address, token shob muche jay) |
| Website-e **Test box** chaple | LED gulo ekta ekta kore chole + buzzer, 3 second |

Compartment-er number website-er compartment number-er shathe mile. Website-e compartment-er naam (Morning/Noon/Night) shudhu manusher jonno, box number diye kaj kore. Tai **compartment 1 = Morning** dhorle LED 1 ke "Morning" box-er shamne lagao.

Box power gele ba restart hole schedule, unsent event, Wi-Fi shob flash theke ferot ashe. Restart-er por jodi kono medicine-er shomoy chole na jay (missed window-er moddhe), abar alert dey.

## 6. Website-er shathe contract

`POST {server}/api/device/sync`, header `X-Device-Token`. Box pathay: `fw, mac, rssi, ip, uptime, schedule_version, time_valid, device_time, temp_c, temp_alarm, events[]` (event: `uid, schedule_id, type, scheduled_for, occurred_at`, type = `confirmed | snoozed | missed`).

Box pay: `server_time`, `config` (`tz_offset_min, slot_count, snooze_minutes, missed_after_minutes, sync_interval_sec, buzzer_enabled, temp_monitor, temp_min, temp_max`, ar family-r Wi-Fi thakle `wifi_ssid`, `wifi_password`), `schedule_version`, `schedules` (version bodlale), `commands` (`["test"]`), `accepted_uids`.

- Box `accepted_uids`-e je uid ashe shudhu seigulo flash theke mochhe. Network fail hole event pore abar pathay (uid ek, tai website duibar gone na).
- Somoy NTP theke ashe; na pele website-er `server_time` theke set hoy. Somoy thik na hole box alert dey na.
- Box-er local somoy = UTC + `tz_offset_min`. Dhaka = +360.

## 7. Ki check kora hoyeche (ar ki hoyni)

Check hoyeche:
- **Compile (syntax) check:** `g++ -std=gnu++11 -Wall -Wextra` diye, Arduino/ESP32 library-r nokol (stub) ar asol ArduinoJson 7.2.1 diye. Kono error ba warning nei.
- **Somoy/tarikh-er hishab PC-te test:** `g++ -std=c++17 -o /tmp/test_logic firmware/test_logic.cpp && /tmp/test_logic` -> "all checks passed" (tarikh, saptaher din, leap year, Dhaka somoy, "HH:MM", days mask, start/end date).
- **Asol website-er answer diye simulation:** running website theke sync JSON niye box-er code-e dhukiye: config ar 6 ta schedule thikmoto poRe; 07:44-e kichu na, 07:45-e insulin (compartment 2, druto blink), 08:00-e Metformin (compartment 1, steady), **Confirm** dile duto event, kokhono abar alert dey na; Snooze -> dhire blink -> 5 minute por abar alert; 30 minute por **missed** + red; restart-er por abar alert; schedule muche gele dose bad; website-er Wi-Fi pele gucchhiye rakhe, purono-ta fallback.
- Box-er pathano request body **asol server-e pathiye 200 pelam**, uid-gulo `accepted_uids`-e fire ashe.

**Hoyni** (board nei bole): asol ESP32-te upload, asol Wi-Fi/https, buzzer/LED/button hardware, DS18B20, ar multi-core task-er real timing. Prothom upload-er por LED, button, buzzer ekta ekta kore dekhe nao, ar Serial Monitor-e log dekho (`[dose] due`, `[sync] ...`, `[wifi] ...`).

## 8. Jeta jene rakho

- **Firmware dev-er kaj ei code-e-i:** website `config.wifi_ssid` / `config.wifi_password` pathay, code ta nei. Purono Wi-Fi fallback hishabe rakhe.
- **https:** `ROOT_CA` khali thakle box je kono certificate mene ney (kaj kore, kintu beyabohar-e token churi hote pare). Production-e tomar website-er root certificate PEM ta `ROOT_CA`-te boshao.
- **Ek medicine, ek compartment:** website-e medicine-er compartment ek-i, tai sokal-rat duibar khaoa medicine duibar add korte hobe (duita alada compartment-e). Box-e eta thik-i kaj kore.
- **Compartment LED rong:** website-er guide-e holud likha, tai holud LED nao. Green ar red alada, shob compartment-er shared.
- Max 6 compartment, 40 ta dose time, 40 ta unsent event, 12 ta ek shathe alert.

## 9. Poora code

### `smartmms_box.ino`

```cpp
/*
  SmartMMS medicine box - ESP32 DevKit firmware

  What it does
    - Joins the family's home Wi-Fi (the website sends the name and password).
    - Talks to the website: POST /api/device/sync every sync_interval_sec seconds.
    - When a dose is due, the LED of that dose's compartment lights up and the buzzer beeps.
        Confirm button : "I took it"   -> all lit compartments are confirmed
        Snooze button  : "remind me later"
        Not confirmed in time -> reported as missed
    - Keeps working when the Wi-Fi is down: schedules and unsent events are kept in flash.

  Libraries (Arduino IDE -> Library manager): "ArduinoJson" by Benoit Blanchon, version 7.x
  Board: "ESP32 Dev Module" (esp32 by Espressif, core 2.0.x or 3.x). Serial monitor: 115200 baud.

  First setup of one box (once, with a USB cable):
    open the Serial monitor, line ending "Newline", and type
      wifi MyOfficeWifi myOfficePassword
      server https://your-website.com
      token THE_DEVICE_TOKEN_FROM_THE_SETUP_SHEET
      status
    The box then connects, shows Online on the website and receives the family's home Wi-Fi by itself.
*/

#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <ArduinoJson.h>
#include <time.h>
#include <sys/time.h>

#include "mms_logic.h"

// =====================================================================================
//  Settings you may change
// =====================================================================================

#define FW_VERSION "1.0.0"

// Pins (ESP32 DevKit V1, 30 pins, ESP32-WROOM module). Every LED needs a 220 ohm resistor to GND.
const uint8_t SLOT_LED_PINS[] = {16, 17, 18, 19, 21, 22};  // compartment 1..6 (yellow LEDs)
const uint8_t MAX_SLOTS = sizeof(SLOT_LED_PINS);
const uint8_t PIN_BUZZER = 23;        // active buzzer, + side to the pin
const uint8_t PIN_CONFIRM = 25;       // button to GND
const uint8_t PIN_SNOOZE = 26;        // button to GND
const uint8_t PIN_LED_GREEN = 27;     // confirmed
const uint8_t PIN_LED_RED = 14;       // missed / temperature alarm
const uint8_t PIN_LED_STATUS = 2;     // the blue LED on the board: blinks while offline

// Optional temperature sensor (DS18B20 with a 4.7k pull-up to 3.3V). Set to 1 and install the
// libraries "OneWire" and "DallasTemperature". 0 = no sensor.
#define USE_DS18B20 0
const uint8_t PIN_TEMP = 4;

// https: leave ROOT_CA empty to accept any certificate (works, but a man in the middle could read the
// device token). For a production box paste the PEM of your website's root certificate here.
const char* const ROOT_CA = "";

const uint32_t WIFI_ATTEMPT_MS = 20000;   // wait this long for one Wi-Fi to connect before trying the next
const uint32_t HTTP_TIMEOUT_MS = 10000;
const uint32_t FACTORY_RESET_HOLD_MS = 15000;  // hold both buttons this long
const uint32_t GREEN_MS = 5000;
const uint32_t RED_MISSED_MS = 30UL * 60UL * 1000UL;
const uint32_t MISSED_GRACE_MIN = 0;      // the website adds its own 5 minutes before it sweeps

// =====================================================================================
//  Data
// =====================================================================================

struct Config {
  int16_t tzMin = 360;          // minutes east of UTC (Dhaka = +360)
  uint8_t slotCount = 4;
  uint16_t snoozeMin = 5;
  uint16_t missedMin = 60;
  uint16_t syncSec = 60;
  bool buzzer = true;
  bool tempMonitor = false;
  float tempMin = 2.0f;
  float tempMax = 8.0f;
};

struct Sched {
  uint32_t id = 0;
  char name[24] = "";
  char dose[20] = "";
  uint8_t insulin = 0;
  uint8_t slot = 0;             // 0 = no compartment
  uint8_t days = 127;           // bit0 = Sunday ... bit6 = Saturday
  uint16_t minute = 0;          // minutes after local midnight
  char start[11] = "";
  char end[11] = "";
};

enum EventType : uint8_t { EV_CONFIRMED = 0, EV_SNOOZED = 1, EV_MISSED = 2 };

struct Event {
  char uid[24] = "";
  uint32_t schedId = 0;
  uint8_t type = 0;
  uint32_t scheduledFor = 0;
  uint32_t occurredAt = 0;
};

struct Handled {                // a dose that is finished (confirmed or missed): never alert for it again
  uint32_t schedId = 0;
  uint32_t scheduledFor = 0;
};

enum DoseState : uint8_t { DOSE_ALERT = 0, DOSE_SNOOZED = 1 };

struct Active {                 // a dose that is due now
  bool used = false;
  uint32_t schedId = 0;
  uint8_t slot = 0;
  uint8_t insulin = 0;
  uint32_t scheduledFor = 0;
  uint8_t state = DOSE_ALERT;
  uint32_t snoozeUntil = 0;     // UTC seconds
  char name[24] = "";
};

const uint8_t MAX_SCHED = 40;
const uint8_t MAX_EVENTS = 40;
const uint8_t MAX_HANDLED = 24;
const uint8_t MAX_ACTIVE = 12;

// Shared between the sync task (core 0) and the main loop (core 1). Always take the lock first.
SemaphoreHandle_t gLock;
Config gCfg;
Sched gSched[MAX_SCHED];
uint8_t gSchedCount = 0;
int32_t gSchedVersion = 0;
Event gEvents[MAX_EVENTS];
uint8_t gEventCount = 0;
char gPendingSsid[33] = "";     // a new Wi-Fi sent by the website, waiting for the main loop to try it
char gPendingPass[65] = "";
bool gHavePendingWifi = false;
bool gTestRequested = false;
volatile bool gSyncNow = false;
volatile bool gSchedulesChanged = false;
volatile uint32_t gLastSyncOkMs = 0;
volatile bool gEverSynced = false;

// Main loop only.
Active gActive[MAX_ACTIVE];
Handled gHandled[MAX_HANDLED];
uint8_t gHandledNext = 0;
Preferences prefs;

String gServer, gToken;
uint32_t gEventCounter = 0;
String gMacShort;

bool gTimeValid = false;
uint32_t gGreenUntilMs = 0;
uint32_t gRedUntilMs = 0;
bool gTempAlarm = false;
float gTempC = NAN;
uint32_t gTestUntilMs = 0;
uint32_t gAlertStartMs = 0;
uint32_t gConfirmBeepUntilMs = 0;

// =====================================================================================
//  Small helpers
// =====================================================================================

static inline void dataLock() { xSemaphoreTake(gLock, portMAX_DELAY); }
static inline void dataUnlock() { xSemaphoreGive(gLock); }

static int64_t nowUtc() { return (int64_t)time(nullptr); }

static bool clockLooksValid() { return nowUtc() > 1700000000LL; }  // after Nov 2023

static void copyStr(char* to, size_t size, const char* from) {
  if (from == nullptr) from = "";
  strncpy(to, from, size - 1);
  to[size - 1] = '\0';
}

static String trimmed(const String& in) {
  String s = in;
  s.trim();
  return s;
}

static String stripSlash(String url) {
  url.trim();
  while (url.endsWith("/")) url.remove(url.length() - 1);
  return url;
}

// =====================================================================================
//  Saving to flash
// =====================================================================================

static void saveConfig() { prefs.putBytes("cfg", &gCfg, sizeof(gCfg)); }
static void saveSchedules() {
  prefs.putBytes("sched", gSched, sizeof(Sched) * gSchedCount);
  prefs.putUChar("schedn", gSchedCount);
  prefs.putInt("ver", gSchedVersion);
}
static void saveEvents() {
  prefs.putBytes("events", gEvents, sizeof(Event) * gEventCount);
  prefs.putUChar("eventn", gEventCount);
  prefs.putUInt("evctr", gEventCounter);
}
static void saveHandled() {
  prefs.putBytes("done", gHandled, sizeof(gHandled));
  prefs.putUChar("donen", gHandledNext);
}

static void loadCreds();

static void loadAll() {
  prefs.begin("mms", false);
  loadCreds();
  gServer = prefs.getString("server", "");
  gToken = prefs.getString("token", "");
  gEventCounter = prefs.getUInt("evctr", 0);

  if (prefs.getBytesLength("cfg") == sizeof(gCfg)) prefs.getBytes("cfg", &gCfg, sizeof(gCfg));

  uint8_t n = prefs.getUChar("schedn", 0);
  if (n <= MAX_SCHED && prefs.getBytesLength("sched") == sizeof(Sched) * n && n > 0) {
    prefs.getBytes("sched", gSched, sizeof(Sched) * n);
    gSchedCount = n;
  }
  gSchedVersion = prefs.getInt("ver", 0);

  n = prefs.getUChar("eventn", 0);
  if (n <= MAX_EVENTS && prefs.getBytesLength("events") == sizeof(Event) * n && n > 0) {
    prefs.getBytes("events", gEvents, sizeof(Event) * n);
    gEventCount = n;
  }

  if (prefs.getBytesLength("done") == sizeof(gHandled)) {
    prefs.getBytes("done", gHandled, sizeof(gHandled));
    gHandledNext = prefs.getUChar("donen", 0) % MAX_HANDLED;
  }
}

// =====================================================================================
//  Events (what happened on the box, sent to the website at the next sync)
// =====================================================================================

static void queueEvent(uint8_t type, uint32_t schedId, uint32_t scheduledFor) {
  dataLock();
  if (gEventCount >= MAX_EVENTS) {  // flash is small: forget the oldest
    memmove(&gEvents[0], &gEvents[1], sizeof(Event) * (MAX_EVENTS - 1));
    gEventCount = MAX_EVENTS - 1;
  }
  Event& e = gEvents[gEventCount++];
  gEventCounter++;
  snprintf(e.uid, sizeof(e.uid), "%s-%lu", gMacShort.c_str(), (unsigned long)gEventCounter);
  e.schedId = schedId;
  e.type = type;
  e.scheduledFor = scheduledFor;
  e.occurredAt = (uint32_t)nowUtc();
  saveEvents();
  dataUnlock();
  gSyncNow = true;
}

static bool isHandled(uint32_t schedId, uint32_t scheduledFor) {
  for (uint8_t i = 0; i < MAX_HANDLED; i++) {
    if (gHandled[i].schedId == schedId && gHandled[i].scheduledFor == scheduledFor) return true;
  }
  return false;
}

static void markHandled(uint32_t schedId, uint32_t scheduledFor) {
  gHandled[gHandledNext].schedId = schedId;
  gHandled[gHandledNext].scheduledFor = scheduledFor;
  gHandledNext = (gHandledNext + 1) % MAX_HANDLED;
  saveHandled();
}

// =====================================================================================
//  Doses that are due now
// =====================================================================================

static int findActive(uint32_t schedId, uint32_t scheduledFor) {
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    if (gActive[i].used && gActive[i].schedId == schedId && gActive[i].scheduledFor == scheduledFor) return i;
  }
  return -1;
}

static void addActive(const Sched& s, uint32_t scheduledFor) {
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    if (!gActive[i].used) {
      Active& a = gActive[i];
      a.used = true;
      a.schedId = s.id;
      a.slot = s.slot;
      a.insulin = s.insulin;
      a.scheduledFor = scheduledFor;
      a.state = DOSE_ALERT;
      a.snoozeUntil = 0;
      copyStr(a.name, sizeof(a.name), s.name);
      gAlertStartMs = millis();
      Serial.printf("[dose] due: %s (compartment %u)\n", s.name, s.slot);
      return;
    }
  }
}

static bool anyAlerting() {
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    if (gActive[i].used && gActive[i].state == DOSE_ALERT) return true;
  }
  return false;
}

static bool anyActive() {
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    if (gActive[i].used) return true;
  }
  return false;
}

// Look at the schedules and decide which doses are due now. Runs every second.
static void checkDue(const Config& cfg) {
  if (!gTimeValid) return;

  int64_t now = nowUtc();
  int64_t today = mms::localDayNumber(now, cfg.tzMin);

  dataLock();
  Sched list[MAX_SCHED];
  uint8_t count = gSchedCount;
  memcpy(list, gSched, sizeof(Sched) * count);
  dataUnlock();

  for (uint8_t i = 0; i < count; i++) {
    const Sched& s = list[i];

    // Today and yesterday: a dose at 23:50 is still open at 00:10.
    for (int back = 0; back <= 1; back++) {
      int64_t day = today - back;
      if (!mms::runsOnDay(s.days, s.start, s.end, day)) continue;

      int64_t due = mms::scheduledUtc(day, s.minute, cfg.tzMin);
      int64_t closes = due + (int64_t)(cfg.missedMin + MISSED_GRACE_MIN) * 60;

      if (now < due || now >= closes) continue;

      uint32_t due32 = (uint32_t)due;
      if (isHandled(s.id, due32) || findActive(s.id, due32) >= 0) continue;

      addActive(s, due32);
    }
  }

  // Doses nobody confirmed in time are reported as missed.
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    Active& a = gActive[i];
    if (!a.used) continue;

    if (now >= (int64_t)a.scheduledFor + (int64_t)(cfg.missedMin + MISSED_GRACE_MIN) * 60) {
      Serial.printf("[dose] missed: %s\n", a.name);
      queueEvent(EV_MISSED, a.schedId, a.scheduledFor);
      markHandled(a.schedId, a.scheduledFor);
      a.used = false;
      gRedUntilMs = millis() + RED_MISSED_MS;
      continue;
    }

    if (a.state == DOSE_SNOOZED && now >= (int64_t)a.snoozeUntil) {
      a.state = DOSE_ALERT;
      gAlertStartMs = millis();
    }
  }
}

static void onConfirm() {
  bool any = false;

  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    Active& a = gActive[i];
    if (!a.used) continue;

    Serial.printf("[dose] confirmed: %s\n", a.name);
    queueEvent(EV_CONFIRMED, a.schedId, a.scheduledFor);
    markHandled(a.schedId, a.scheduledFor);
    a.used = false;
    any = true;
  }

  gRedUntilMs = 0;  // pressing a button clears the red "missed" light

  if (any) {
    gGreenUntilMs = millis() + GREEN_MS;
    gConfirmBeepUntilMs = millis() + 300;
  }
}

static void onSnooze(const Config& cfg) {
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    Active& a = gActive[i];
    if (!a.used || a.state != DOSE_ALERT) continue;

    Serial.printf("[dose] snoozed: %s\n", a.name);
    queueEvent(EV_SNOOZED, a.schedId, a.scheduledFor);
    a.state = DOSE_SNOOZED;
    a.snoozeUntil = (uint32_t)(nowUtc() + (int64_t)cfg.snoozeMin * 60);
  }

  gRedUntilMs = 0;
}

// The website sent a new list: forget doses that no longer exist.
static void dropVanishedDoses() {
  dataLock();
  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    if (!gActive[i].used) continue;
    bool found = false;
    for (uint8_t j = 0; j < gSchedCount; j++) {
      if (gSched[j].id == gActive[i].schedId) {
        found = true;
        break;
      }
    }
    if (!found) gActive[i].used = false;
  }
  dataUnlock();
}

// =====================================================================================
//  Lights and buzzer
// =====================================================================================

static bool slotWanted(uint8_t slot, uint32_t ms, bool* steadyOut) {
  *steadyOut = true;
  bool lit = false;

  for (uint8_t i = 0; i < MAX_ACTIVE; i++) {
    const Active& a = gActive[i];
    if (!a.used || a.slot != slot) continue;

    if (a.state == DOSE_ALERT) {
      if (a.insulin) return (ms / 150) % 2 == 0;  // insulin: blinks fast
      lit = true;                                  // normal: steady
    } else {
      if ((ms / 500) % 2 == 0) lit = true;         // snoozed: slow blink
      *steadyOut = false;
    }
  }
  return lit;
}

static void renderOutputs(const Config& cfg) {
  uint32_t ms = millis();
  bool testing = (int32_t)(gTestUntilMs - ms) > 0;

  // Compartment lights
  for (uint8_t slot = 1; slot <= MAX_SLOTS; slot++) {
    bool on = false;

    if (slot <= cfg.slotCount) {
      if (testing) {
        on = ((ms / 250) % cfg.slotCount) == (uint32_t)(slot - 1);  // a light that runs along the row
      } else {
        bool steady;
        on = slotWanted(slot, ms, &steady);
      }
    }
    digitalWrite(SLOT_LED_PINS[slot - 1], on ? HIGH : LOW);
  }

  // Green: confirmed
  digitalWrite(PIN_LED_GREEN, (int32_t)(gGreenUntilMs - ms) > 0 ? HIGH : LOW);

  // Red: temperature out of range = double blink, otherwise missed = steady
  bool red = false;
  if (cfg.tempMonitor && gTempAlarm) {
    uint32_t phase = ms % 1150;
    red = phase < 150 || (phase >= 300 && phase < 450);
  } else if ((int32_t)(gRedUntilMs - ms) > 0) {
    red = true;
  }
  digitalWrite(PIN_LED_RED, red ? HIGH : LOW);

  // Blue board LED: blinks while the box is not online
  bool online = WiFi.status() == WL_CONNECTED && gEverSynced && (ms - gLastSyncOkMs) < (uint32_t)(cfg.syncSec * 3000UL);
  digitalWrite(PIN_LED_STATUS, online ? LOW : ((ms / 500) % 2 == 0 ? HIGH : LOW));

  // Buzzer
  bool beep = false;
  if (testing) {
    beep = (ms / 120) % 2 == 0;
  } else if ((int32_t)(gConfirmBeepUntilMs - ms) > 0) {
    beep = true;
  } else if (cfg.buzzer && anyAlerting()) {
    uint32_t phase = (ms - gAlertStartMs) % 5000;  // two short beeps every 5 seconds
    beep = phase < 150 || (phase >= 300 && phase < 450);
  }
  digitalWrite(PIN_BUZZER, beep ? HIGH : LOW);
}

// =====================================================================================
//  Buttons
// =====================================================================================

struct Button {
  uint8_t pin;
  bool stable;              // true = pressed
  bool lastRaw;
  uint32_t changedMs;
  explicit Button(uint8_t p) : pin(p), stable(false), lastRaw(false), changedMs(0) {}
};

Button gConfirmBtn(PIN_CONFIRM);
Button gSnoozeBtn(PIN_SNOOZE);

// Returns true once, when the button goes down (after 40 ms of debounce).
static bool pressed(Button& b) {
  bool raw = digitalRead(b.pin) == LOW;
  uint32_t ms = millis();

  if (raw != b.lastRaw) {
    b.lastRaw = raw;
    b.changedMs = ms;
  }
  if (ms - b.changedMs > 40 && raw != b.stable) {
    b.stable = raw;
    return raw;
  }
  return false;
}

static void factoryReset() {
  Serial.println("[reset] forgetting everything");
  for (int i = 0; i < 6; i++) {
    digitalWrite(PIN_LED_RED, i % 2);
    digitalWrite(PIN_BUZZER, i % 2);
    delay(150);
  }
  prefs.clear();
  delay(200);
  ESP.restart();
}

static uint32_t gBothDownSince = 0;

static void handleButtons(const Config& cfg) {
  bool c = pressed(gConfirmBtn);
  bool s = pressed(gSnoozeBtn);

  if (c) onConfirm();
  if (s) onSnooze(cfg);

  // Hold both buttons for 15 seconds: factory reset (forgets Wi-Fi, website address and token).
  if (gConfirmBtn.stable && gSnoozeBtn.stable) {
    if (gBothDownSince == 0) gBothDownSince = millis();
    if (millis() - gBothDownSince > FACTORY_RESET_HOLD_MS) factoryReset();
  } else {
    gBothDownSince = 0;
  }
}

// =====================================================================================
//  Wi-Fi (non-blocking: lights and buttons keep working while it connects)
//
//  The box knows up to three Wi-Fi networks and tries them one after the other:
//    0  the family's home Wi-Fi, sent by the website
//    1  the home Wi-Fi it had before (if the family changed it)
//    2  the Wi-Fi typed over USB (the company's own, used for the first start)
//  At the company only network 2 is in range, so the box falls back to it. At home network 0 works.
// =====================================================================================

struct Cred {
  String ssid;
  String pass;
};

Cred gCred[3];
uint8_t gRot = 0;                   // which network is being tried
bool gWifiTrying = false;
uint32_t gWifiStartedMs = 0;
uint32_t gWifiLostMs = 0;
bool gNtpStarted = false;

static void saveCreds() {
  for (uint8_t i = 0; i < 3; i++) {
    prefs.putString(("ws" + String(i)).c_str(), gCred[i].ssid);
    prefs.putString(("wp" + String(i)).c_str(), gCred[i].pass);
  }
}

static void loadCreds() {
  for (uint8_t i = 0; i < 3; i++) {
    gCred[i].ssid = prefs.getString(("ws" + String(i)).c_str(), "");
    gCred[i].pass = prefs.getString(("wp" + String(i)).c_str(), "");
  }
}

static bool anyCred() {
  for (uint8_t i = 0; i < 3; i++) {
    if (gCred[i].ssid.length() > 0) return true;
  }
  return false;
}

// The next network in the list that has a name, starting after "from".
static int8_t nextCred(int8_t from) {
  for (uint8_t step = 1; step <= 3; step++) {
    uint8_t i = (uint8_t)((from + step) % 3);
    if (gCred[i].ssid.length() > 0) return (int8_t)i;
  }
  return -1;
}

static void beginWifi(uint8_t index) {
  Serial.printf("[wifi] connecting to \"%s\"\n", gCred[index].ssid.c_str());
  WiFi.disconnect(false);
  WiFi.mode(WIFI_STA);
  WiFi.begin(gCred[index].ssid.c_str(), gCred[index].pass.c_str());
  gRot = index;
  gWifiTrying = true;
  gWifiStartedMs = millis();
}

static void startNtp() {
  if (gNtpStarted) return;
  configTime(0, 0, "pool.ntp.org", "time.google.com", "time.cloudflare.com");  // UTC, the box adds tz_offset_min itself
  gNtpStarted = true;
}

static const char* currentWifiName() {
  return gCred[gRot].ssid.length() ? gCred[gRot].ssid.c_str() : "(none)";
}

// The website sent the family's home Wi-Fi.
static void takeHomeWifi(const String& ssid, const String& pass) {
  if (ssid == gCred[0].ssid && pass == gCred[0].pass) return;  // nothing new

  Serial.printf("[wifi] the website sent the home Wi-Fi \"%s\"\n", ssid.c_str());

  // Keep the old home Wi-Fi as number 1, so a wrong new password does not lose the box while the old one still works.
  if (gCred[0].ssid.length() > 0 && gCred[0].ssid != gCred[2].ssid) gCred[1] = gCred[0];
  gCred[0].ssid = ssid;
  gCred[0].pass = pass;
  saveCreds();

  // Try it now.
  gWifiTrying = false;
  gWifiLostMs = millis() - 3000;
  gRot = 0;
  WiFi.disconnect(false);
}

static void wifiTick() {
  uint32_t ms = millis();

  dataLock();
  bool havePending = gHavePendingWifi;
  String pendSsid = String(gPendingSsid);
  String pendPass = String(gPendingPass);
  gHavePendingWifi = false;
  dataUnlock();

  if (havePending) takeHomeWifi(pendSsid, pendPass);

  if (WiFi.status() == WL_CONNECTED) {
    gWifiTrying = false;
    gWifiLostMs = 0;
    startNtp();
    return;
  }

  if (!anyCred()) return;

  if (gWifiLostMs == 0) gWifiLostMs = ms;

  if (!gWifiTrying) {
    if (ms - gWifiLostMs > 3000) {
      int8_t first = gCred[gRot].ssid.length() > 0 ? (int8_t)gRot : nextCred((int8_t)gRot);
      if (first >= 0) beginWifi((uint8_t)first);
    }
  } else if (ms - gWifiStartedMs > WIFI_ATTEMPT_MS) {
    // This one did not connect: try the next one.
    int8_t next = nextCred((int8_t)gRot);
    Serial.printf("[wifi] \"%s\" did not connect\n", currentWifiName());
    if (next >= 0) beginWifi((uint8_t)next);
    else gWifiTrying = false;
  }
}

// =====================================================================================
//  Talking to the website
// =====================================================================================

static void applyConfig(JsonObjectConst c) {
  Config n = gCfg;

  if (c["tz_offset_min"].is<int>()) n.tzMin = c["tz_offset_min"].as<int>();
  if (c["slot_count"].is<int>()) n.slotCount = constrain(c["slot_count"].as<int>(), 1, (int)MAX_SLOTS);
  if (c["snooze_minutes"].is<int>()) n.snoozeMin = constrain(c["snooze_minutes"].as<int>(), 1, 60);
  if (c["missed_after_minutes"].is<int>()) n.missedMin = constrain(c["missed_after_minutes"].as<int>(), 1, 600);
  if (c["sync_interval_sec"].is<int>()) n.syncSec = constrain(c["sync_interval_sec"].as<int>(), 15, 900);
  if (c["buzzer_enabled"].is<bool>()) n.buzzer = c["buzzer_enabled"].as<bool>();
  if (c["temp_monitor"].is<bool>()) n.tempMonitor = c["temp_monitor"].as<bool>();
  if (c["temp_min"].is<float>()) n.tempMin = c["temp_min"].as<float>();
  if (c["temp_max"].is<float>()) n.tempMax = c["temp_max"].as<float>();

  if (memcmp(&n, &gCfg, sizeof(Config)) != 0) {
    gCfg = n;
    saveConfig();
    Serial.println("[sync] settings changed");
  }

  // The family's home Wi-Fi, when the company has set one.
  if (c["wifi_ssid"].is<const char*>()) {
    const char* ssid = c["wifi_ssid"].as<const char*>();
    const char* pass = c["wifi_password"].is<const char*>() ? c["wifi_password"].as<const char*>() : "";
    if (ssid != nullptr && ssid[0] != '\0') {
      copyStr(gPendingSsid, sizeof(gPendingSsid), ssid);
      copyStr(gPendingPass, sizeof(gPendingPass), pass);
      gHavePendingWifi = true;
    }
  }
}

static void applySchedules(JsonArrayConst arr) {
  Sched fresh[MAX_SCHED];
  uint8_t n = 0;

  for (JsonObjectConst o : arr) {
    if (n >= MAX_SCHED) break;
    Sched& s = fresh[n];
    uint16_t minute;

    if (!mms::parseHm(o["time"] | "", minute)) continue;

    s.id = o["id"] | 0;
    copyStr(s.name, sizeof(s.name), o["name"] | "");
    copyStr(s.dose, sizeof(s.dose), o["dose"] | "");
    s.insulin = strcmp(o["kind"] | "oral", "insulin") == 0 ? 1 : 0;
    s.slot = (uint8_t)constrain((int)(o["slot"] | 0), 0, (int)MAX_SLOTS);
    s.days = (uint8_t)((int)(o["days"] | 127) & 127);
    s.minute = minute;
    copyStr(s.start, sizeof(s.start), o["start"] | "");
    copyStr(s.end, sizeof(s.end), o["end"] | "");
    n++;
  }

  memcpy(gSched, fresh, sizeof(Sched) * n);
  gSchedCount = n;
  Serial.printf("[sync] %u dose times received\n", n);
}

static bool doSync() {
  String server, token;
  dataLock();
  server = gServer;
  token = gToken;
  dataUnlock();

  if (server.length() == 0 || token.length() == 0) return false;
  if (WiFi.status() != WL_CONNECTED) return false;

  // Build the request (events are copied under the lock, the network call happens outside it).
  Event sending[MAX_EVENTS];
  uint8_t sendCount;
  int32_t version;
  Config cfg;

  dataLock();
  sendCount = gEventCount;
  memcpy(sending, gEvents, sizeof(Event) * sendCount);
  version = gSchedVersion;
  cfg = gCfg;
  dataUnlock();

  // These two strings must stay alive until the request is written out below.
  String macText = WiFi.macAddress();
  String ipText = WiFi.localIP().toString();

  JsonDocument req;
  req["fw"] = FW_VERSION;
  req["mac"] = macText.c_str();
  req["rssi"] = WiFi.RSSI();
  req["ip"] = ipText.c_str();
  req["uptime"] = (uint32_t)(millis() / 1000);
  req["schedule_version"] = version;
  req["time_valid"] = gTimeValid;
  if (gTimeValid) req["device_time"] = (uint32_t)nowUtc();
  if (!isnan(gTempC)) {
    req["temp_c"] = gTempC;
    req["temp_alarm"] = gTempAlarm;
  }

  JsonArray events = req["events"].to<JsonArray>();
  for (uint8_t i = 0; i < sendCount; i++) {
    JsonObject e = events.add<JsonObject>();
    e["uid"] = sending[i].uid;
    e["schedule_id"] = sending[i].schedId;
    e["type"] = sending[i].type == EV_CONFIRMED ? "confirmed" : sending[i].type == EV_SNOOZED ? "snoozed" : "missed";
    e["scheduled_for"] = sending[i].scheduledFor;
    e["occurred_at"] = sending[i].occurredAt;
  }

  String body;
  serializeJson(req, body);

  String url = server + "/api/device/sync";
  bool https = url.startsWith("https://");

  WiFiClientSecure secure;
  WiFiClient plain;
  HTTPClient http;

  if (https) {
    if (ROOT_CA[0] != '\0') secure.setCACert(ROOT_CA);
    else secure.setInsecure();
    http.begin(secure, url);
  } else {
    http.begin(plain, url);
  }

  http.setTimeout(HTTP_TIMEOUT_MS);
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.addHeader("X-Device-Token", token);

  int code = http.POST(body);

  if (code != 200) {
    Serial.printf("[sync] failed: HTTP %d %s\n", code, code == 401 ? "(wrong device token)" : code == 403 ? "(family is switched off)" : "");
    http.end();
    return false;
  }

  String payload = http.getString();
  http.end();

  JsonDocument res;
  DeserializationError err = deserializeJson(res, payload);
  if (err) {
    Serial.printf("[sync] bad answer: %s\n", err.c_str());
    return false;
  }

  // The clock: take the website's time if the box has no time of its own yet.
  if (!gTimeValid && res["server_time"].is<uint32_t>()) {
    struct timeval tv = {(time_t)res["server_time"].as<uint32_t>(), 0};
    settimeofday(&tv, nullptr);
    Serial.println("[time] set from the website");
  }

  dataLock();

  if (res["config"].is<JsonObject>()) applyConfig(res["config"].as<JsonObjectConst>());

  // The website only sends the list when it changed.
  if (res["schedules"].is<JsonArray>()) {
    applySchedules(res["schedules"].as<JsonArrayConst>());
  }
  if (res["schedule_version"].is<int>()) {
    int32_t newVersion = res["schedule_version"].as<int32_t>();
    if (res["schedules"].is<JsonArray>() || newVersion == gSchedVersion) {
      gSchedVersion = newVersion;
      saveSchedules();
    }
  }

  // Forget the events the website confirmed it has.
  if (res["accepted_uids"].is<JsonArray>()) {
    uint8_t kept = 0;
    for (uint8_t i = 0; i < gEventCount; i++) {
      bool accepted = false;
      for (JsonVariantConst u : res["accepted_uids"].as<JsonArrayConst>()) {
        if (strcmp(u.as<const char*>() ? u.as<const char*>() : "", gEvents[i].uid) == 0) {
          accepted = true;
          break;
        }
      }
      if (!accepted) gEvents[kept++] = gEvents[i];
    }
    gEventCount = kept;
    saveEvents();
  }

  // Commands from the website (the "Test box" button).
  if (res["commands"].is<JsonArray>()) {
    for (JsonVariantConst c : res["commands"].as<JsonArrayConst>()) {
      if (strcmp(c.as<const char*>() ? c.as<const char*>() : "", "test") == 0) gTestRequested = true;
    }
  }

  dataUnlock();

  gSchedulesChanged = true;  // the main loop then drops doses that no longer exist
  gLastSyncOkMs = millis();
  gEverSynced = true;
  return true;
}

// Runs on core 0 so a slow network never delays the lights or the buttons.
static void syncTask(void*) {
  uint32_t lastMs = 0;
  bool first = true;

  for (;;) {
    Config cfg;
    dataLock();
    cfg = gCfg;
    dataUnlock();

    uint32_t ms = millis();
    bool due = first || gSyncNow || (ms - lastMs) >= (uint32_t)cfg.syncSec * 1000UL;

    if (due && WiFi.status() == WL_CONNECTED) {
      gSyncNow = false;
      first = false;
      lastMs = ms;

      if (!doSync()) {
        lastMs = ms - (uint32_t)cfg.syncSec * 1000UL + 15000UL;  // try again in 15 seconds
      }
    }

    vTaskDelay(pdMS_TO_TICKS(250));
  }
}

// =====================================================================================
//  Temperature (optional)
// =====================================================================================

#if USE_DS18B20
#include <OneWire.h>
#include <DallasTemperature.h>
OneWire oneWire(PIN_TEMP);
DallasTemperature sensors(&oneWire);
#endif

static void readTemperature(const Config& cfg) {
#if USE_DS18B20
  static uint32_t gLastTempMs = 0;
  if (millis() - gLastTempMs < 10000 && gLastTempMs != 0) return;
  gLastTempMs = millis();
  sensors.requestTemperatures();
  float t = sensors.getTempCByIndex(0);
  if (t > -100.0f && t < 120.0f) {
    gTempC = t;
    gTempAlarm = t < cfg.tempMin || t > cfg.tempMax;
  }
#else
  (void)cfg;
#endif
}

// =====================================================================================
//  USB console (first setup)
// =====================================================================================

static String nextWord(String& line) {
  line.trim();
  String word;

  if (line.startsWith("\"")) {  // "name with spaces"
    int end = line.indexOf('"', 1);
    if (end < 0) end = line.length();
    word = line.substring(1, end);
    line = line.substring(min((int)line.length(), end + 1));
  } else {
    int sp = line.indexOf(' ');
    if (sp < 0) sp = line.length();
    word = line.substring(0, sp);
    line = line.substring(sp);
  }
  line.trim();
  return word;
}

static void printStatus() {
  Serial.println("---------------- SmartMMS box ----------------");
  Serial.printf("firmware : %s   mac: %s\n", FW_VERSION, WiFi.macAddress().c_str());
  Serial.printf("server   : %s\n", gServer.length() ? gServer.c_str() : "(not set)  -> server https://your-website.com");
  Serial.printf("token    : %s\n", gToken.length() ? "set" : "(not set)  -> token THE_TOKEN");
  Serial.printf("wifi     : %s\n", WiFi.status() == WL_CONNECTED ? ("connected to " + WiFi.SSID()).c_str() : "not connected");
  Serial.printf("  home Wi-Fi (from the website) : %s\n", gCred[0].ssid.length() ? gCred[0].ssid.c_str() : "(not received yet)");
  Serial.printf("  previous home Wi-Fi           : %s\n", gCred[1].ssid.length() ? gCred[1].ssid.c_str() : "(none)");
  Serial.printf("  Wi-Fi typed over USB          : %s\n", gCred[2].ssid.length() ? gCred[2].ssid.c_str() : "(none)");
  Serial.printf("clock    : %s\n", gTimeValid ? "ok" : "not set yet");
  Serial.printf("synced   : %s\n", gEverSynced ? "yes" : "not yet");
  dataLock();
  Serial.printf("settings : %u compartments, snooze %u min, missed after %u min, sync every %u s, timezone %+d min\n",
                gCfg.slotCount, gCfg.snoozeMin, gCfg.missedMin, gCfg.syncSec, gCfg.tzMin);
  Serial.printf("doses    : %u times saved (version %ld), %u events waiting to be sent\n", gSchedCount, (long)gSchedVersion, gEventCount);
  dataUnlock();
  Serial.println("----------------------------------------------");
}

static void handleConsole() {
  static String line;

  while (Serial.available()) {
    char ch = (char)Serial.read();
    if (ch != '\n' && ch != '\r') {
      if (line.length() < 200) line += ch;
      continue;
    }
    if (line.length() == 0) continue;

    String rest = line;
    line = "";
    String cmd = nextWord(rest);
    cmd.toLowerCase();

    if (cmd == "wifi") {
      String ssid = nextWord(rest);
      String pass = nextWord(rest);
      if (ssid.length() == 0 || ssid.length() > 32 || pass.length() > 63) {
        Serial.println("usage: wifi NAME PASSWORD   (use quotes if the name has spaces: wifi \"My Wifi\" password)");
      } else {
        gCred[2].ssid = ssid;
        gCred[2].pass = pass;
        saveCreds();
        gWifiTrying = false;
        gWifiLostMs = millis() - 3000;
        WiFi.disconnect(false);
        Serial.println("ok, Wi-Fi saved");
      }
    } else if (cmd == "server") {
      String value = stripSlash(nextWord(rest));
      dataLock();
      gServer = value;
      dataUnlock();
      prefs.putString("server", gServer);
      Serial.printf("ok, server = %s\n", gServer.c_str());
    } else if (cmd == "token") {
      String value = trimmed(nextWord(rest));
      dataLock();
      gToken = value;
      dataUnlock();
      prefs.putString("token", gToken);
      gSyncNow = true;
      Serial.println("ok, token saved");
    } else if (cmd == "test") {
      gTestRequested = true;
    } else if (cmd == "status") {
      printStatus();
    } else if (cmd == "reboot") {
      ESP.restart();
    } else if (cmd == "reset") {
      factoryReset();
    } else {
      Serial.println("commands: wifi NAME PASSWORD | server URL | token TOKEN | status | test | reboot | reset");
    }
  }
}

// =====================================================================================
//  setup / loop
// =====================================================================================

void setup() {
  Serial.begin(115200);
  delay(200);
  Serial.println();
  Serial.println("SmartMMS box starting, firmware " FW_VERSION);

  gLock = xSemaphoreCreateMutex();

  for (uint8_t i = 0; i < MAX_SLOTS; i++) {
    pinMode(SLOT_LED_PINS[i], OUTPUT);
    digitalWrite(SLOT_LED_PINS[i], LOW);
  }
  pinMode(PIN_BUZZER, OUTPUT);
  pinMode(PIN_LED_GREEN, OUTPUT);
  pinMode(PIN_LED_RED, OUTPUT);
  pinMode(PIN_LED_STATUS, OUTPUT);
  pinMode(PIN_CONFIRM, INPUT_PULLUP);
  pinMode(PIN_SNOOZE, INPUT_PULLUP);

  loadAll();

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  String mac = WiFi.macAddress();  // "AA:BB:CC:DD:EE:FF"
  mac.replace(":", "");
  gMacShort = mac.substring(6);

#if USE_DS18B20
  sensors.begin();
#endif

  // Short light check at power on: every compartment light, then the buzzer.
  for (uint8_t i = 0; i < MAX_SLOTS; i++) {
    digitalWrite(SLOT_LED_PINS[i], HIGH);
    delay(80);
  }
  digitalWrite(PIN_BUZZER, HIGH);
  delay(120);
  digitalWrite(PIN_BUZZER, LOW);
  for (uint8_t i = 0; i < MAX_SLOTS; i++) digitalWrite(SLOT_LED_PINS[i], LOW);

  printStatus();
  if (gServer.length() == 0 || gToken.length() == 0 || !anyCred()) {
    Serial.println("This box is not set up yet. Type: wifi NAME PASSWORD, server URL, token TOKEN");
  }

  // Core 0: the network. Core 1 (this loop): lights, buttons, doses.
  xTaskCreatePinnedToCore(syncTask, "sync", 12288, nullptr, 1, nullptr, 0);
}

void loop() {
  static uint32_t lastSecond = 0;

  handleConsole();
  wifiTick();

  Config cfg;
  dataLock();
  cfg = gCfg;
  bool test = gTestRequested;
  gTestRequested = false;
  dataUnlock();

  if (test) {
    Serial.println("[test] beep and run the lights");
    gTestUntilMs = millis() + 3000;
  }

  gTimeValid = clockLooksValid();

  if (gSchedulesChanged) {
    gSchedulesChanged = false;
    dropVanishedDoses();
  }

  uint32_t ms = millis();
  if (ms - lastSecond >= 1000) {
    lastSecond = ms;
    readTemperature(cfg);
    checkDue(cfg);
  }

  handleButtons(cfg);
  renderOutputs(cfg);

  delay(10);
}
```

### `mms_logic.h`

```cpp
// SmartMMS box: the clock and calendar maths, with nothing from Arduino in it,
// so it can be tested on a PC (see ../test_logic.cpp).
#pragma once

#include <stdint.h>
#include <stdio.h>
#include <string.h>

namespace mms {

// Days since 1970-01-01 of the box's LOCAL date. utc = seconds since 1970 (UTC), tzMin = minutes east of UTC.
inline int64_t localDayNumber(int64_t utc, int tzMin) {
  int64_t local = utc + (int64_t)tzMin * 60;
  int64_t day = local / 86400;
  if (local % 86400 < 0) day--;  // dates before 1970 are never needed, but stay correct
  return day;
}

// Seconds since local midnight.
inline int secondsIntoLocalDay(int64_t utc, int tzMin) {
  int64_t local = utc + (int64_t)tzMin * 60;
  int64_t s = local % 86400;
  if (s < 0) s += 86400;
  return (int)s;
}

// 0 = Sunday ... 6 = Saturday (1970-01-01 was a Thursday).
inline int weekdayOf(int64_t dayNumber) {
  int64_t w = (dayNumber + 4) % 7;
  if (w < 0) w += 7;
  return (int)w;
}

// "YYYY-MM-DD" for a day number (Howard Hinnant's civil_from_days).
inline void dateString(int64_t dayNumber, char out[11]) {
  int64_t z = dayNumber + 719468;
  int64_t era = (z >= 0 ? z : z - 146096) / 146097;
  unsigned doe = (unsigned)(z - era * 146097);
  unsigned yoe = (doe - doe / 1460 + doe / 36524 - doe / 146096) / 365;
  int64_t y = (int64_t)yoe + era * 400;
  unsigned doy = doe - (365 * yoe + yoe / 4 - yoe / 100);
  unsigned mp = (5 * doy + 2) / 153;
  unsigned d = doy - (153 * mp + 2) / 5 + 1;
  unsigned m = mp < 10 ? mp + 3 : mp - 9;
  if (m <= 2) y++;
  snprintf(out, 11, "%04u-%02u-%02u", (unsigned)(y % 10000), m % 100, d % 100);
}

// "HH:MM" -> minutes after midnight. False if it is not a valid time.
inline bool parseHm(const char* s, uint16_t& minute) {
  if (s == nullptr || strlen(s) < 5 || s[2] != ':') return false;
  const int digits[4] = {0, 1, 3, 4};
  for (int i = 0; i < 4; i++) {
    if (s[digits[i]] < '0' || s[digits[i]] > '9') return false;
  }
  int h = (s[0] - '0') * 10 + (s[1] - '0');
  int m = (s[3] - '0') * 10 + (s[4] - '0');
  if (h > 23 || m > 59) return false;
  minute = (uint16_t)(h * 60 + m);
  return true;
}

// Does a schedule run on this local day? daysMask bit0 = Sunday ... bit6 = Saturday.
// start / end are "YYYY-MM-DD" or "" (no limit), both inclusive.
inline bool runsOnDay(uint8_t daysMask, const char* start, const char* end, int64_t dayNumber) {
  if (!(daysMask & (1 << weekdayOf(dayNumber)))) return false;

  char today[11];
  dateString(dayNumber, today);

  if (start != nullptr && start[0] != '\0' && strcmp(today, start) < 0) return false;
  if (end != nullptr && end[0] != '\0' && strcmp(today, end) > 0) return false;

  return true;
}

// The moment (UTC seconds) a dose time on a local day happens.
inline int64_t scheduledUtc(int64_t dayNumber, uint16_t minuteOfDay, int tzMin) {
  return dayNumber * 86400 + (int64_t)minuteOfDay * 60 - (int64_t)tzMin * 60;
}

}  // namespace mms
```
