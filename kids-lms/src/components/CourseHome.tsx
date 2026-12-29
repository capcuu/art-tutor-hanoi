"use client";

import Link from "next/link";
import {
  checklist,
  courseMeta,
  sessions,
  uiCopy,
} from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";

export function CourseHome() {
  const { t } = useAppUi();
  const { state, isUnlocked, getSubmission, passedCount } = useProgress();
  const continueSession =
    sessions.find((s) => isUnlocked(s.number) && getSubmission(s.id)?.status !== "pass") ??
    sessions.find((s) => isUnlocked(s.number)) ??
    sessions[0];

  return (
    <div className="space-y-12">
      <section className="animate-rise relative -mx-4 overflow-hidden sm:-mx-6 lg:-mx-8 lg:rounded-none">
        <div
          className="absolute inset-0 scale-105"
          style={{
            backgroundImage: `url(${courseMeta.heroImage.url})`,
            backgroundSize: "cover",
            backgroundPosition: "center 30%",
          }}
          aria-hidden
        />
        <div className="absolute inset-0 bg-[linear-gradient(105deg,rgba(26,58,92,0.92)_0%,rgba(26,58,92,0.78)_38%,rgba(61,184,176,0.35)_100%)]" />
        <div className="relative px-5 py-14 sm:px-8 sm:py-16 lg:px-10 lg:py-20">
          <p className="text-[11px] font-semibold uppercase tracking-[0.2em] text-[var(--accent)]">
            {t(uiCopy.sampleData)}
          </p>
          <p className="mt-4 font-[family-name:var(--font-display)] text-5xl leading-[1.02] text-white sm:text-6xl">
            {t(uiCopy.brand)}
          </p>
          <h1 className="mt-3 max-w-2xl font-[family-name:var(--font-display)] text-2xl text-white/95 sm:text-3xl">
            {t(courseMeta.title)} · {t(courseMeta.theme)}
          </h1>
          <p className="mt-4 max-w-xl text-sm leading-relaxed text-white/85 sm:text-base">
            {t(courseMeta.summary)}
          </p>
          <div className="mt-8 flex flex-wrap gap-3">
            <Link
              href={`/sessions/${continueSession.id}`}
              className="rounded-full bg-[var(--teal)] px-6 py-3 text-sm font-semibold text-white shadow-[0_16px_32px_-14px_rgba(61,184,176,1)] transition hover:bg-[var(--teal-dark)]"
            >
              {state.unlockedThrough > 1 || passedCount > 0
                ? t(uiCopy.continue)
                : t(uiCopy.start)}
            </Link>
            <a
              href={courseMeta.formUrls.contest}
              target="_blank"
              rel="noreferrer"
              className="rounded-full border border-white/35 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
            >
              {t(uiCopy.openContest)}
            </a>
          </div>
          <p className="mt-5 text-xs text-white/65">{t(courseMeta.wildAtArtNote)}</p>
          <p className="mt-6 text-[11px] text-white/50">{courseMeta.heroImage.credit}</p>
        </div>
      </section>

      <section className="animate-rise delay-1 grid gap-6 border-y border-[var(--line)] py-6 sm:grid-cols-3">
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
            {t(uiCopy.factsTitle)}
          </p>
          <p className="mt-1 text-sm font-medium text-[var(--navy)]">
            {t(courseMeta.organizer)}
          </p>
        </div>
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
            Deadline
          </p>
          <p className="mt-1 text-sm font-medium text-[var(--navy)]">
            {t(courseMeta.deadline)}
          </p>
        </div>
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
            Ages
          </p>
          <p className="mt-1 text-sm font-medium text-[var(--navy)]">
            {t(courseMeta.ages)}
          </p>
        </div>
      </section>

      <section className="animate-rise delay-2">
        <h2 className="font-[family-name:var(--font-display)] text-3xl text-[var(--navy)]">
          {t(uiCopy.sessions)}
        </h2>
        <p className="mt-1 text-sm text-[var(--muted)]">
          Research → Create → Reflect → Submit
        </p>
        <ol className="mt-6 divide-y divide-[var(--line)] border-y border-[var(--line)]">
          {sessions.map((session) => {
            const unlocked = isUnlocked(session.number);
            const sub = getSubmission(session.id);
            return (
              <li
                key={session.id}
                className="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"
              >
                <div className="min-w-0">
                  <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                    {t(uiCopy.sessions)} {session.number}
                    {sub?.status === "pass" && ` · ${t(uiCopy.statusLabels.pass)}`}
                    {sub?.status === "pending" && ` · ${t(uiCopy.statusLabels.pending)}`}
                  </p>
                  <p className="mt-1 text-lg font-medium text-[var(--navy)]">
                    {t(session.title)}
                  </p>
                  <p className="mt-0.5 text-sm text-[var(--muted)]">
                    {session.wildPhases.map((p) => t(uiCopy.phases[p])).join(" · ")}
                  </p>
                </div>
                {unlocked ? (
                  <Link
                    href={`/sessions/${session.id}`}
                    className="shrink-0 text-sm font-semibold text-[var(--teal-dark)] hover:underline"
                  >
                    Open →
                  </Link>
                ) : (
                  <span className="shrink-0 text-sm text-[var(--muted)]">
                    {t(uiCopy.locked)}
                  </span>
                )}
              </li>
            );
          })}
        </ol>
      </section>

      <section className="animate-rise delay-3">
        <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
          {t(uiCopy.checklist)}
        </h2>
        <ol className="mt-3 list-decimal space-y-2 pl-5 text-sm leading-relaxed text-[var(--ink)]">
          {checklist.map((item, i) => (
            <li key={i}>{t(item)}</li>
          ))}
        </ol>
        <div className="mt-5 flex flex-wrap gap-4">
          <a
            href={courseMeta.formUrls.individual}
            target="_blank"
            rel="noreferrer"
            className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(uiCopy.openForm)} →
          </a>
          <a
            href={courseMeta.formUrls.group}
            target="_blank"
            rel="noreferrer"
            className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(uiCopy.openGroupForm)} →
          </a>
        </div>
      </section>
    </div>
  );
}
