"use client";

import Link from "next/link";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";

export function TopBar() {
  const { locale, setLocale, role, setRole, t } = useAppUi();
  const { pendingCount, resetDemo } = useProgress();

  return (
    <header className="sticky top-0 z-40 border-b border-[var(--line)] bg-[color-mix(in_srgb,var(--bg)_88%,transparent)] backdrop-blur-md">
      <div className="mx-auto flex h-14 max-w-[1400px] items-center justify-between gap-3 px-4 sm:px-6">
        <Link href="/" className="group flex min-w-0 items-center gap-2.5">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src="/ath-logo.png"
            alt=""
            width={504}
            height={336}
            className="h-9 w-auto shrink-0 object-contain transition-transform duration-300 group-hover:scale-105 sm:h-10"
            decoding="async"
          />
          <span className="truncate">
            <span className="block text-[11px] font-medium uppercase tracking-[0.14em] text-[var(--teal-dark)]">
              {t(uiCopy.brand)}
            </span>
            <span className="block truncate text-sm font-semibold text-[var(--navy)]">
              Kids · LMS
            </span>
          </span>
        </Link>

        <div className="flex items-center gap-2 sm:gap-3">
          <div
            className="flex rounded-full border border-[var(--line)] bg-white/70 p-0.5 text-xs font-medium"
            role="group"
            aria-label="Language"
          >
            {(["vi", "en"] as const).map((code) => (
              <button
                key={code}
                type="button"
                onClick={() => setLocale(code)}
                className={`rounded-full px-2.5 py-1 transition-colors ${
                  locale === code
                    ? "bg-[var(--navy)] text-white"
                    : "text-[var(--muted)] hover:text-[var(--navy)]"
                }`}
              >
                {code.toUpperCase()}
              </button>
            ))}
          </div>

          <div
            className="flex rounded-full border border-[var(--line)] bg-white/70 p-0.5 text-xs font-medium"
            role="group"
            aria-label="Role"
          >
            <button
              type="button"
              onClick={() => setRole("learner")}
              className={`rounded-full px-2.5 py-1 transition-colors ${
                role === "learner"
                  ? "bg-[var(--teal)] text-white"
                  : "text-[var(--muted)] hover:text-[var(--navy)]"
              }`}
            >
              {t(uiCopy.roleLearner)}
            </button>
            <button
              type="button"
              onClick={() => setRole("teacher")}
              className={`relative rounded-full px-2.5 py-1 transition-colors ${
                role === "teacher"
                  ? "bg-[var(--teal)] text-white"
                  : "text-[var(--muted)] hover:text-[var(--navy)]"
              }`}
            >
              {t(uiCopy.roleTeacher)}
              {pendingCount > 0 && (
                <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-[var(--accent)] px-1 text-[10px] font-bold text-white">
                  {pendingCount}
                </span>
              )}
            </button>
          </div>

          {role === "teacher" && (
            <Link
              href="/teacher"
              className="hidden rounded-full border border-[var(--line)] bg-white/80 px-3 py-1 text-xs font-medium text-[var(--navy)] transition hover:border-[var(--teal)] hover:text-[var(--teal-dark)] sm:inline-flex"
            >
              {t(uiCopy.teacherQueue)}
            </Link>
          )}

          <button
            type="button"
            onClick={resetDemo}
            className="hidden text-xs text-[var(--muted)] underline-offset-2 hover:text-[var(--navy)] hover:underline sm:inline"
          >
            {t(uiCopy.resetDemo)}
          </button>
        </div>
      </div>
    </header>
  );
}
