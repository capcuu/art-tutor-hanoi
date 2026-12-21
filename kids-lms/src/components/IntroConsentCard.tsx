"use client";

import { useEffect, useState, type FormEvent } from "react";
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
  const canSaveLocally = !signedIn || unavailable;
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
      setSavedLocally(false);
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

  async function onConfirm() {
    if (!choice || busy) return;
    setError("");
    setBusy(true);
    try {
      if (signedIn && !unavailable) {
        const saved = await saveMediaConsent(choice);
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
        return;
      }
      if (!canSaveLocally) {
        setError(t(uiCopy.introConsentNeedSignIn));
        return;
      }
      const at = new Date().toISOString();
      if (!writeLocalConsent({ consent: choice, at })) {
        setError(t(uiCopy.introConsentSaveFailed));
        return;
      }
      setSavedConsent(choice);
      setSavedAt(at);
      setSavedLocally(true);
      confirmIntroPassed();
    } catch {
      setError(t(uiCopy.introConsentSaveFailed));
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/85 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
        {t(uiCopy.introConsentTitle)}
      </h2>
      <p className="mt-3 text-sm leading-7 text-[var(--ink)] sm:text-base">
        {t(uiCopy.introConsentBody)}
      </p>

      {role === "learner" && authStatus === "loading" ? (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p>
      ) : null}

      {role === "learner" && authStatus === "out" ? (
        <form className="mt-4 max-w-sm space-y-3" onSubmit={(event) => void onLogin(event)}>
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
                onChange={() => {
                  setChoice(option.value);
                  setError("");
                }}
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

      <div className="mt-5 flex flex-wrap items-center gap-3">
        <button
          type="button"
          disabled={!choice || busy}
          onClick={() => void onConfirm()}
          className={chooseButtonClass}
        >
          {busy ? t(uiCopy.introConsentSaving) : t(uiCopy.introConsentConfirm)}
        </button>
        {!choice ? (
          <p className="text-sm text-[var(--muted)]">{t(uiCopy.introConsentPickFirst)}</p>
        ) : null}
      </div>

      {error ? <p className="mt-3 text-sm text-[var(--danger)]">{error}</p> : null}

      {savedConsent && savedAt ? (
        <div className="mt-5 rounded-xl bg-[var(--sky)]/70 px-4 py-3">
          <p className="text-sm text-[var(--navy)]">
            {t(uiCopy.introConsentSaved)}: {consentLabel(savedConsent, t)} ·{" "}
            {new Date(savedAt).toLocaleString()}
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
    </section>
  );
}
