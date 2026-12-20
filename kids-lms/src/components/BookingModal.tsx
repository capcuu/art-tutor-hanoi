"use client";

import { useCallback, useEffect, useId, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { bookingConfig } from "@/data/bookingConfig";
import { sessions, uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import {
  bookingCalendarWeeks,
  bookingLessonLabel,
  formatBookingDate,
  formatBookingMonth,
  hcmDateKey,
  isSlotBookable,
  isSlotTaken,
  listBookingDates,
  openSlotsForDate,
  poolForLesson,
  quotaBadge,
  quotaSnapshot,
  flexibleCounter,
  session6Counter,
  canCancelBooking,
  poolLabel,
  bookingPoolOf,
  safeHttpUrl,
  type BookingErrorCode,
} from "@/lib/booking";
import { OPEN_BOOKING_EVENT, requestOpenBooking, useBookings } from "@/lib/bookings";

const WEEKDAYS = {
  vi: ["T2", "T3", "T4", "T5", "T6", "T7", "CN"],
  en: ["Mo", "Tu", "We", "Th", "Fr", "Sa", "Su"],
} as const;

function errorCopy(code: BookingErrorCode) {
  switch (code) {
    case "missing_name":
      return uiCopy.bookingErrName;
    case "missing_contact":
      return uiCopy.bookingErrContact;
    case "missing_lesson":
    case "unknown_lesson":
      return uiCopy.bookingErrLesson;
    case "taken":
      return uiCopy.bookingErrTaken;
    case "too_soon":
    case "outside_window":
    case "unknown_slot":
      return uiCopy.bookingErrSoon;
    case "flexible_full":
      return uiCopy.bookingFlexibleFull;
    case "session6_full":
      return uiCopy.bookingSession6Full;
    default:
      return uiCopy.bookingErrSlot;
  }
}

/** Header control. Opens the same dialog as the Session 6 booking card. */
export function BookingLauncher() {
  const { locale, t } = useAppUi();
  const { bookings } = useBookings();
  const quota = quotaSnapshot(bookings);
  const badge = quotaBadge(locale, quota.totalLeft, quota.totalMax);

  return (
    <button
      type="button"
      onClick={() => requestOpenBooking()}
      aria-haspopup="dialog"
      aria-label={`${t(uiCopy.bookingButton)}. ${badge}. ${t(uiCopy.bookingButtonHint)}`}
      title={`${badge}. ${t(uiCopy.bookingButtonHint)}`}
      className="flex shrink-0 items-center gap-1.5 rounded-full bg-[var(--navy)] px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-[var(--teal-dark)]"
    >
      <svg
        viewBox="0 0 24 24"
        aria-hidden
        className="hidden h-3.5 w-3.5 shrink-0 sm:block"
        fill="none"
        stroke="currentColor"
        strokeWidth="1.8"
      >
        <rect x="3.5" y="5" width="17" height="15" rx="2" />
        <path d="M8 3.5v3M16 3.5v3M3.5 10h17" />
      </svg>
      {t(uiCopy.bookingButton)}
      <span className="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px] font-semibold leading-none">
        <span className="sm:hidden">
          {quota.totalLeft}/{quota.totalMax}
        </span>
        <span className="hidden sm:inline">{badge}</span>
      </span>
    </button>
  );
}

/** Listens for the header and Session 6 "Đặt lịch" buttons and opens the booking dialog. */
export function BookingHost() {
  const [open, setOpen] = useState(false);
  const [presetLessonId, setPresetLessonId] = useState("");
  const close = useCallback(() => {
    setOpen(false);
    setPresetLessonId("");
  }, []);

  useEffect(() => {
    function onOpen(event: Event) {
      const detail = (event as CustomEvent<{ lessonId?: string }>).detail;
      setPresetLessonId(detail?.lessonId ?? "");
      setOpen(true);
    }
    window.addEventListener(OPEN_BOOKING_EVENT, onOpen);
    return () => window.removeEventListener(OPEN_BOOKING_EVENT, onOpen);
  }, []);

  if (!open || typeof document === "undefined") return null;
  return createPortal(
    <BookingModal
      key={presetLessonId || "manual"}
      onClose={close}
      presetLessonId={presetLessonId}
    />,
    document.body,
  );
}

function BookingModal({
  onClose,
  presetLessonId = "",
}: {
  onClose: () => void;
  presetLessonId?: string;
}) {
  const { locale, t } = useAppUi();
  const { bookings, createBooking, cancelBooking } = useBookings();
  const titleId = useId();
  const noteId = useId();
  const [now, setNow] = useState(() => new Date());
  const [date, setDate] = useState("");
  const [time, setTime] = useState("");
  const [studentName, setStudentName] = useState("");
  const [lessonId, setLessonId] = useState(presetLessonId);
  const [topic, setTopic] = useState("");
  const [contact, setContact] = useState("");
  const [error, setError] = useState("");
  const yoursRef = useRef<HTMLElement>(null);

  useEffect(() => {
    const timer = window.setInterval(() => setNow(new Date()), 30_000);
    return () => window.clearInterval(timer);
  }, []);

  useEffect(() => {
    const panel = document.getElementById("kids-booking-dialog");
    const previous = document.activeElement as HTMLElement | null;
    const focusable = () =>
      panel
        ? [
            ...panel.querySelectorAll<HTMLElement>(
              'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])',
            ),
          ].filter((el) => !el.hasAttribute("disabled"))
        : [];

    focusable()[0]?.focus();

    function onKey(event: KeyboardEvent) {
      if (event.key === "Escape") {
        event.preventDefault();
        onClose();
        return;
      }
      if (event.key !== "Tab" || !panel) return;
      const items = focusable();
      if (items.length === 0) return;
      const first = items[0];
      const last = items[items.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }

    document.addEventListener("keydown", onKey);
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = previousOverflow;
      previous?.focus?.();
    };
  }, [onClose]);

  const dates = listBookingDates(now);
  const weeks = bookingCalendarWeeks(now);
  const today = hcmDateKey(now);
  const monthLabel = (() => {
    const first = formatBookingMonth(dates[0], locale);
    const last = formatBookingMonth(dates[dates.length - 1], locale);
    return first === last ? first : `${first} – ${last}`;
  })();

  function pickDate(next: string) {
    if (openSlotsForDate(next, bookings, now).length === 0) return;
    setDate(next);
    setTime("");
    setError("");
  }

  function submit() {
    const result = createBooking({
      studentName,
      lessonId,
      topic,
      contact,
      date,
      time,
    });
    if (!result.ok) {
      setError(t(errorCopy(result.error)));
      return;
    }
    setDate("");
    setTime("");
    setTopic("");
    setError("");
  }

  const quota = quotaSnapshot(bookings);
  const selectedPool = lessonId ? poolForLesson(lessonId) : null;
  const quotaBlocked =
    selectedPool === "flexible" && quota.flexibleLeft < 1
      ? "flexible"
      : selectedPool === "session6" && quota.session6Left < 1
        ? "session6"
        : null;

  const bookingCount = bookings.length;
  const previousCount = useRef(bookingCount);
  useEffect(() => {
    if (bookingCount > previousCount.current) {
      yoursRef.current?.scrollIntoView({ behavior: "smooth", block: "nearest" });
    }
    previousCount.current = bookingCount;
  }, [bookingCount]);

  return (
    <div
      className="fixed inset-0 z-50 flex items-end justify-center bg-[rgba(26,58,92,0.45)] p-3 sm:items-center"
      onMouseDown={onClose}
    >
      <div
        id="kids-booking-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        aria-describedby={noteId}
        onMouseDown={(event) => event.stopPropagation()}
        className="max-h-[min(92vh,780px)] w-full max-w-lg overflow-y-auto rounded-2xl border border-[var(--line)] bg-[var(--bg)] shadow-[0_24px_60px_-28px_rgba(26,58,92,0.7)]"
      >
        <div className="sticky top-0 z-10 flex items-start justify-between gap-3 border-b border-[var(--line)] bg-[color-mix(in_srgb,var(--bg)_92%,white)] px-5 py-4">
          <h2
            id={titleId}
            className="font-[family-name:var(--font-display)] text-xl leading-snug text-[var(--navy)]"
          >
            {t(uiCopy.bookingTitle)}
          </h2>
          <button
            type="button"
            onClick={onClose}
            aria-label={t(uiCopy.bookingClose)}
            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[var(--navy)] transition hover:bg-[var(--mint)]"
          >
            <span aria-hidden className="text-lg leading-none">
              ×
            </span>
          </button>
        </div>

        <div className="space-y-6 px-5 py-5">
          <div className="space-y-2">
            <p className="text-sm font-semibold leading-relaxed text-[var(--navy)]">
              {flexibleCounter(locale, quota.flexibleLeft, quota.flexibleMax)}
            </p>
            <p className="text-sm font-semibold leading-relaxed text-[var(--navy)]">
              {session6Counter(locale, quota.session6Left, quota.session6Max)}
            </p>
            <p className="text-xs leading-relaxed text-[var(--muted)]">
              {t(uiCopy.bookingFlexibleHint)}
            </p>
            <p className="text-xs leading-relaxed text-[var(--muted)]">
              {t(uiCopy.bookingParentNote)}
            </p>
          </div>
          <p id={noteId} className="text-sm leading-relaxed text-[var(--muted)]">
            {t(uiCopy.bookingNote)}
          </p>

          <section>
            <h3 className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--teal-dark)]">
              1 · {t(uiCopy.bookingStepDate)}
            </h3>
            <p className="mt-1 text-sm font-medium text-[var(--navy)]">{monthLabel}</p>
            <div className="mt-3 grid grid-cols-7 gap-1 text-center text-[11px] font-medium text-[var(--muted)]">
              {WEEKDAYS[locale].map((label) => (
                <span key={label} className="py-1">
                  {label}
                </span>
              ))}
            </div>
            <div className="grid grid-cols-7 gap-1">
              {weeks.flat().map((day, index) => {
                if (!day) {
                  return <span key={`empty-${index}`} className="h-9" />;
                }
                const selectable = openSlotsForDate(day, bookings, now).length > 0;
                const selected = day === date;
                const dayNumber = Number(day.slice(8));
                return (
                  <button
                    key={day}
                    type="button"
                    disabled={!selectable}
                    aria-pressed={selected}
                    onClick={() => pickDate(day)}
                    className={`h-9 rounded-lg text-sm font-medium transition ${
                      selected
                        ? "bg-[var(--navy)] text-white"
                        : selectable
                          ? "text-[var(--navy)] hover:bg-[var(--mint)]"
                          : "cursor-not-allowed text-[var(--muted)] opacity-40"
                    } ${day === today && !selected ? "ring-1 ring-[var(--teal)]" : ""}`}
                  >
                    {dayNumber}
                  </button>
                );
              })}
            </div>
          </section>

          <section>
            <h3 className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--teal-dark)]">
              2 · {t(uiCopy.bookingStepTime)}
            </h3>
            <p className="mt-1 text-xs text-[var(--muted)]">
              {bookingConfig.slotMinutes} {t(uiCopy.bookingMinutes)}
            </p>
            <div className="mt-3 flex flex-wrap gap-2">
              {bookingConfig.slots.map((slot) => {
                const tooSoon = date ? !isSlotBookable(date, slot, now) : true;
                const taken = date ? isSlotTaken(bookings, date, slot) : false;
                const disabled = !date || tooSoon || taken;
                const selected = time === slot;
                const label = taken
                  ? t(uiCopy.bookingTaken)
                  : tooSoon && date
                    ? t(uiCopy.bookingTooSoon)
                    : "";
                return (
                  <button
                    key={slot}
                    type="button"
                    disabled={disabled}
                    aria-pressed={selected}
                    aria-label={label ? `${slot}, ${label}` : slot}
                    title={label || undefined}
                    onClick={() => {
                      setTime(slot);
                      setError("");
                    }}
                    className={`min-w-[4.5rem] rounded-full border px-3 py-1.5 text-sm font-medium transition ${
                      selected
                        ? "border-[var(--navy)] bg-[var(--navy)] text-white"
                        : disabled
                          ? "cursor-not-allowed border-[var(--line)] text-[var(--muted)] opacity-45"
                          : "border-[var(--line)] bg-white text-[var(--navy)] hover:border-[var(--teal)]"
                    }`}
                  >
                    {slot}
                  </button>
                );
              })}
            </div>
          </section>

          <section className="space-y-3">
            <h3 className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--teal-dark)]">
              3 · {t(uiCopy.bookingStepInfo)}
            </h3>
            <label className="block">
              <span className="text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.bookingName)}
              </span>
              <input
                value={studentName}
                onChange={(event) => setStudentName(event.target.value)}
                maxLength={80}
                required
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              />
            </label>
            <label className="block">
              <span className="text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.bookingLesson)}
              </span>
              <select
                value={lessonId}
                onChange={(event) => setLessonId(event.target.value)}
                required
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              >
                <option value="">{t(uiCopy.bookingLessonPlaceholder)}</option>
                {sessions.map((session) => (
                  <option key={session.id} value={session.id}>
                    {bookingLessonLabel(session, locale)}
                  </option>
                ))}
              </select>
            </label>
            {quotaBlocked === "flexible" ? (
              <p role="alert" className="text-sm leading-relaxed text-[var(--danger)]">
                {t(uiCopy.bookingFlexibleFull)}
              </p>
            ) : null}
            {quotaBlocked === "session6" ? (
              <p role="alert" className="text-sm leading-relaxed text-[var(--danger)]">
                {t(uiCopy.bookingSession6Full)}
              </p>
            ) : null}
            <label className="block">
              <span className="text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.bookingTopic)}{" "}
                <span className="font-normal text-[var(--muted)]">
                  ({t(uiCopy.bookingTopicOptional)})
                </span>
              </span>
              <textarea
                value={topic}
                onChange={(event) => setTopic(event.target.value)}
                rows={3}
                maxLength={500}
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              />
            </label>
            <label className="block">
              <span className="text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.bookingContact)}
              </span>
              <input
                value={contact}
                onChange={(event) => setContact(event.target.value)}
                maxLength={120}
                required
                autoComplete="email"
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              />
            </label>
            {error ? (
              <p role="alert" className="text-sm text-[var(--danger)]">
                {error}
              </p>
            ) : null}
            <button
              type="button"
              onClick={submit}
              disabled={quotaBlocked !== null}
              className="w-full rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:opacity-45"
            >
              {t(uiCopy.bookingConfirm)}
            </button>
          </section>

          {bookings.length > 0 ? (
            <section ref={yoursRef} className="space-y-3">
              <h3 className="font-[family-name:var(--font-display)] text-lg text-[var(--navy)]">
                {t(uiCopy.bookingYours)}
              </h3>
              {bookings.map((booking) => {
                const session = sessions.find((item) => item.id === booking.lessonId);
                const href = safeHttpUrl(booking.meetLink);
                const confirmed = booking.status === "confirmed";
                return (
                  <article
                    key={booking.id}
                    className="rounded-2xl border border-[var(--line)] bg-white/80 px-4 py-3"
                  >
                    <p className="text-sm font-semibold text-[var(--navy)]">
                      {formatBookingDate(booking.date, locale)} · {booking.time}
                    </p>
                    <p className="mt-1 text-sm text-[var(--muted)]">
                      <span className="font-semibold text-[var(--teal-dark)]">
                        {poolLabel(bookingPoolOf(booking), locale)}
                      </span>
                      {" · "}
                      {session
                        ? bookingLessonLabel(session, locale)
                        : booking.lessonId}
                      {booking.topic ? ` · ${booking.topic}` : ""}
                    </p>
                    <p
                      className={`mt-2 text-xs font-semibold ${
                        confirmed
                          ? "text-[var(--teal-dark)]"
                          : "text-[var(--accent-ink)]"
                      }`}
                    >
                      {confirmed
                        ? t(uiCopy.bookingStatusConfirmed)
                        : t(uiCopy.bookingStatusPending)}
                    </p>
                    <div className="mt-3 flex flex-wrap gap-2">
                      {confirmed && href ? (
                        <a
                          href={href}
                          target="_blank"
                          rel="noreferrer"
                          className="rounded-full bg-[var(--navy)] px-3 py-1.5 text-xs font-semibold text-white"
                        >
                          {t(uiCopy.bookingJoin)}
                        </a>
                      ) : null}
                      {canCancelBooking(booking, now) ? (
                        <button
                          type="button"
                          onClick={() => cancelBooking(booking.id)}
                          className="rounded-full border border-[var(--line)] px-3 py-1.5 text-xs font-semibold text-[var(--navy)] hover:border-[var(--danger)] hover:text-[var(--danger)]"
                        >
                          {t(uiCopy.bookingCancel)}
                        </button>
                      ) : null}
                    </div>
                  </article>
                );
              })}
            </section>
          ) : null}
        </div>
      </div>
    </div>
  );
}
