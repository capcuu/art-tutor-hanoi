"use client";

import { sessionListLabel, sessions, uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { StaticLink } from "./StaticLink";
import { TeacherBookings } from "./TeacherBookings";
import { TeacherGradePanel } from "./TeacherGradePanel";

export function TeacherQueue() {
  const { t, role, setRole } = useAppUi();
  const { state } = useProgress();

  const pending = sessions.filter(
    (s) => state.submissions[s.id]?.status === "pending",
  );
  const reviewed = sessions.filter((s) => {
    const status = state.submissions[s.id]?.status;
    return status === "pass" || status === "fail";
  });

  if (role !== "teacher") {
    return (
      <div className="mx-auto max-w-lg rounded-2xl border border-[var(--line)] bg-white/80 p-8 text-center">
        <h1 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
          {t(uiCopy.teacherQueue)}
        </h1>
        <p className="mt-2 text-sm text-[var(--muted)]">{t(uiCopy.demoNote)}</p>
        <button
          type="button"
          onClick={() => setRole("teacher")}
          className="mt-5 rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white"
        >
          {t(uiCopy.roleTeacher)}
        </button>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-3xl space-y-8">
      <header>
        <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[var(--teal-dark)]">
          {t(uiCopy.roleTeacher)}
        </p>
        <h1 className="mt-1 font-[family-name:var(--font-display)] text-3xl text-[var(--navy)]">
          {t(uiCopy.teacherQueue)}
        </h1>
        <p className="mt-2 text-sm text-[var(--muted)]">{t(uiCopy.demoNote)}</p>
      </header>

      <TeacherBookings />

      {pending.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-[var(--line)] bg-white/60 px-5 py-8 text-center text-sm text-[var(--muted)]">
          {t(uiCopy.teacherEmpty)}
        </p>
      ) : (
        <div className="space-y-6">
          {pending.map((session) => {
            const sub = state.submissions[session.id];
            return (
              <div key={session.id} className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
                      {sessionListLabel(session, t)}
                    </p>
                    <h2 className="font-medium text-[var(--navy)]">
                      {t(session.title)}
                    </h2>
                  </div>
                  <StaticLink
                    href={`/sessions/${session.id}`}
                    className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
                  >
                    Open →
                  </StaticLink>
                </div>
                {sub?.imageDataUrl && (
                  <div className="overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img
                      src={sub.imageDataUrl}
                      alt={t(uiCopy.yourWork)}
                      className="max-h-64 w-full object-contain"
                    />
                  </div>
                )}
                <TeacherGradePanel sessionId={session.id} />
              </div>
            );
          })}
        </div>
      )}

      {reviewed.length > 0 && (
        <section>
          <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            Reviewed
          </h2>
          <ul className="mt-3 space-y-2">
            {reviewed.map((session) => {
              const sub = state.submissions[session.id];
              return (
                <li
                  key={session.id}
                  className="flex items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-white/70 px-4 py-3 text-sm"
                >
                  <span className="text-[var(--navy)]">
                    {sessionListLabel(session, t)}: {t(session.title)}
                  </span>
                  <span
                    className={
                      sub?.status === "pass"
                        ? "font-semibold text-[var(--teal-dark)]"
                        : "font-semibold text-[var(--danger)]"
                    }
                  >
                    {sub?.status === "pass"
                      ? t(uiCopy.statusLabels.pass)
                      : t(uiCopy.statusLabels.fail)}
                  </span>
                </li>
              );
            })}
          </ul>
        </section>
      )}
    </div>
  );
}
