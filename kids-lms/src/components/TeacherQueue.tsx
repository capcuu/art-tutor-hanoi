"use client";

import {
  session6TeacherReviewCopy,
  session6TeacherScale,
  sessionListLabel,
  sessions,
  uiCopy,
} from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { judgingCriteriaFromHub } from "@/lib/resources";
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

      <section className="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--sky)]/40 px-5 py-5">
        <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
          {t(session6TeacherReviewCopy.title)}
        </h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
              {t(session6TeacherReviewCopy.officialHeading)}
            </h3>
            <ol className="mt-2 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-[var(--ink)]">
              {judgingCriteriaFromHub.map((c, i) => (
                <li key={i}>{t(c)}</li>
              ))}
            </ol>
          </div>
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
              {t(session6TeacherReviewCopy.scaleHeading)}
            </h3>
            <ol className="mt-2 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-[var(--ink)]">
              {session6TeacherScale.map((c, i) => (
                <li key={i}>{t(c)}</li>
              ))}
            </ol>
            <p className="mt-2 text-xs text-[var(--muted)]">
              {t(session6TeacherReviewCopy.scaleNote)}
            </p>
          </div>
        </div>
        <p className="mt-4 text-xs text-[var(--muted)]">
          <StaticLink
            href="/resources/"
            className="font-semibold text-[var(--teal-dark)] hover:underline"
          >
            Resource Hub →
          </StaticLink>{" "}
          {t(session6TeacherReviewCopy.hubHint)}
        </p>
      </section>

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
                {sub?.imageDataUrl ? (
                  <div className="overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img
                      src={sub.imageDataUrl}
                      alt={t(uiCopy.yourWork)}
                      className="max-h-64 w-full object-contain"
                    />
                  </div>
                ) : null}
                {!sub?.imageDataUrl &&
                (sub?.description || sub?.quizAnswers) ? (
                  <div className="rounded-xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-3">
                    <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                      {t(uiCopy.yourWork)}
                    </p>
                    {sub.description ? (
                      <p className="mt-2 whitespace-pre-wrap text-sm text-[var(--navy)]">
                        {sub.description}
                      </p>
                    ) : null}
                    {sub.quizAnswers ? (
                      <p className="mt-2 text-xs text-[var(--muted)]">
                        {t({
                          vi: "Có snapshot quiz trong bài nộp (mở buổi để xem đầy đủ).",
                          en: "Quiz snapshot is stored with this submission (open the session for the full view).",
                        })}
                      </p>
                    ) : null}
                  </div>
                ) : null}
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
