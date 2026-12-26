"use client";

import { useState, type FormEvent } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useStudentAuth } from "@/lib/studentAuth";

const fieldClass =
  "mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2";

const signInButtonClass =
  "rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:shadow-none disabled:hover:bg-[var(--muted)]";

const contactButtonClass =
  "inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--teal)]/40";

/** Same channels as the Intro consent card ("Contact to register"). */
const contactChannels = [
  {
    key: "whatsapp",
    label: "WhatsApp",
    href: "https://wa.me/84988288302",
    external: true,
    aria: uiCopy.introContactWhatsapp,
    className: "border-[#25D366]/50 bg-[#25D366]/10 text-[#128C4B] hover:bg-[#25D366]/20",
    dotClass: "bg-[#25D366]",
  },
  {
    key: "zalo",
    label: "Zalo",
    href: "https://zalo.me/84988288302",
    external: true,
    aria: uiCopy.introContactZalo,
    className: "border-[#0068FF]/40 bg-[#0068FF]/10 text-[#0068FF] hover:bg-[#0068FF]/15",
    dotClass: "bg-[#0068FF]",
  },
  {
    key: "kakao",
    label: "Kakao",
    href: "tel:+84988288302",
    external: false,
    aria: uiCopy.introContactKakao,
    className: "border-[#F5D400] bg-[#FEE500]/40 text-[#3C1E1E] hover:bg-[#FEE500]/70",
    dotClass: "bg-[#F7D900]",
  },
] as const;

/**
 * Home page footer card: student sign-in (same shared student session as the rest
 * of the app via useStudentAuth) on the left, registration contact buttons on the right.
 */
export function HomeLoginContact() {
  const { t } = useAppUi();
  const { status, student, login, logout } = useStudentAuth();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [loginError, setLoginError] = useState(false);
  const [serverError, setServerError] = useState(false);
  const [loginBusy, setLoginBusy] = useState(false);

  const signedIn = status === "in" && student !== null;

  async function onLogin(event: FormEvent) {
    event.preventDefault();
    if (loginBusy) return;
    setLoginError(false);
    setServerError(false);
    setLoginBusy(true);
    const result = await login(username.trim(), password);
    setLoginBusy(false);
    if (result !== "ok") {
      if (result === "invalid") setLoginError(true);
      else setServerError(true);
      return;
    }
    setPassword("");
  }

  return (
    <section
      aria-labelledby="home-login-title"
      className="animate-rise rounded-2xl border border-[var(--line)] bg-white/85 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)] sm:p-6"
    >
      <div className="grid gap-6 md:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] md:items-start md:gap-8">
        <div>
          <h2
            id="home-login-title"
            className="font-[family-name:var(--font-display)] text-2xl leading-snug text-[var(--navy)]"
          >
            {t(uiCopy.homeLoginTitle)}
          </h2>

          {status === "loading" ? (
            <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.homeAuthChecking)}</p>
          ) : null}

          {signedIn ? (
            <div className="mt-4 flex flex-wrap items-center gap-3">
              <p className="text-sm font-semibold text-[var(--navy)]">
                {t(uiCopy.threadHello)} {student.displayName || student.username}
              </p>
              <button
                type="button"
                onClick={() => void logout()}
                className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
              >
                {t(uiCopy.threadSignOut)}
              </button>
            </div>
          ) : null}

          {status === "out" ? (
            <form className="mt-4 max-w-sm space-y-3" onSubmit={(event) => void onLogin(event)}>
              <p className="text-sm text-[var(--muted)]">{t(uiCopy.homeLoginHint)}</p>
              <label htmlFor="home-login-username" className="block text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.threadUsername)}
                <input
                  id="home-login-username"
                  name="username"
                  autoComplete="username"
                  value={username}
                  onChange={(event) => {
                    setLoginError(false);
                    setUsername(event.target.value);
                  }}
                  className={fieldClass}
                />
              </label>
              <label htmlFor="home-login-password" className="block text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.threadPassword)}
                <input
                  id="home-login-password"
                  name="password"
                  type="password"
                  autoComplete="current-password"
                  value={password}
                  onChange={(event) => {
                    setLoginError(false);
                    setPassword(event.target.value);
                  }}
                  className={fieldClass}
                />
              </label>
              {loginError ? (
                <p className="text-sm text-[var(--danger)]">{t(uiCopy.threadSignInFailed)}</p>
              ) : null}
              {serverError ? (
                <p className="text-sm text-[var(--danger)]">{t(uiCopy.threadLoadFailed)}</p>
              ) : null}
              <button type="submit" disabled={loginBusy} className={signInButtonClass}>
                {t(uiCopy.threadSignIn)}
              </button>
            </form>
          ) : null}
        </div>

        <aside
          aria-labelledby="home-contact-title"
          className="rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-4 md:mt-1"
        >
          <p id="home-contact-title" className="text-sm font-semibold text-[var(--navy)]">
            {t(uiCopy.introContactTitle)}
          </p>
          <div className="mt-3 flex flex-wrap gap-2.5">
            {contactChannels.map((channel) => (
              <a
                key={channel.key}
                href={channel.href}
                aria-label={t(channel.aria)}
                {...(channel.external ? { target: "_blank", rel: "noopener noreferrer" } : {})}
                className={contactButtonClass + " " + channel.className}
              >
                <span aria-hidden="true" className={"h-2.5 w-2.5 rounded-full " + channel.dotClass} />
                {channel.label}
              </a>
            ))}
          </div>
        </aside>
      </div>
    </section>
  );
}
