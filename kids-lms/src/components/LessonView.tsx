"use client";

import { useMemo, useState, type FormEvent } from "react";
import { bookingConfig } from "@/data/bookingConfig";
import {
  session6Frames,
  session6StudentSteps,
  session6TeacherFeedbackNote,
  sessionListLabel,
  sessions,
  uiCopy,
} from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useSessionAccess } from "@/lib/sessionAccess";
import { useStudentAuth } from "@/lib/studentAuth";
import {
  briefPageUrl,
  contestPageUrl,
  judgingCriteriaFromHub,
  rulesItems,
  rulesSourceNote,
  rulesTitle,
  sessionsWithResourceBank,
  termsPageUrl,
} from "@/lib/resources";
import { usesSubmissionThread } from "@/lib/submissionThread";
import type { SessionContent } from "@/lib/types";
import { ArtworkLightbox, type LightboxSlide } from "./ArtworkLightbox";
import { SessionResourceBank } from "./ResourceHub";
import { Session1Quiz } from "./Session1Quiz";
import { Session2TheoryGuide } from "./Session2TheoryGuide";
import { Session6BookingCard } from "./Session6BookingCard";
import { StaticLink } from "./StaticLink";
import { IntroConsentCard } from "./IntroConsentCard";
import { TeacherGradePanel } from "./TeacherGradePanel";
import { UploadPanel } from "./UploadPanel";
import { WinningGallery } from "./WinningGallery";

const GALLERY_STRIP_SESSIONS = new Set([
  "session-1",
  "session-2",
  "session-3",
  "session-4",
  "session-5",
  "session-6",
]);

const RUBRIC_NUDGE_SESSIONS = new Set(["session-3", "session-5"]);

type Props = {
  session: SessionContent;
};

export function LessonView({ session }: Props) {
  const { t, locale } = useAppUi();
  const access = useSessionAccess();
  const [lightboxIndex, setLightboxIndex] = useState<number | null>(null);
  const isStudio = !session.isIntro && session.number >= 1;
  const checkingAccess = isStudio && !access.authReady;
  const lockReason = access.lockReason(session);
  const unlocked = lockReason === null;
  const prev = sessions.find((s) => s.number === session.number - 1);
  const next = sessions.find((s) => s.number === session.number + 1);
  const nextUnlocked = next ? access.isUnlocked(next) : false;
  const prevUnlocked = prev ? access.isUnlocked(prev) : false;
  const artworkSlides: LightboxSlide[] = useMemo(
    () =>
      session.artworks.map((art, i) => ({
        id: `${session.id}-art-${i}`,
        src: art.url,
        title: t(art.alt),
        credit: art.credit,
        caption: t(art.note),
      })),
    [session.artworks, session.id, t],
  );

  if (checkingAccess) {
    return (
      <div
        className="animate-rise mx-auto max-w-2xl rounded-2xl border border-[var(--line)] bg-white/80 p-8 text-center"
        aria-busy="true"
      >
        <p className="text-sm text-[var(--muted)]">{t({ vi: "Đang tải…", en: "Loading…" })}</p>
      </div>
    );
  }

  if (!unlocked) {
    return <LockedSessionCard session={session} reason={lockReason === "signin" ? "signin" : "previous"} />;
  }

  return (
    <div className="mx-auto max-w-3xl space-y-10">
      <header className="animate-rise">
        <div className="flex flex-wrap items-center gap-2.5">
          <span className="rounded-full bg-[var(--navy)] px-3 py-1 text-xs font-semibold text-white">
            {sessionListLabel(session, t)}
          </span>
          {session.isIntro ? (
            <span className="rounded-full bg-[var(--mint)] px-3 py-1 text-xs font-semibold uppercase tracking-wide text-[var(--teal-dark)]">
              {t(uiCopy.introLabel)}
            </span>
          ) : (
            session.wildPhases.map((phase) => (
              <span
                key={phase}
                className="rounded-full bg-[var(--mint)] px-3 py-1 text-xs font-semibold uppercase tracking-wide text-[var(--teal-dark)]"
              >
                {t(uiCopy.phases[phase])}
              </span>
            ))
          )}
        </div>
        <h1 className="mt-4 font-[family-name:var(--font-display)] text-3xl leading-snug text-[var(--navy)] sm:text-4xl">
          {t(session.title)}
        </h1>
        <p className="mt-3 text-base leading-7 text-[var(--muted)] sm:text-lg sm:leading-8">
          {t(session.subtitle)}
        </p>
        {session.note && (
          <p className="mt-5 rounded-xl border border-[var(--line)] bg-white/70 px-4 py-4 text-sm leading-relaxed text-[var(--navy)]">
            <span className="font-semibold text-[var(--teal-dark)]">
              {t(uiCopy.sessionNote)}:{" "}
            </span>
            {t(session.note)}
          </p>
        )}
      </header>

      {session.videoUrl ? (
        <section className="animate-rise delay-1" aria-label={t(uiCopy.introVideo)}>
          <h2 className="font-[family-name:var(--font-display)] text-2xl leading-snug text-[var(--navy)]">
            {t(uiCopy.introVideo)}
          </h2>
          <video
            key={locale}
            className="mt-4 aspect-video w-full rounded-2xl bg-black"
            controls
            playsInline
            preload="metadata"
            src={session.videoUrl[locale]}
          />
        </section>
      ) : null}

      <section className="animate-rise delay-1">
        <h2 className="font-[family-name:var(--font-display)] text-2xl leading-snug text-[var(--navy)]">
          {t(uiCopy.theory)}
        </h2>
        <ol className="mt-5 space-y-4">
          {session.theory.map((item, i) => {
            const isBriefLink = session.id === "session-1" && i === 0;
            return (
              <li
                key={i}
                className="flex gap-3 text-sm leading-7 text-[var(--ink)] sm:text-base"
              >
                <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[var(--sky)] text-xs font-bold text-[var(--navy)]">
                  {i + 1}
                </span>
                {isBriefLink ? (
                  <a
                    href={briefPageUrl}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="min-w-0 break-words text-[var(--teal-dark)] underline hover:underline"
                  >
                    {t(item)}
                  </a>
                ) : (
                  <span className="whitespace-pre-line">{t(item)}</span>
                )}
              </li>
            );
          })}
        </ol>
        {session.id === "session-2" ? <Session2TheoryGuide /> : null}
      </section>

      {session.isIntro ? (
        <section className="animate-rise space-y-4">
          <div className="rounded-2xl border border-[var(--line)] bg-white/85 px-5 py-5">
            <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
              {rulesTitle(locale)}
            </h2>
            <ol className="mt-4 list-decimal space-y-2 pl-5 text-sm leading-7 text-[var(--ink)]">
              {rulesItems(locale).map((rule, i) => (
                <li key={i}>{rule}</li>
              ))}
            </ol>
            <p className="mt-3 text-[11px] leading-relaxed text-[var(--muted)]">
              {rulesSourceNote(locale)}
            </p>
            <div className="mt-4 flex flex-wrap gap-4">
              <a
                href={termsPageUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
              >
                {t(uiCopy.termsLink)} →
              </a>
              <a
                href={contestPageUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
              >
                Global Canvas →
              </a>
            </div>
          </div>
        </section>
      ) : null}

      {RUBRIC_NUDGE_SESSIONS.has(session.id) ? (
        <section className="animate-rise rounded-2xl border border-[var(--line)] bg-[var(--sky)]/60 px-4 py-4">
          <h2 className="font-[family-name:var(--font-display)] text-lg text-[var(--navy)]">
            {locale === "vi" ? "Nhắc tiêu chí chấm" : "Judging criteria reminder"}
          </h2>
          <ul className="mt-3 list-disc space-y-1.5 pl-5 text-sm leading-6 text-[var(--ink)]">
            {judgingCriteriaFromHub.map((c, i) => (
              <li key={i}>{t(c)}</li>
            ))}
          </ul>
        </section>
      ) : null}

      {session.id === "session-6" ? (
        <section className="animate-rise space-y-4">
          <div className="rounded-2xl border border-[var(--line)] bg-[var(--sky)]/60 px-4 py-4">
            <h2 className="font-[family-name:var(--font-display)] text-lg text-[var(--navy)]">
              {locale === "vi" ? "Quy trình 4 bước" : "4-step process"}
            </h2>
            <ul className="mt-3 space-y-2 text-sm leading-6 text-[var(--ink)]">
              {session6StudentSteps.map((step, i) => (
                <li key={i}>{t(step)}</li>
              ))}
            </ul>
            <p className="mt-4 rounded-xl bg-white/80 px-3 py-2 text-sm font-medium text-[var(--navy)]">
              {t(session6TeacherFeedbackNote)}
            </p>
          </div>
          <div className="grid gap-3 sm:grid-cols-2">
            <div className="rounded-2xl border border-[var(--line)] bg-white/85 px-4 py-4">
              <h3 className="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                {t(session6Frames.aboutArtist.title)}
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-[var(--ink)]">
                {t(session6Frames.aboutArtist.body)}
              </p>
            </div>
            <div className="rounded-2xl border border-[var(--line)] bg-white/85 px-4 py-4">
              <h3 className="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                {t(session6Frames.aboutArtwork.title)}
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-[var(--ink)]">
                {t(session6Frames.aboutArtwork.body)}
              </p>
            </div>
          </div>
        </section>
      ) : null}

      {GALLERY_STRIP_SESSIONS.has(session.id) ? (
        <WinningGallery mode="strip" />
      ) : null}

      {sessionsWithResourceBank.has(session.number) ? (
        <SessionResourceBank sessionNumber={session.number} />
      ) : null}

      {session.artworks.length > 0 ? (
        <section className="animate-rise delay-2">
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.artworks)}
          </h2>
          <div
            className={
              session.artworks.length === 1
                ? "mx-auto mt-4 w-full max-w-[280px]"
                : "mt-4 grid gap-4 sm:grid-cols-2"
            }
          >
            {session.artworks.map((art, i) => {
              const showWhole = art.ageGroup === "all";
              const credit = art.credit.trim();
              const note = t(art.note).trim();
              return (
                <button
                  key={art.url}
                  type="button"
                  onClick={() => setLightboxIndex(i)}
                  className="overflow-hidden rounded-2xl border border-[var(--line)] bg-white/80 text-left transition hover:border-[var(--teal)]"
                >
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img
                    src={art.url}
                    alt={t(art.alt)}
                    className={
                      showWhole
                        ? "w-full bg-white object-contain"
                        : "aspect-[4/3] w-full object-cover transition duration-500 hover:scale-[1.02]"
                    }
                    loading="lazy"
                  />
                  {credit || note ? (
                    <span className="block space-y-1.5 px-3 py-3">
                      {credit ? (
                        <span className="block text-xs text-[var(--muted)]">
                          {t(uiCopy.credit)}: {art.credit}
                        </span>
                      ) : null}
                      {note ? (
                        <span className="block text-sm text-[var(--ink)]">
                          {t(art.note)}
                        </span>
                      ) : null}
                    </span>
                  ) : null}
                </button>
              );
            })}
          </div>
          {lightboxIndex !== null && (
            <ArtworkLightbox
              items={artworkSlides}
              index={lightboxIndex}
              onClose={() => setLightboxIndex(null)}
              onIndex={setLightboxIndex}
              closeLabel={`${t({ vi: "Đóng", en: "Close" })} · Esc`}
              prevLabel={t({ vi: "Trước", en: "Previous" })}
              nextLabel={t({ vi: "Sau", en: "Next" })}
            />
          )}
        </section>
      ) : null}

      <section className="animate-rise delay-2">
        <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
          {session.isIntro ? t(uiCopy.introLabel) : t(uiCopy.examples)}
        </h2>
        <div className="mt-3">
          <div className="rounded-xl border border-[var(--line)] bg-white/70 px-4 py-3">
            <p className="text-sm text-[var(--ink)]">
              {t(session.examples)}
            </p>
            <p className="mt-2 text-xs text-[var(--muted)]">
              {t(uiCopy.difficulty)}: {t(session.difficulty)}
            </p>
          </div>
        </div>
      </section>

      <section className="animate-rise delay-3 rounded-2xl bg-[var(--navy)] px-5 py-5 text-white shadow-[0_24px_48px_-28px_rgba(26,58,92,0.7)]">
        <h2 className="font-[family-name:var(--font-display)] text-2xl">
          {t(uiCopy.exercise)}
        </h2>
        {session.id === "session-1" ? (
          <Session1Quiz />
        ) : (
          <>
            <p className="mt-2 text-sm leading-relaxed text-white/90 sm:text-base">
              {t(session.exercise)}
            </p>
            {session.demoVideo ? (
              <div className="mt-4">
                <p className="text-sm font-semibold text-white/95">
                  {t(session.demoVideo.label)}
                </p>
                <div className="mx-auto mt-3 w-full max-w-[360px]">
                  <video
                    key={locale}
                    className="aspect-[9/16] w-full rounded-xl bg-black/40"
                    controls
                    playsInline
                    preload="metadata"
                    poster={session.demoVideo.poster[locale]}
                    src={session.demoVideo.url[locale]}
                  />
                </div>
              </div>
            ) : null}
          </>
        )}
      </section>

      {session.id === bookingConfig.session6LessonId ? <Session6BookingCard /> : null}
      {session.id === "session-intro" ? (
        <IntroConsentCard />
      ) : (
        <>
          <UploadPanel sessionId={session.id} />
          {usesSubmissionThread(session.id) ? null : (
            <TeacherGradePanel sessionId={session.id} />
          )}
        </>
      )}

      <nav className="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] pt-6">
        {prev && prevUnlocked ? (
          <StaticLink
            href={`/sessions/${prev.id}`}
            className="text-sm font-medium text-[var(--teal-dark)] hover:underline"
          >
            ← {t(uiCopy.prevSession)}
          </StaticLink>
        ) : prev ? (
          <span className="text-sm text-[var(--muted)]" aria-disabled="true">
            🔒 {t(uiCopy.prevSession)}
          </span>
        ) : (
          <span />
        )}
        {next && nextUnlocked ? (
          <StaticLink
            href={`/sessions/${next.id}`}
            className="rounded-full bg-[var(--teal)] px-4 py-2 text-sm font-semibold text-white"
          >
            {t(uiCopy.nextSession)} →
          </StaticLink>
        ) : next ? (
          <span className="text-sm text-[var(--muted)]" aria-disabled="true" title={t(uiCopy.locked)}>
            🔒 {t(uiCopy.nextSession)} · {t(uiCopy.locked)}
          </span>
        ) : null}
      </nav>
    </div>
  );
}

function LockedSessionCard({
  session,
  reason,
}: {
  session: SessionContent;
  reason: "signin" | "previous";
}) {
  const { t } = useAppUi();
  const { login } = useStudentAuth();
  const access = useSessionAccess();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<"" | "invalid" | "unavailable">("");
  const target = access.highestUnlocked;

  async function onLogin(event: FormEvent) {
    event.preventDefault();
    if (busy) return;
    setError("");
    setBusy(true);
    const result = await login(username.trim(), password);
    setBusy(false);
    if (result !== "ok") {
      setError(result);
      return;
    }
    setPassword("");
  }

  const previousNumber = session.number - 1;
  const message =
    reason === "signin"
      ? session.number === 1
        ? t({
            vi: "Buổi học này đang khóa. Đăng nhập để bắt đầu Buổi 1.",
            en: "This session is locked. Sign in to start Session 1.",
          })
        : t({
            vi: "Buổi học này đang khóa. Đăng nhập để tiếp tục.",
            en: "This session is locked. Sign in to continue.",
          })
      : t({
          vi: `Buổi ${session.number} đang khóa. Hoàn thành và được giáo viên chấm Đạt Buổi ${previousNumber} để mở khóa.`,
          en: `Session ${session.number} is locked. Complete Session ${previousNumber} and get a teacher Pass to unlock it.`,
        });

  return (
    <div className="animate-rise mx-auto max-w-2xl rounded-2xl border border-[var(--line)] bg-white/80 p-8 text-center">
      <p className="text-4xl" aria-hidden>
        🔒
      </p>
      <p className="mt-3 text-sm font-semibold uppercase tracking-[0.14em] text-[var(--muted)]">
        {sessionListLabel(session, t)}
      </p>
      <h1 className="mt-2 font-[family-name:var(--font-display)] text-3xl text-[var(--navy)]">
        {t({ vi: "Buổi học đang khóa", en: "Session locked" })}
      </h1>
      <p className="mt-3 leading-7 text-[var(--muted)]">{message}</p>

      {reason === "signin" ? (
        <form className="mx-auto mt-6 max-w-sm space-y-3 text-left" onSubmit={(event) => void onLogin(event)}>
          <label htmlFor="locked-session-username" className="block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.threadUsername)}
            <input
              id="locked-session-username"
              value={username}
              onChange={(event) => setUsername(event.target.value)}
              autoComplete="username"
              className="mt-1 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm font-normal text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
            />
          </label>
          <label htmlFor="locked-session-password" className="block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.threadPassword)}
            <input
              id="locked-session-password"
              type="password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              autoComplete="current-password"
              className="mt-1 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm font-normal text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
            />
          </label>
          <button
            type="submit"
            disabled={busy || !username.trim() || !password}
            className="rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)]"
          >
            {t(uiCopy.threadSignIn)}
          </button>
          {error ? (
            <p className="text-sm text-[var(--danger)]">
              {error === "invalid"
                ? t(uiCopy.threadSignInFailed)
                : t(uiCopy.threadLoadFailed)}
            </p>
          ) : null}
        </form>
      ) : null}

      <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
        {reason === "previous" ? (
          <StaticLink
            href={`/sessions/${target.id}/`}
            className="inline-flex rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white"
          >
            {t({ vi: "Đến", en: "Go to" })} {sessionListLabel(target, t)}
          </StaticLink>
        ) : (
          <StaticLink
            href="/sessions/session-intro/"
            className="inline-flex rounded-full bg-[var(--navy)] px-5 py-2.5 text-sm font-semibold text-white"
          >
            {t({ vi: "Xem bài Intro", en: "Open Intro" })}
          </StaticLink>
        )}
        <StaticLink
          href="/"
          className="inline-flex rounded-full border border-[var(--line)] bg-white px-5 py-2.5 text-sm font-semibold text-[var(--navy)]"
        >
          {t(uiCopy.courseHome)}
        </StaticLink>
      </div>
    </div>
  );
}
