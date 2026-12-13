/**
 * Booking seam for the Kids LMS prototype.
 * `createBooking`, `cancelBooking`, and `confirmBooking` stay free of React
 * so a later API or Google Calendar adapter can replace localStorage.
 */
import { bookingConfig } from "../data/bookingConfig";

export const BOOKING_STORAGE_KEY = "kids-lms-bookings-v1";

export type BookingStatus = "pending" | "confirmed";
export type BookingPool = "flexible" | "session6";

export type Booking = {
  id: string;
  studentName: string;
  lessonId: string;
  /** Which of the 3 course calls this appointment spends. */
  pool: BookingPool;
  topic: string;
  contact: string;
  /** Calendar date in Asia/Ho_Chi_Minh, YYYY-MM-DD. */
  date: string;
  /** Start time HH:mm from bookingConfig.slots. */
  time: string;
  durationMinutes: number;
  status: BookingStatus;
  meetLink: string;
  createdAt: string;
};

export type BookingInput = {
  studentName: string;
  lessonId: string;
  topic: string;
  contact: string;
  date: string;
  time: string;
};

export type BookingErrorCode =
  | "missing_name"
  | "missing_contact"
  | "missing_lesson"
  | "missing_slot"
  | "unknown_slot"
  | "unknown_lesson"
  | "outside_window"
  | "too_soon"
  | "taken"
  | "flexible_full"
  | "session6_full";

export type CreateBookingResult =
  | { ok: true; bookings: Booking[]; booking: Booking }
  | { ok: false; error: BookingErrorCode };

export type ConfirmBookingResult =
  | { ok: true; bookings: Booking[]; booking: Booking }
  | { ok: false; error: "not_found" | "bad_link" };

export type CancelBookingResult =
  | { ok: true; bookings: Booking[] }
  | { ok: false; error: "not_found" | "already_started" };

export type BookingCreateOptions = {
  now?: Date;
  allowedLessonIds: readonly string[];
};

const slots: readonly string[] = bookingConfig.slots;

export function hcmDateKey(now: Date): string {
  const parts = new Intl.DateTimeFormat("en-US", {
    timeZone: bookingConfig.timeZone,
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).formatToParts(now);
  const get = (type: Intl.DateTimeFormatPartTypes) =>
    parts.find((part) => part.type === type)?.value ?? "";
  return `${get("year")}-${get("month")}-${get("day")}`;
}

export function addCalendarDays(ymd: string, days: number): string {
  const [year, month, day] = ymd.split("-").map(Number);
  const next = new Date(Date.UTC(year, month - 1, day + days));
  const y = next.getUTCFullYear();
  const m = String(next.getUTCMonth() + 1).padStart(2, "0");
  const d = String(next.getUTCDate()).padStart(2, "0");
  return `${y}-${m}-${d}`;
}

/** Monday = 0 … Sunday = 6 for a calendar date. */
export function weekdayMon0(ymd: string): number {
  const [year, month, day] = ymd.split("-").map(Number);
  const utc = new Date(Date.UTC(year, month - 1, day));
  return (utc.getUTCDay() + 6) % 7;
}

export function listBookingDates(now = new Date()): string[] {
  const start = hcmDateKey(now);
  return Array.from({ length: bookingConfig.horizonDays }, (_, index) =>
    addCalendarDays(start, index),
  );
}

export function bookingCalendarWeeks(now = new Date()): (string | null)[][] {
  const dates = listBookingDates(now);
  if (dates.length === 0) return [];
  const inWindow = new Set(dates);
  let cursor = addCalendarDays(dates[0], -weekdayMon0(dates[0]));
  const end = dates[dates.length - 1];
  const weeks: (string | null)[][] = [];
  while (cursor <= end) {
    const week: (string | null)[] = [];
    for (let i = 0; i < 7; i += 1) {
      week.push(inWindow.has(cursor) ? cursor : null);
      cursor = addCalendarDays(cursor, 1);
    }
    weeks.push(week);
  }
  return weeks;
}

export function slotInstant(date: string, time: string): number {
  return Date.parse(`${date}T${time}:00${bookingConfig.utcOffset}`);
}

export function isKnownSlot(time: string): boolean {
  return slots.includes(time);
}

export function isSlotBookable(date: string, time: string, now = new Date()): boolean {
  if (!isKnownSlot(time)) return false;
  if (!listBookingDates(now).includes(date)) return false;
  const start = slotInstant(date, time);
  if (Number.isNaN(start)) return false;
  const leadMs = bookingConfig.minLeadHours * 60 * 60 * 1000;
  return start - now.getTime() >= leadMs;
}

export function isSlotTaken(
  existing: readonly Booking[],
  date: string,
  time: string,
): boolean {
  return existing.some((booking) => booking.date === date && booking.time === time);
}

export function openSlotsForDate(
  date: string,
  existing: readonly Booking[],
  now = new Date(),
): string[] {
  return slots.filter(
    (time) => isSlotBookable(date, time, now) && !isSlotTaken(existing, date, time),
  );
}

export function sortBookings(existing: readonly Booking[]): Booking[] {
  return [...existing].sort((a, b) =>
    `${a.date}T${a.time}`.localeCompare(`${b.date}T${b.time}`),
  );
}

export function safeHttpUrl(value: string): string | null {
  try {
    const url = new URL(value.trim());
    if (url.protocol !== "http:" && url.protocol !== "https:") return null;
    return url.href;
  } catch {
    return null;
  }
}

export function formatBookingDate(ymd: string, locale: "vi" | "en"): string {
  const [year, month, day] = ymd.split("-").map(Number);
  const utc = new Date(Date.UTC(year, month - 1, day, 12));
  return new Intl.DateTimeFormat(locale === "vi" ? "vi-VN" : "en-GB", {
    timeZone: "UTC",
    weekday: "short",
    day: "numeric",
    month: "short",
    year: "numeric",
  }).format(utc);
}

export function formatBookingMonth(ymd: string, locale: "vi" | "en"): string {
  const [year, month, day] = ymd.split("-").map(Number);
  const utc = new Date(Date.UTC(year, month - 1, day, 12));
  return new Intl.DateTimeFormat(locale === "vi" ? "vi-VN" : "en-GB", {
    timeZone: "UTC",
    month: "long",
    year: "numeric",
  }).format(utc);
}

export function poolForLesson(lessonId: string): BookingPool {
  return lessonId === bookingConfig.session6LessonId ? "session6" : "flexible";
}

export function bookingPoolOf(booking: Pick<Booking, "lessonId" | "pool">): BookingPool {
  return booking.pool === "session6" || booking.pool === "flexible"
    ? booking.pool
    : poolForLesson(booking.lessonId);
}

export type QuotaSnapshot = {
  flexibleUsed: number;
  flexibleLeft: number;
  flexibleMax: number;
  session6Used: number;
  session6Left: number;
  session6Max: number;
  totalLeft: number;
  totalMax: number;
};

export function quotaSnapshot(existing: readonly Booking[]): QuotaSnapshot {
  const flexibleMax = bookingConfig.flexibleQuota;
  const session6Max = bookingConfig.session6Quota;
  const flexibleUsed = existing.filter((booking) => bookingPoolOf(booking) === "flexible").length;
  const session6Used = existing.filter((booking) => bookingPoolOf(booking) === "session6").length;
  const flexibleLeft = Math.max(0, flexibleMax - flexibleUsed);
  const session6Left = Math.max(0, session6Max - session6Used);
  return {
    flexibleUsed,
    flexibleLeft,
    flexibleMax,
    session6Used,
    session6Left,
    session6Max,
    totalLeft: flexibleLeft + session6Left,
    totalMax: flexibleMax + session6Max,
  };
}

/** A cancel before the appointment starts returns that pool's call. */
export function canCancelBooking(booking: Pick<Booking, "date" | "time">, now = new Date()): boolean {
  const start = slotInstant(booking.date, booking.time);
  return !Number.isNaN(start) && now.getTime() < start;
}

export function quotaBadge(locale: "vi" | "en", left: number, total: number): string {
  return locale === "vi" ? `Còn ${left}/${total} lượt` : `${left}/${total} left`;
}

export function flexibleCounter(locale: "vi" | "en", left: number, max: number): string {
  return locale === "vi"
    ? `Trao đổi Buổi 1–5: còn ${left}/${max}`
    : `Sessions 1–5: ${left}/${max} left`;
}

export function session6Counter(locale: "vi" | "en", left: number, max: number): string {
  return locale === "vi"
    ? `Duyệt bài Buổi 6 (bắt buộc): còn ${left}/${max}`
    : `Session 6 review (required): ${left}/${max} left`;
}

export function poolLabel(pool: BookingPool, locale: "vi" | "en"): string {
  if (pool === "session6") {
    return locale === "vi" ? "Buổi 6 · Bắt buộc" : "Session 6 · Required";
  }
  return locale === "vi" ? "Buổi 1–5" : "Sessions 1–5";
}

export function bookingLessonLabel(
  session: { isIntro?: boolean; number: number },
  locale: "vi" | "en",
): string {
  if (session.isIntro) return "Intro";
  return locale === "vi" ? `Buổi ${session.number}` : `Session ${session.number}`;
}

function newBookingId(): string {
  if (typeof crypto !== "undefined" && typeof crypto.randomUUID === "function") {
    return crypto.randomUUID();
  }
  return `bk_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 8)}`;
}

export function createBooking(
  existing: readonly Booking[],
  input: BookingInput,
  options: BookingCreateOptions,
): CreateBookingResult {
  const now = options.now ?? new Date();
  const studentName = input.studentName.trim();
  const contact = input.contact.trim();
  const lessonId = input.lessonId.trim();
  const topic = input.topic.trim();
  const date = input.date.trim();
  const time = input.time.trim();

  if (!studentName) return { ok: false, error: "missing_name" };
  if (!contact) return { ok: false, error: "missing_contact" };
  if (!lessonId) return { ok: false, error: "missing_lesson" };
  if (!options.allowedLessonIds.includes(lessonId)) {
    return { ok: false, error: "unknown_lesson" };
  }
  if (!date || !time) return { ok: false, error: "missing_slot" };
  if (!isKnownSlot(time)) return { ok: false, error: "unknown_slot" };
  if (!listBookingDates(now).includes(date)) {
    return { ok: false, error: "outside_window" };
  }
  if (!isSlotBookable(date, time, now)) return { ok: false, error: "too_soon" };
  if (isSlotTaken(existing, date, time)) return { ok: false, error: "taken" };

  const pool = poolForLesson(lessonId);
  const quota = quotaSnapshot(existing);
  if (pool === "flexible" && quota.flexibleLeft < 1) {
    return { ok: false, error: "flexible_full" };
  }
  if (pool === "session6" && quota.session6Left < 1) {
    return { ok: false, error: "session6_full" };
  }

  const booking: Booking = {
    id: newBookingId(),
    studentName,
    lessonId,
    pool,
    topic,
    contact,
    date,
    time,
    durationMinutes: bookingConfig.slotMinutes,
    status: "pending",
    meetLink: "",
    createdAt: now.toISOString(),
  };

  return { ok: true, booking, bookings: sortBookings([...existing, booking]) };
}

export function cancelBooking(
  existing: readonly Booking[],
  id: string,
  now = new Date(),
): CancelBookingResult {
  const current = existing.find((booking) => booking.id === id);
  if (!current) return { ok: false, error: "not_found" };
  if (!canCancelBooking(current, now)) return { ok: false, error: "already_started" };
  return { ok: true, bookings: existing.filter((booking) => booking.id !== id) };
}

export function confirmBooking(
  existing: readonly Booking[],
  id: string,
  meetLink: string,
): ConfirmBookingResult {
  const href = safeHttpUrl(meetLink);
  if (!href) return { ok: false, error: "bad_link" };
  const current = existing.find((booking) => booking.id === id);
  if (!current) return { ok: false, error: "not_found" };
  const booking: Booking = { ...current, status: "confirmed", meetLink: href };
  return {
    ok: true,
    booking,
    bookings: existing.map((item) => (item.id === id ? booking : item)),
  };
}

function isBooking(value: unknown): value is Booking {
  if (!value || typeof value !== "object") return false;
  const booking = value as Partial<Booking>;
  return (
    typeof booking.id === "string" &&
    typeof booking.studentName === "string" &&
    typeof booking.lessonId === "string" &&
    typeof booking.contact === "string" &&
    typeof booking.date === "string" &&
    typeof booking.time === "string" &&
    (booking.status === "pending" || booking.status === "confirmed")
  );
}

export function parseStoredBookings(raw: string | null): Booking[] {
  if (!raw) return [];
  try {
    const parsed: unknown = JSON.parse(raw);
    if (!Array.isArray(parsed)) return [];
    return sortBookings(
      parsed.filter(isBooking).map((booking) => ({
        ...booking,
        pool: bookingPoolOf(booking),
        topic: typeof booking.topic === "string" ? booking.topic : "",
        meetLink: typeof booking.meetLink === "string" ? booking.meetLink : "",
        durationMinutes:
          typeof booking.durationMinutes === "number"
            ? booking.durationMinutes
            : bookingConfig.slotMinutes,
        createdAt:
          typeof booking.createdAt === "string"
            ? booking.createdAt
            : new Date(0).toISOString(),
      })),
    );
  } catch {
    return [];
  }
}

export function loadBookings(): Booking[] {
  if (typeof localStorage === "undefined") return [];
  try {
    return parseStoredBookings(localStorage.getItem(BOOKING_STORAGE_KEY));
  } catch {
    return [];
  }
}

export function saveBookings(bookings: readonly Booking[]): void {
  if (typeof localStorage === "undefined") return;
  try {
    localStorage.setItem(BOOKING_STORAGE_KEY, JSON.stringify(bookings));
  } catch {
    /* ignore quota */
  }
}

export function clearBookingsStorage(): void {
  if (typeof localStorage === "undefined") return;
  try {
    localStorage.removeItem(BOOKING_STORAGE_KEY);
  } catch {
    /* ignore */
  }
}
