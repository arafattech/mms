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
