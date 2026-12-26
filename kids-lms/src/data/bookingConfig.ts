/**
 * Open hours for "Book a teacher session".
 * Edit `slots` and `slotMinutes`, then rebuild Kids LMS.
 * Dates use Asia/Ho_Chi_Minh. A slot closer than `minLeadHours` stays locked.
 */
export const bookingConfig = {
  timeZone: "Asia/Ho_Chi_Minh",
  /** Fixed offset. Vietnam has no daylight saving. */
  utcOffset: "+07:00",
  horizonDays: 14,
  minLeadHours: 24,
  slotMinutes: 20,
  slots: ["09:00", "10:00", "15:00", "16:00", "19:30", "20:30"],
  /**
   * Three calls per course. Two are flexible (Intro and Sessions 1–5).
   * One is reserved for the mandatory Session 6 review and cannot be spent earlier.
   * Cancelling before the start time returns the call to the same pool.
   */
  session6LessonId: "session-6",
  flexibleQuota: 2,
  session6Quota: 1,
} as const;

export type BookingSlot = (typeof bookingConfig.slots)[number];
