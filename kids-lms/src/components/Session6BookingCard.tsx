"use client";

import { bookingConfig } from "@/data/bookingConfig";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { bookingPoolOf, formatBookingDate, safeHttpUrl } from "@/lib/booking";
import { requestOpenBooking, useBookings } from "@/lib/bookings";

export function Session6BookingCard() {
  const { locale, t } = useAppUi();
  const { bookings } = useBookings();
  const booking = bookings.find(
    (item) =>
      bookingPoolOf(item) === "session6" ||
      item.lessonId === bookingConfig.session6LessonId,
  );
  const href = booking ? safeHttpUrl(booking.meetLink) : null;
  const confirmed = booking?.status === "confirmed";

  return (
    <section className="rounded-2xl border border-[var(--teal)]/50 bg-white/80 px-5 py-4">
      <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--teal-dark)]">
        {t(uiCopy.bookingSession6Title)}
      </p>
      {booking ? (
        <div className="mt-2">
          <p className="text-sm font-semibold text-[var(--navy)]">
            {formatBookingDate(booking.date, locale)} · {booking.time}
          </p>
          <p
            className={`mt-1 text-xs font-semibold ${
              confirmed ? "text-[var(--teal-dark)]" : "text-[var(--accent-ink)]"
            }`}
          >
            {confirmed
              ? t(uiCopy.bookingStatusConfirmed)
              : t(uiCopy.bookingStatusPending)}
          </p>
          {confirmed && href ? (
            <a
              href={href}
              target="_blank"
              rel="noreferrer"
              className="mt-3 inline-flex rounded-full bg-[var(--navy)] px-3 py-1.5 text-xs font-semibold text-white"
            >
              {t(uiCopy.bookingJoin)}
            </a>
          ) : null}
        </div>
      ) : (
        <div className="mt-2 flex flex-wrap items-center gap-2">
          <span className="rounded-full bg-[var(--accent)]/40 px-2.5 py-1 text-xs font-semibold text-[var(--accent-ink)]">
            {t(uiCopy.bookingNotBooked)}
          </span>
          <button
            type="button"
            onClick={() => requestOpenBooking(bookingConfig.session6LessonId)}
            className="rounded-full bg-[var(--navy)] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[var(--teal-dark)]"
          >
            {t(uiCopy.bookingSession6Cta)}
          </button>
        </div>
      )}
    </section>
  );
}
