"use client";

import { useEffect, useRef, useState, type FormEvent } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { useSessionAccess } from "@/lib/sessionAccess";
import { useStudentAuth } from "@/lib/studentAuth";
import { saveMediaConsent, type MediaConsent } from "@/lib/threadServer";
import { StaticLink } from "./StaticLink";

const LOCAL_CONSENT_KEY = "kids-lms-intro-media-consent";

const fieldClass =
  "mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2";

const chooseButtonClass =
  "rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:shadow-none disabled:hover:bg-[var(--muted)]";

type LocalConsent = {
  consent: MediaConsent;
  at: string;
};

function parseConsent(value: unknown): MediaConsent | null {
  if (value === "agree" || value === "disagree") return value;
  return null;
}

function readLocalConsent(): LocalConsent | null {
  try {
    const raw = localStorage.getItem(LOCAL_CONSENT_KEY);
    if (!raw) return null;
    const parsed = JSON.parse(raw) as { consent?: unknown; at?: unknown };
    const consent = parseConsent(parsed.consent);
    if (!consent || typeof parsed.at !== "string" || parsed.at.length < 1) return null;
    return { consent, at: parsed.at };
  } catch {
    return null;
  }
}

function writeLocalConsent(next: LocalConsent): boolean {
  try {
    localStorage.setItem(LOCAL_CONSENT_KEY, JSON.stringify(next));
    return true;
  } catch {
    return false;
  }
}

function consentLabel(
  consent: MediaConsent,
  t: (copy: { vi: string; en: string }) => string,
): string {
  return consent === "agree" ? t(uiCopy.introConsentAgree) : t(uiCopy.introConsentDisagree);
}

const contactButtonClass =
  "inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--teal)]/40";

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

/** Registration contact buttons shown beside the signed-out student sign-in form. */
function IntroContactButtons({ t }: { t: (copy: { vi: string; en: string }) => string }) {
  return (
    <aside
      aria-labelledby="intro-contact-title"
      className="rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-4 md:mt-1"
    >
      <p id="intro-contact-title" className="text-sm font-semibold text-[var(--navy)]">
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
  );
}

/** Unlock Session 1 when a signed-in student's server consent is already saved. */
export function IntroConsentProgressSync() {
  const { status, student, unavailable } = useStudentAuth();
  const { confirmIntroPassed, hydrated } = useProgress();

  useEffect(() => {
    if (!hydrated || status === "loading") return;
    if (status === "in" && student?.mediaConsent) {
      confirmIntroPassed();
      return;
    }
    if ((status === "out" || unavailable) && readLocalConsent()) {
      confirmIntroPassed();
    }
  }, [confirmIntroPassed, hydrated, status, student?.mediaConsent, unavailable]);

  return null;
}

export function IntroConsentCard() {
  const { t, role } = useAppUi();
  const { confirmIntroPassed } = useProgress();
  const {
    status: authStatus,
    student,
    unavailable,
    login,
    logout,
    markSignedOut,
    replaceStudent,
  } = useStudentAuth();
  const [choice, setChoice] = useState<MediaConsent | null>(null);
  const [savedConsent, setSavedConsent] = useState<MediaConsent | null>(null);
  const [savedAt, setSavedAt] = useState<string | null>(null);
  const [savedLocally, setSavedLocally] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [loginError, setLoginError] = useState(false);
  const [loginBusy, setLoginBusy] = useState(false);

  const signedIn = authStatus === "in" && student !== null;
  const access = useSessionAccess();
  const session1Open =
    access.authReady && access.isUnlocked({ id: "session-1", isIntro: false });

  useEffect(() => {
    if (authStatus === "loading") return;
    if (signedIn && student.mediaConsent) {
      setChoice(student.mediaConsent);
      setSavedConsent(student.mediaConsent);
      setSavedAt(student.mediaConsentAt);
      setSavedLocally(false);
      confirmIntroPassed();
      return;
    }
    if (signedIn) {
      // Signed in but no server record yet: show the choice saved on this device, if any.
      const pendingLocal = readLocalConsent();
      if (pendingLocal) {
        setChoice((prev) => prev ?? pendingLocal.consent);
        setSavedConsent((prev) => prev ?? pendingLocal.consent);
        setSavedAt((prev) => prev ?? pendingLocal.at);
        setSavedLocally(true);
      }
      return;
    }
    const local = readLocalConsent();
    if (!local) return;
    setChoice(local.consent);
    setSavedConsent(local.consent);
    setSavedAt(local.at);
    setSavedLocally(true);
    confirmIntroPassed();
  }, [authStatus, confirmIntroPassed, signedIn, student]);

  async function onLogin(event: FormEvent) {
    event.preventDefault();
    if (loginBusy) return;
    setLoginError(false);
    setLoginBusy(true);
    const result = await login(username.trim(), password);
    setLoginBusy(false);
    if (result !== "ok") {
      if (result === "invalid") setLoginError(true);
      else setError(t(uiCopy.threadLoadFailed));
      return;
    }
    setPassword("");
    setError("");
  }

  const saveSeq = useRef(0);
  /** Student ids for which the local choice was already pushed to the server after sign-in. */
  const syncedFor = useRef<Set<string>>(new Set());
  /** Send a choice to the server for the signed-in student. */
  async function syncToServer(next: MediaConsent, seq: number) {
    setBusy(true);
    try {
      const saved = await saveMediaConsent(next);
      if (seq !== saveSeq.current) return;
      if (!saved.ok) {
        if (saved.reason === "login") markSignedOut();
        setError(t(uiCopy.introConsentSaveFailed));
        return;
      }
      replaceStudent(saved.data);
      setSavedConsent(saved.data.mediaConsent);
      setSavedAt(saved.data.mediaConsentAt);
      setSavedLocally(false);
      confirmIntroPassed();
    } catch {
      if (seq === saveSeq.current) setError(t(uiCopy.introConsentSaveFailed));
    } finally {
      if (seq === saveSeq.current) setBusy(false);
    }
  }

  /** Selecting Agree / Do not agree saves right away (device + server when signed in). */
  function onSelect(next: MediaConsent) {
    setChoice(next);
    setError("");
    const seq = ++saveSeq.current;
    const at = new Date().toISOString();
    const wrote = writeLocalConsent({ consent: next, at });
    if (wrote) {
      setSavedConsent(next);
      setSavedAt(at);
      setSavedLocally(true);
      confirmIntroPassed();
    }
    if (signedIn && !unavailable) {
      if (student) syncedFor.current.add(student.id);
      void syncToServer(next, seq);
      return;
    }
    setBusy(false);
    if (!wrote) setError(t(uiCopy.introConsentSaveFailed));
  }

  // After signing in without a server record yet, push the choice already saved on this device.
  useEffect(() => {
    if (!signedIn || !student || unavailable || student.mediaConsent) return;
    if (syncedFor.current.has(student.id)) return;
    const pending = choice ?? readLocalConsent()?.consent ?? null;
    if (!pending) return;
    syncedFor.current.add(student.id);
    const seq = ++saveSeq.current;
    void syncToServer(pending, seq);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [choice, signedIn, student, unavailable]);

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/85 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
        {t(uiCopy.introConsentTitle)}
      </h2>
      <p className="mt-3 text-sm leading-7 text-[var(--ink)] sm:text-base">
        {t(uiCopy.introConsentBody)}
      </p>

      <fieldset className="mt-5 space-y-3">
        <legend className="sr-only">{t(uiCopy.introConsentTitle)}</legend>
        {(
          [
            {
              value: "agree" as const,
              title: uiCopy.introConsentAgree,
              detail: uiCopy.introConsentAgreeDetail,
            },
            {
              value: "disagree" as const,
              title: uiCopy.introConsentDisagree,
              detail: uiCopy.introConsentDisagreeDetail,
            },
          ] as const
        ).map((option) => {
          const selected = choice === option.value;
          return (
            <label
              key={option.value}
              className={`flex cursor-pointer gap-3 rounded-2xl border px-4 py-4 transition ${
                selected
                  ? "border-[var(--teal)] bg-[var(--mint)]/70"
                  : "border-[var(--line)] bg-white/80 hover:border-[var(--teal)]/50"
              }`}
            >
              <input
                type="radio"
                name="intro-media-consent"
                value={option.value}
                checked={selected}
                onChange={() => onSelect(option.value)}
                className="mt-1 h-4 w-4 accent-[var(--teal)]"
              />
              <span>
                <span className="block text-sm font-semibold text-[var(--navy)]">
                  {t(option.title)}
                </span>
                <span className="mt-1 block text-sm leading-6 text-[var(--ink)]">
                  {t(option.detail)}
                </span>
              </span>
            </label>
          );
        })}
      </fieldset>

      {savedConsent && savedAt ? (
        <div className="mt-5 rounded-xl bg-[var(--sky)]/70 px-4 py-3">
          <p className="text-sm text-[var(--navy)]">
            {t(uiCopy.introConsentSaved)}: {consentLabel(savedConsent, t)} ·{" "}
            {new Intl.DateTimeFormat("en-GB", { day: "numeric", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit", hour12: false }).format(new Date(savedAt))}
            {savedLocally ? ` · ${t(uiCopy.introConsentSavedLocal)}` : ""}
          </p>
          {session1Open ? (
            <StaticLink
              href="/sessions/session-1"
              className="mt-2 inline-flex text-sm font-semibold text-[var(--teal-dark)] hover:underline"
            >
              {t(uiCopy.introConsentOpenSession1)} →
            </StaticLink>
          ) : (
            <p className="mt-2 text-sm text-[var(--muted)]" aria-disabled="true">
              🔒 {t({ vi: "Đăng nhập để mở Buổi 1", en: "Sign in to open Session 1" })}
            </p>
          )}
        </div>
      ) : null}

      {busy ? (
        <p className="mt-3 text-sm text-[var(--muted)]">{t(uiCopy.introConsentSaving)}</p>
      ) : null}

      {error ? <p className="mt-3 text-sm text-[var(--danger)]">{error}</p> : null}

      {role === "learner" && authStatus === "loading" ? (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p>
      ) : null}

      {role === "learner" && authStatus === "out" ? (
        <div className="mt-4 grid gap-4 md:grid-cols-[minmax(0,24rem)_minmax(0,1fr)] md:items-start md:gap-6">
        <form className="max-w-sm space-y-3" onSubmit={(event) => void onLogin(event)}>
          <p className="text-sm text-[var(--muted)]">{t(uiCopy.introConsentSignInHint)}</p>
          <label htmlFor="intro-consent-username" className="block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.threadUsername)}
            <input
              id="intro-consent-username"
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
          <label htmlFor="intro-consent-password" className="block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.threadPassword)}
            <input
              id="intro-consent-password"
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
          <button type="submit" disabled={loginBusy} className={chooseButtonClass}>
            {t(uiCopy.threadSignIn)}
          </button>
        </form>
          <IntroContactButtons t={t} />
        </div>
      ) : null}

      {role === "learner" && signedIn ? (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <p className="text-sm font-semibold text-[var(--navy)]">
            {t(uiCopy.threadHello)} {student.displayName}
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

    </section>
  );
}
