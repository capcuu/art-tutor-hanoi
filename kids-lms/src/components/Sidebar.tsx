"use client";

import { usePathname } from "next/navigation";
import {
  courseMeta,
  sessionListLabel,
  sessions,
  studioSessions,
  uiCopy,
} from "@/lib/content";
import { galleryCopy } from "@/lib/gallery";
import { hubUiCopy } from "@/lib/resources";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { StaticLink } from "./StaticLink";

function StatusDot({
  status,
}: {
  status: "locked" | "open" | "pending" | "pass" | "fail";
}) {
  const styles: Record<typeof status, string> = {
    locked: "bg-[var(--line)]",
    open: "bg-[var(--sky)] ring-2 ring-[var(--teal)]/40",
    pending: "bg-[var(--accent)]",
    pass: "bg-[var(--teal)]",
    fail: "bg-[var(--danger)]",
  };
  return (
    <span
      className={`mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${styles[status]}`}
      aria-hidden
    />
  );
}

export function Sidebar() {
  const pathname = usePathname();
  const { t } = useAppUi();
  const { state, isUnlocked, getSubmission, studioPassedCount } = useProgress();
  const pct = Math.round((studioPassedCount / studioSessions.length) * 100);
  const unlockedStudio = studioSessions.filter((s) =>
    isUnlocked(s.number),
  ).length;

  return (
    <aside className="relative z-20 flex w-full flex-col border-b border-[var(--line)] bg-white/55 lg:w-[300px] lg:shrink-0 lg:border-b-0 lg:border-r">
      <div className="border-b border-[var(--line)] px-5 py-6">
        <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[var(--teal-dark)]">
          {t(uiCopy.progress)}
        </p>
        <h2 className="mt-2 font-[family-name:var(--font-display)] text-xl leading-snug text-[var(--navy)]">
          {t(courseMeta.title)}
        </h2>
        <p className="mt-2 text-sm leading-relaxed text-[var(--muted)]">
          {t(courseMeta.theme)}
        </p>

        <div className="mt-5">
          <div className="mb-2 flex items-center justify-between text-xs text-[var(--muted)]">
            <span>
              {studioPassedCount} {t(uiCopy.of)} {studioSessions.length} {t(uiCopy.pass)}
            </span>
            <span>{pct}%</span>
          </div>
          <div className="h-2 overflow-hidden rounded-full bg-[var(--sky)]">
            <div
              className="h-full rounded-full bg-[linear-gradient(90deg,var(--teal),var(--teal-dark))] transition-all duration-700 ease-out"
              style={{ width: `${pct}%` }}
            />
          </div>
          <p className="mt-2.5 text-xs leading-relaxed text-[var(--muted)]">
            {unlockedStudio} / {studioSessions.length} {t(uiCopy.unlocked)}
            {state.unlockedThrough < 1 ? ` · ${t(uiCopy.introLabel)}` : null}
          </p>
        </div>
      </div>

      <nav className="flex-1 overflow-y-auto px-3 py-4" aria-label={t(uiCopy.sessions)}>
        <p className="mb-3 px-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
          {t(uiCopy.sessions)}
        </p>
        <ul className="space-y-2.5">
          {sessions.map((session) => {
            const unlocked = isUnlocked(session.number);
            const sub = getSubmission(session.id);
            const href = `/sessions/${session.id}/`;
            const active =
              pathname === href || pathname === `/sessions/${session.id}`;
            const status = !unlocked
              ? "locked"
              : sub?.status === "pass"
                ? "pass"
                : sub?.status === "fail"
                  ? "fail"
                  : sub?.status === "pending"
                    ? "pending"
                    : "open";

            const itemClass = active
              ? "rounded-xl bg-[var(--navy)] px-3 py-3.5 text-white shadow-[0_12px_28px_-18px_rgba(26,58,92,0.9)]"
              : unlocked
                ? "rounded-xl px-3 py-3.5 transition-colors hover:bg-[var(--mint)]"
                : "cursor-not-allowed rounded-xl px-3 py-3.5 opacity-55";

            const content = (
              <span className="flex gap-3">
                <StatusDot status={status} />
                <span className="min-w-0">
                  <span
                    className={`block text-[11px] font-medium ${
                      active ? "text-white/70" : "text-[var(--muted)]"
                    }`}
                  >
                    {sessionListLabel(session, t)}
                  </span>
                  <span
                    className={`mt-1.5 block text-sm leading-relaxed ${
                      active
                        ? "text-white"
                        : unlocked
                          ? "text-[var(--navy)]"
                          : "text-[var(--muted)]"
                    }`}
                  >
                    {t(session.title)}
                  </span>
                  <span className="mt-2 flex flex-wrap gap-1.5">
                    {session.wildPhases.map((phase) => (
                      <span
                        key={phase}
                        className={`rounded px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide ${
                          active
                            ? "bg-white/15 text-white"
                            : "bg-[var(--mint)] text-[var(--teal-dark)]"
                        }`}
                      >
                        {t(uiCopy.phases[phase])}
                      </span>
                    ))}
                  </span>
                </span>
              </span>
            );

            return (
              <li key={session.id}>
                {unlocked ? (
                  <StaticLink href={href} className={`block ${itemClass}`}>
                    {content}
                  </StaticLink>
                ) : (
                  <div className={itemClass} title={t(uiCopy.locked)}>
                    {content}
                  </div>
                )}
              </li>
            );
          })}
        </ul>

        <p className="mb-3 mt-8 px-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
          {t(galleryCopy.resources)}
        </p>
        <ul className="space-y-2.5">
          <li>
            <StaticLink
              href="/resources/"
              className={`block rounded-xl px-3 py-3.5 transition-colors ${
                pathname === "/resources" || pathname === "/resources/"
                  ? "bg-[var(--navy)] text-white shadow-[0_12px_28px_-18px_rgba(26,58,92,0.9)]"
                  : "hover:bg-[var(--mint)]"
              }`}
            >
              <span
                className={`block text-[11px] font-medium ${
                  pathname.startsWith("/resources")
                    ? "text-white/70"
                    : "text-[var(--muted)]"
                }`}
              >
                {t(hubUiCopy.kicker)}
              </span>
              <span
                className={`mt-1.5 block text-sm leading-relaxed ${
                  pathname.startsWith("/resources")
                    ? "text-white"
                    : "text-[var(--navy)]"
                }`}
              >
                {t(hubUiCopy.nav)}
              </span>
            </StaticLink>
          </li>
          <li>
            <StaticLink
              href="/gallery/"
              className={`block rounded-xl px-3 py-3.5 transition-colors ${
                pathname === "/gallery" || pathname === "/gallery/"
                  ? "bg-[var(--navy)] text-white shadow-[0_12px_28px_-18px_rgba(26,58,92,0.9)]"
                  : "hover:bg-[var(--mint)]"
              }`}
            >
              <span
                className={`block text-[11px] font-medium ${
                  pathname.startsWith("/gallery")
                    ? "text-white/70"
                    : "text-[var(--muted)]"
                }`}
              >
                {t(galleryCopy.kicker)}
              </span>
              <span
                className={`mt-1.5 block text-sm leading-relaxed ${
                  pathname.startsWith("/gallery")
                    ? "text-white"
                    : "text-[var(--navy)]"
                }`}
              >
                {t(galleryCopy.nav)}
              </span>
            </StaticLink>
          </li>
        </ul>
      </nav>
    </aside>
  );
}
