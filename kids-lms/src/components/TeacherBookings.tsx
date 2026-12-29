"use client";

import { useState } from "react";
import { sessions, uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { bookingLessonLabel, bookingPoolOf, formatBookingDate, poolLabel } from "@/lib/booking";
import { useBookings } from "@/lib/bookings";

export function TeacherBookings() {
  const { locale, t } = useAppUi();
  const { bookings } = useBookings();

  return (
    <section className="space-y-4">
      <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
        {t(uiCopy.bookingTeacherTitle)}
        {bookings.length > 0 ? ` (${bookings.length})` : ""}
      </h2>
      {bookings.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-[var(--line)] bg-white/60 px-5 py-6 text-center text-sm text-[var(--muted)]">
          {t(uiCopy.bookingTeacherEmpty)}
        </p>
      ) : (
        <ul className="space-y-3">
          {bookings.map((booking) => (
            <TeacherBookingRow key={booking.id} bookingId={booking.id} locale={locale} />
          ))}
        </ul>
      )}
    </section>
  );
}

function TeacherBookingRow({
  bookingId,
  locale,
}: {
  bookingId: string;
  locale: "vi" | "en";
}) {
  const { t } = useAppUi();
  const { bookings, confirmBooking } = useBookings();
  const booking = bookings.find((item) => item.id === bookingId);
  const [link, setLink] = useState(booking?.meetLink ?? "");
  const [error, setError] = useState("");

  if (!booking) return null;

  const session = sessions.find((item) => item.id === booking.lessonId);
  const confirmed = booking.status === "confirmed";

  function save() {
    const result = confirmBooking(bookingId, link);
    if (!result.ok) {
      setError(
        result.error === "bad_link"
          ? t(uiCopy.bookingErrLink)
          : t(uiCopy.bookingTeacherEmpty),
      );
      return;
    }
    setError("");
    setLink(result.booking.meetLink);
  }

  return (
    <li className="rounded-2xl border border-[var(--line)] bg-white/80 px-4 py-4">
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            {poolLabel(bookingPoolOf(booking), locale)}
          </p>
          <p className="mt-1 text-sm font-semibold text-[var(--navy)]">
            {booking.studentName}
          </p>
          <p className="mt-1 text-sm text-[var(--navy)]">
            {formatBookingDate(booking.date, locale)} · {booking.time}
            {" · "}
            {session ? bookingLessonLabel(session, locale) : booking.lessonId}
          </p>
          {booking.topic ? (
            <p className="mt-1 text-sm text-[var(--muted)]">{booking.topic}</p>
          ) : null}
          <p className="mt-1 text-sm text-[var(--muted)]">{booking.contact}</p>
        </div>
        <span
          className={`text-xs font-semibold ${
            confirmed ? "text-[var(--teal-dark)]" : "text-[var(--accent-ink)]"
          }`}
        >
          {confirmed
            ? t(uiCopy.bookingStatusConfirmed)
            : t(uiCopy.bookingStatusPending)}
        </span>
      </div>
      <label className="mt-3 block">
        <span className="sr-only">{t(uiCopy.bookingMeetPlaceholder)}</span>
        <input
          value={link}
          onChange={(event) => setLink(event.target.value)}
          placeholder={t(uiCopy.bookingMeetPlaceholder)}
          className="w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
        />
      </label>
      {error ? (
        <p role="alert" className="mt-2 text-sm text-[var(--danger)]">
          {error}
        </p>
      ) : null}
      <button
        type="button"
        onClick={save}
        className="mt-3 rounded-full bg-[var(--teal)] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)]"
      >
        {confirmed ? t(uiCopy.bookingTeacherUpdate) : t(uiCopy.bookingTeacherConfirm)}
      </button>
    </li>
  );
}
