"use client";

import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useStudentAuth } from "@/lib/studentAuth";
import { ChatHeaderButton } from "./ChatDrawer";
import { StaticLink } from "./StaticLink";

export function TopBar() {
  const { locale, setLocale, t } = useAppUi();
  const { isAdmin } = useStudentAuth();

  return (
    <header className="sticky top-0 z-40 border-b border-[var(--line)] bg-[color-mix(in_srgb,var(--bg)_88%,transparent)] backdrop-blur-md">
      <div className="mx-auto flex min-h-14 max-w-[1400px] items-center justify-between gap-1.5 px-2 py-1 sm:gap-3 sm:px-6 sm:py-1.5">
        <StaticLink href="/" className="group flex min-w-0 items-center gap-2.5">
          <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--navy)] text-sm font-semibold text-white shadow-[0_8px_20px_-12px_rgba(26,58,92,0.8)] transition-transform duration-300 group-hover:scale-105">
            ATH
          </span>
          <span className="hidden min-w-0 truncate sm:block">
            <span className="block text-[11px] font-medium uppercase tracking-[0.14em] text-[var(--teal-dark)]">
              {t(uiCopy.brand)}
            </span>
            <span className="block truncate text-sm font-semibold text-[var(--navy)]">
              Online Prep Course
            </span>
          </span>
        </StaticLink>

        <div className="flex items-center gap-2 sm:gap-3">
          <ChatHeaderButton />

          <span
            className="hidden max-w-[9rem] truncate rounded-full bg-[var(--mint)] px-2.5 py-1 text-[11px] font-semibold text-[var(--teal-dark)] sm:inline"
            data-student="sample"
            title={t({
              vi: "Tài khoản mẫu, tự đăng nhập",
              en: "Sample account, signed in automatically",
            })}
          >
            {t({ vi: "Học sinh mẫu", en: "Sample student" })}
          </span>

          <div
            className="flex shrink-0 rounded-full border border-[var(--line)] bg-white/70 p-0.5 text-xs font-medium"
            role="group"
            aria-label={t(uiCopy.languageAria)}
          >
            {(["vi", "en"] as const).map((code) => (
              <button
                key={code}
                type="button"
                onClick={() => setLocale(code)}
                className={`rounded-full px-2 py-1 transition-colors sm:px-2.5 ${
                  locale === code
                    ? "bg-[var(--navy)] text-white"
                    : "text-[var(--muted)] hover:text-[var(--navy)]"
                }`}
              >
                {code.toUpperCase()}
              </button>
            ))}
          </div>

          {isAdmin && (
            <StaticLink
              href="/teacher/"
              className="shrink-0 rounded-full border border-[var(--line)] bg-white/80 px-3 py-1 text-xs font-medium text-[var(--navy)] transition hover:border-[var(--teal)] hover:text-[var(--teal-dark)]"
            >
              {t({ vi: "Giáo viên", en: "Teacher" })}
            </StaticLink>
          )}
        </div>
      </div>
    </header>
  );
}
