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
} as const;

export type BookingSlot = (typeof bookingConfig.slots)[number];
