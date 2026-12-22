"use client";

import {
  checklist,
  courseMeta,
  sessionListLabel,
  sessions,
  uiCopy,
} from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { useSessionAccess } from "@/lib/sessionAccess";
import type { GradeStatus, Locale } from "@/lib/types";
import type { ReactElement } from "react";
import { StaticLink } from "./StaticLink";

const CHECKLIST_ENTRY_LINKS: Record<
  Locale,
  { phrase: string; href: string }[]
> = {
  vi: [
    {
      phrase: "trang web chính thức của ban tổ chức",
      href: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    },
    {
      phrase: "ủy quyền qua Art Tutor",
      href: "https://arttutorhanoi.com/",
    },
  ],
  en: [
    {
      phrase: "the organizer's official website",
      href: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    },
    {
      phrase: "authorize Art Tutor",
      href: "https://arttutorhanoi.com/",
    },
  ],
};

function renderChecklistEntryLinks(text: string, locale: Locale) {
  const phrases = CHECKLIST_ENTRY_LINKS[locale];
  const hits = phrases
    .map((item) => ({ ...item, start: text.indexOf(item.phrase) }))
    .filter((item) => item.start !== -1)
    .sort((a, b) => a.start - b.start);

  if (hits.length === 0) return text;

  const nodes: Array<string | ReactElement> = [];
  let cursor = 0;
  for (const hit of hits) {
    if (hit.start > cursor) nodes.push(text.slice(cursor, hit.start));
    nodes.push(
      <a
        key={hit.phrase}
        href={hit.href}
        target="_blank"
        rel="noopener noreferrer"
        className="text-[var(--teal-dark)] underline"
      >
        {hit.phrase}
      </a>,
    );
    cursor = hit.start + hit.phrase.length;
  }
  if (cursor < text.length) nodes.push(text.slice(cursor));
  return nodes;
}

export function CourseHome() {
  const { t, locale } = useAppUi();
  const { getSubmission } = useProgress();
  const access = useSessionAccess();
  const open = (s: (typeof sessions)[number]) => access.authReady && access.isUnlocked(s);
  const statusOf = (sessionId: string): GradeStatus | undefined =>
    access.sessionStatuses[sessionId] ?? getSubmission(sessionId)?.status;
  const continueSession =
    sessions.find((s) => open(s) && statusOf(s.id) !== "pass") ??
    sessions.find((s) => open(s)) ??
    sessions[0];
  const hasStarted =
    access.signedIn &&
    (access.passedSessions.length > 0 ||
      Object.keys(access.sessionStatuses).length > 0 ||
      sessions.some((s) => getSubmission(s.id)?.status === "pending"));

  return (
    <div className="space-y-16">
      <section className="relative -mx-4 overflow-hidden sm:-mx-6 lg:-mx-10 lg:rounded-none">
        {/* background-size:cover — never stretches (avoids img height:auto / flex fill) */}
        <div
          className="hero-banner-media pointer-events-none absolute inset-0"
          aria-hidden
          style={{
            backgroundImage: `url(${courseMeta.heroImage.url})`,
            backgroundSize: "cover",
            backgroundPosition: "center 30%",
            backgroundRepeat: "no-repeat",
          }}
        />
        <div
          className="pointer-events-none absolute inset-0 bg-[linear-gradient(105deg,rgba(26,58,92,0.92)_0%,rgba(26,58,92,0.78)_38%,rgba(61,184,176,0.35)_100%)]"
          aria-hidden
        />
        <div className="animate-rise relative px-5 py-16 sm:px-8 sm:py-20 lg:px-10 lg:py-24">
          <p className="text-[11px] font-semibold uppercase tracking-[0.2em] text-[var(--accent)]">
            {t(uiCopy.sampleData)}
          </p>
          <h1 className="mt-8 max-w-3xl font-[family-name:var(--font-display)] text-4xl leading-[1.15] text-white sm:mt-10 sm:text-5xl lg:text-6xl">
            {t(courseMeta.title)}
          </h1>
          <p className="mt-6 max-w-2xl font-[family-name:var(--font-display)] text-xl leading-snug text-white/90 sm:mt-7 sm:text-2xl sm:leading-snug">
            {t(courseMeta.theme)}
          </p>
          <p className="mt-7 max-w-xl text-sm leading-8 text-white/85 sm:mt-8 sm:text-base sm:leading-9">
            {t(courseMeta.summary)}
          </p>
          <div className="mt-12 flex flex-wrap gap-3 sm:mt-14">
            <StaticLink
              href={`/sessions/${continueSession.id}`}
              className="rounded-full bg-[var(--teal)] px-6 py-3 text-sm font-semibold text-white shadow-[0_16px_32px_-14px_rgba(61,184,176,1)] transition hover:bg-[var(--teal-dark)]"
            >
              {hasStarted ? t(uiCopy.continue) : t(uiCopy.start)}
            </StaticLink>
            <a
              href={courseMeta.formUrls.contest}
              target="_blank"
              rel="noopener noreferrer"
              className="rounded-full border border-white/35 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
            >
              {t(uiCopy.openContest)}
            </a>
          </div>
          <p className="mt-10 text-[11px] leading-relaxed text-white/50 sm:mt-12">
            {courseMeta.heroImage.credit}
          </p>
        </div>
      </section>

      <section className="animate-rise delay-1 grid gap-8 border-y border-[var(--line)] py-10 sm:grid-cols-3 sm:gap-10">
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
            {t(uiCopy.factsTitle)}
          </p>
          <p className="mt-2.5 text-sm font-medium leading-relaxed text-[var(--navy)]">
            {t(courseMeta.organizer)}
          </p>
        </div>
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
            {t(uiCopy.deadlineLabel)}
          </p>
          <p className="mt-2.5 text-sm font-medium leading-relaxed text-[var(--navy)]">
            {t(courseMeta.deadline)}
          </p>
        </div>
        <div>
          <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
            {t(uiCopy.agesLabel)}
          </p>
          <p className="mt-2.5 text-sm font-medium leading-relaxed text-[var(--navy)]">
            {t(courseMeta.ages)}
          </p>
        </div>
      </section>

      <section className="animate-rise delay-2">
        <h2 className="font-[family-name:var(--font-display)] text-3xl leading-snug text-[var(--navy)]">
          {t(uiCopy.sessions)}
        </h2>
        <ol className="relative z-10 mt-8 divide-y divide-[var(--line)] border-y border-[var(--line)]">
          {sessions.map((session) => {
            const unlocked = open(session);
            const sub = { status: statusOf(session.id) };
            const lockLabel =
              access.authReady && access.lockReason(session) === "signin"
                ? t({ vi: "Khóa — đăng nhập để mở", en: "Locked — sign in to open" })
                : t(uiCopy.locked);
            const meta = (
              <>
                <div className="min-w-0">
                  <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                    {sessionListLabel(session, t)}
                    {sub?.status === "pass" && ` · ${t(uiCopy.statusLabels.pass)}`}
                    {sub?.status === "pending" &&
                      ` · ${t(uiCopy.statusLabels.pending)}`}
                  </p>
                  <p className="mt-2 text-lg font-medium leading-snug text-[var(--navy)]">
                    {t(session.title)}
                  </p>
                  <p className="mt-1.5 break-words text-sm leading-relaxed text-[var(--muted)]">
                    {session.homeLabel
                      ? t(session.homeLabel)
                      : session.isIntro
                        ? t(uiCopy.introLabel)
                        : session.wildPhases
                            .map((p) => t(uiCopy.phases[p]))
                            .join(" · ")}
                  </p>
                </div>
                <span
                  className={`shrink-0 text-sm font-semibold ${
                    unlocked
                      ? "text-[var(--teal-dark)]"
                      : "font-normal text-[var(--muted)]"
                  }`}
                >
                  {unlocked ? `${t(uiCopy.openAction)} →` : `🔒 ${lockLabel}`}
                </span>
              </>
            );
            return (
              <li key={session.id}>
                {unlocked ? (
                  <StaticLink
                    href={`/sessions/${session.id}`}
                    className="relative z-10 flex flex-col gap-3 py-6 sm:flex-row sm:items-center sm:justify-between"
                  >
                    {meta}
                  </StaticLink>
                ) : (
                  <div
                    aria-disabled="true"
                    className="flex flex-col gap-3 py-6 opacity-55 sm:flex-row sm:items-center sm:justify-between"
                  >
                    {meta}
                  </div>
                )}
              </li>
            );
          })}
        </ol>
      </section>

      <section className="animate-rise delay-3">
        <details className="group rounded-2xl border border-[var(--line)] bg-white/75 px-4 py-4 sm:px-5">
        <summary className="cursor-pointer list-none rounded-lg marker:content-none outline-none focus-visible:ring-2 focus-visible:ring-[var(--teal)]/40 [&::-webkit-details-marker]:hidden">
          <span className="flex items-center justify-between gap-3">
            <h2 className="font-[family-name:var(--font-display)] text-2xl leading-snug text-[var(--navy)]">
              {t(uiCopy.checklist)}
            </h2>
            <span
              aria-hidden
              className="shrink-0 text-sm font-semibold text-[var(--teal-dark)] transition group-open:rotate-180"
            >
              ▾
            </span>
          </span>
        </summary>
        <ol className="mt-5 list-decimal space-y-3 pl-5 text-sm leading-7 text-[var(--ink)]">
          {checklist.map((item, i) => (
            <li key={i}>
              {i === 5 ? renderChecklistEntryLinks(t(item), locale) : t(item)}
            </li>
          ))}
        </ol>
        <div className="mt-7 flex flex-wrap gap-4">
          <a
            href={courseMeta.formUrls.individual}
            target="_blank"
            rel="noopener noreferrer"
            className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(uiCopy.openForm)} →
          </a>
        </div>
        </details>
      </section>
    </div>
  );
}
