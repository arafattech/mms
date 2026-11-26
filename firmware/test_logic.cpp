// Build and run on a PC:  g++ -std=c++17 -Wall -Wextra -o /tmp/test_logic firmware/test_logic.cpp && /tmp/test_logic
#include <assert.h>
#include <stdio.h>
#include "smartmms_box/mms_logic.h"

int main() {
  using namespace mms;
  char d[11];

  dateString(0, d);               assert(!strcmp(d, "1970-01-01"));
  dateString(20454, d);           assert(!strcmp(d, "2026-01-01"));   // 2026-01-01 00:00 UTC = 1767225600
  dateString(1767225600 / 86400 + 59, d); assert(!strcmp(d, "2026-03-01"));
  dateString(19782, d);           assert(!strcmp(d, "2024-02-29"));   // leap day

  assert(weekdayOf(0) == 4);                          // Thursday
  assert(weekdayOf(1767225600 / 86400) == 4);         // 2026-01-01 is a Thursday
  assert(weekdayOf(1767225600 / 86400 + 3) == 0);     // Sunday 2026-01-04

  // Dhaka is UTC+6: 20:00 UTC on 31 Dec is already 1 January in Dhaka.
  int64_t utc = 1767225600 - 4 * 3600;                // 2025-12-31 20:00 UTC
  assert(localDayNumber(utc, 360) == 1767225600 / 86400);
  assert(localDayNumber(utc, 0) == 1767225600 / 86400 - 1);
  assert(secondsIntoLocalDay(utc, 360) == 2 * 3600);

  // 08:00 in Dhaka on 2026-01-01 is 02:00 UTC.
  assert(scheduledUtc(1767225600 / 86400, 8 * 60, 360) == 1767225600 + 2 * 3600);
  // 01:00 in Dhaka is still the day before in UTC.
  assert(scheduledUtc(1767225600 / 86400, 60, 360) == 1767225600 - 5 * 3600);

  uint16_t m = 0;
  assert(parseHm("08:30", m) && m == 510);
  assert(parseHm("00:00", m) && m == 0);
  assert(parseHm("23:59", m) && m == 1439);
  assert(!parseHm("24:00", m) && !parseHm("8:30", m) && !parseHm("08-30", m) && !parseHm("", m) && !parseHm(nullptr, m));

  int64_t thursday = 1767225600 / 86400;
  assert(runsOnDay(127, "", "", thursday));
  assert(runsOnDay(1 << 4, "", "", thursday));            // Thursday only
  assert(!runsOnDay(1 << 5, "", "", thursday));           // Friday only
  assert(runsOnDay(127, "2026-01-01", "2026-01-01", thursday));
  assert(!runsOnDay(127, "2026-01-02", "", thursday));
  assert(!runsOnDay(127, "", "2025-12-31", thursday));

  puts("mms_logic: all checks passed");
  return 0;
}
