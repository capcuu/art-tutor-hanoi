"use client";

import { useState, type FormEvent } from "react";
import { useAppUi } from "@/lib/i18n";
import { useStudentAuth } from "@/lib/studentAuth";
import { StaticLink } from "./StaticLink";
import { TeacherQueue } from "./TeacherQueue";

const copy = {
  title: { vi: "Online Prep Course · Giáo viên", en: "Online Prep Course · Teacher" },
  studentSite: { vi: "Trang học viên", en: "Student site" },
  logout: { vi: "Đăng xuất", en: "Sign out" },
  loginTitle: { vi: "Đăng nhập giáo viên", en: "Teacher sign in" },
  loginHint: {
    vi: "Chỉ tài khoản quản trị (admin) mới vào được trang giáo viên.",
    en: "Only the admin account can open the teacher page.",
  },
  username: { vi: "Tên đăng nhập", en: "Username" },
  password: { vi: "Mật khẩu", en: "Password" },
  submit: { vi: "Đăng nhập", en: "Sign in" },
  submitting: { vi: "Đang đăng nhập…", en: "Signing in…" },
  wrong: { vi: "Sai tên đăng nhập hoặc mật khẩu.", en: "Wrong username or password." },
  unavailable: {
    vi: "Không kết nối được máy chủ. Vui lòng thử lại.",
    en: "Could not reach the server. Please try again.",
  },
  studentBlocked: {
    vi: "Tài khoản học viên không có quyền vào trang giáo viên.",
    en: "Student accounts cannot access the teacher page.",
  },
  notAdmin: {
    vi: "Tài khoản này không phải tài khoản giáo viên (admin).",
    en: "This account is not a teacher (admin) account.",
  },
  signOutStudent: { vi: "Đăng xuất tài khoản học viên", en: "Sign out student account" },
  loading: { vi: "Đang kiểm tra đăng nhập…", en: "Checking sign-in…" },
};

export function TeacherPortal() {
  const { locale, setLocale, t } = useAppUi();
  const { status, student, isAdmin, unavailable, login, logout } = useStudentAuth();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState<"wrong" | "unavailable" | "notAdmin" | null>(null);
  const [busy, setBusy] = useState(false);

  const studentSignedIn = status === "in" && !isAdmin;

  async function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (busy) return;
    setBusy(true);
    setError(null);
    const result = await login(username.trim(), password);
    setBusy(false);
    setPassword("");
    if (result !== "ok") {
      setError(result === "unavailable" ? "unavailable" : "wrong");
    }
  }

  async function onLogout() {
    await logout();
    setUsername("");
    setPassword("");
    setError(null);
  }

  return (
    <div className="flex min-h-screen flex-col">
      <header className="sticky top-0 z-40 border-b border-[var(--line)] bg-[color-mix(in_srgb,var(--bg)_88%,transparent)] backdrop-blur-md">
        <div className="mx-auto flex min-h-14 max-w-[1100px] flex-wrap items-center justify-between gap-2 px-4 py-1.5 sm:px-6">
          <div className="flex min-w-0 items-center gap-2.5">
            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--navy)] text-sm font-semibold text-white">
              ATH
            </span>
            <span className="truncate text-sm font-semibold text-[var(--navy)]">{t(copy.title)}</span>
          </div>
          <div className="flex items-center gap-2 sm:gap-3">
            <div
              className="flex shrink-0 rounded-full border border-[var(--line)] bg-white/70 p-0.5 text-xs font-medium"
              role="group"
              aria-label={locale === "vi" ? "Ngôn ngữ" : "Language"}
            >
              {(["vi", "en"] as const).map((code) => (
                <button
                  key={code}
                  type="button"
                  onClick={() => setLocale(code)}
                  className={`rounded-full px-2 py-1 transition-colors sm:px-2.5 ${
                    locale === code ? "bg-[var(--navy)] text-white" : "text-[var(--muted)] hover:text-[var(--navy)]"
                  }`}
                >
                  {code.toUpperCase()}
                </button>
              ))}
            </div>
            <StaticLink
              href="/"
              className="rounded-full border border-[var(--line)] bg-white/80 px-3 py-1 text-xs font-medium text-[var(--navy)] transition hover:border-[var(--teal)] hover:text-[var(--teal-dark)]"
            >
              {t(copy.studentSite)}
            </StaticLink>
            {isAdmin && student ? (
              <>
                <span className="hidden rounded-full bg-[var(--mint)] px-2.5 py-1 text-[11px] font-semibold text-[var(--teal-dark)] sm:inline">
                  {student.username}
                </span>
                <button
                  type="button"
                  onClick={() => void onLogout()}
                  className="rounded-full bg-[var(--navy)] px-3 py-1 text-xs font-semibold text-white"
                >
                  {t(copy.logout)}
                </button>
              </>
            ) : null}
          </div>
        </div>
      </header>

      <main className="mx-auto w-full max-w-[1100px] flex-1 px-4 py-8 sm:px-6 lg:py-10">
        {status === "loading" ? (
          <p className="text-center text-sm text-[var(--muted)]">{t(copy.loading)}</p>
        ) : isAdmin ? (
          <TeacherQueue />
        ) : (
          <div className="mx-auto max-w-sm rounded-2xl border border-[var(--line)] bg-white/85 p-6 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)] sm:p-8">
            <h1 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
              {t(copy.loginTitle)}
            </h1>
            <p className="mt-2 text-sm text-[var(--muted)]">{t(copy.loginHint)}</p>

            {studentSignedIn ? (
              <div className="mt-4 rounded-xl border border-[var(--danger)]/30 bg-[var(--danger)]/5 px-4 py-3 text-sm text-[var(--navy)]">
                <p role="alert">{t(copy.studentBlocked)}</p>
                {student ? (
                  <p className="mt-1 text-xs text-[var(--muted)]">{student.username}</p>
                ) : null}
                <button
                  type="button"
                  onClick={() => void onLogout()}
                  className="mt-2 rounded-full border border-[var(--line)] bg-white px-3 py-1 text-xs font-semibold text-[var(--navy)]"
                >
                  {t(copy.signOutStudent)}
                </button>
              </div>
            ) : null}

            <form className="mt-5 space-y-3" onSubmit={(event) => void onSubmit(event)}>
              <label htmlFor="teacher-username" className="block text-xs font-semibold text-[var(--navy)]">
                {t(copy.username)}
                <input
                  id="teacher-username"
                  name="username"
                  autoComplete="username"
                  value={username}
                  onChange={(event) => setUsername(event.target.value)}
                  className="mt-1 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
                />
              </label>
              <label htmlFor="teacher-password" className="block text-xs font-semibold text-[var(--navy)]">
                {t(copy.password)}
                <input
                  id="teacher-password"
                  name="password"
                  type="password"
                  autoComplete="current-password"
                  value={password}
                  onChange={(event) => setPassword(event.target.value)}
                  className="mt-1 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
                />
              </label>
              {error ? (
                <p role="alert" className="text-sm text-[var(--danger)]">
                  {t(error === "wrong" ? copy.wrong : error === "notAdmin" ? copy.notAdmin : copy.unavailable)}
                </p>
              ) : unavailable ? (
                <p role="alert" className="text-sm text-[var(--danger)]">
                  {t(copy.unavailable)}
                </p>
              ) : null}
              <button
                type="submit"
                disabled={busy || username.trim() === "" || password === ""}
                className="w-full rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60"
              >
                {busy ? t(copy.submitting) : t(copy.submit)}
              </button>
            </form>
          </div>
        )}
      </main>
    </div>
  );
}
