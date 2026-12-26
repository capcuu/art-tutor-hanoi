"use client";

import { useEffect, useRef, useState } from "react";
import {
  formatSession1AnswerRows,
  isSession1QuizComplete,
  readSession1StudentQuiz,
  session1DescriptionFromQuiz,
  toSession1QuizSnapshot,
  type Session1QuizSnapshot,
} from "@/data/session1Quiz";
import { pickSession1Guidance, requestSession1Guidance } from "@/data/session2Theory";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { useStudentAuth } from "@/lib/studentAuth";
import { compressThreadImage, isSupportedUploadImage, RAW_IMAGE_MAX_BYTES } from "@/lib/imageCompress";
import {
  loadSession1Answers,
  saveSession1Answers,
  type ThreadGradeRecord,
} from "@/lib/threadServer";
import { usesSubmissionThread } from "@/lib/submissionThread";
import type { Locale } from "@/lib/types";
import { SubmissionThread } from "./SubmissionThread";

type Props = {
  sessionId: string;
};

const SESSION1_ID = "session-1";

export function UploadPanel({ sessionId }: Props) {
  if (sessionId === "session-intro") {
    return null;
  }
  if (sessionId === SESSION1_ID) {
    return <Session1SubmitPanel sessionId={sessionId} />;
  }
  if (usesSubmissionThread(sessionId)) {
    return <SubmissionThread sessionId={sessionId} />;
  }
  return <ArtworkUploadPanel sessionId={sessionId} />;
}

function ArtworkUploadPanel({ sessionId }: Props) {
  const { t, role } = useAppUi();
  const { getSubmission, uploadArtwork } = useProgress();
  const submission = getSubmission(sessionId);
  const inputRef = useRef<HTMLInputElement>(null);
  const [error, setError] = useState("");

  async function onFile(file: File | undefined) {
    setError("");
    if (!file) return;
    if (!isSupportedUploadImage(file)) {
      setError(t(uiCopy.threadImageType));
      return;
    }
    if (file.size > RAW_IMAGE_MAX_BYTES) {
      setError(t(uiCopy.threadImageSize));
      return;
    }
    try {
      // Convert/downscale to JPEG (handles WebP, HEIC and large photos) before storing.
      const compressed = await compressThreadImage(file);
      uploadArtwork(sessionId, compressed.dataUrl, file.name);
    } catch {
      setError(t(uiCopy.threadImageRead));
    }
  }

  const status = submission?.status ?? "none";

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/80 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.upload)}
          </h2>
          <p className="mt-1 text-sm text-[var(--muted)]">{t(uiCopy.uploadHint)}</p>
        </div>
        <StatusBadge status={status} />
      </div>

      {submission?.imageDataUrl && (
        <div className="mt-4 overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src={submission.imageDataUrl}
            alt={t(uiCopy.yourWork)}
            className="max-h-80 w-full object-contain"
          />
          <p className="border-t border-[var(--line)] px-3 py-2 text-xs text-[var(--muted)]">
            {submission.fileName} · {new Date(submission.uploadedAt).toLocaleString()}
          </p>
        </div>
      )}

      {submission?.comment && status !== "pending" && (
        <div className="mt-4 rounded-xl bg-[var(--sky)]/70 px-4 py-3">
          <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            {t(uiCopy.teacherComment)}
          </p>
          <p className="mt-1 text-sm text-[var(--navy)]">{submission.comment}</p>
        </div>
      )}

      {role === "learner" && (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <input
            ref={inputRef}
            type="file"
            accept="image/*,.heic,.heif"
            className="hidden"
            onChange={(e) => void onFile(e.target.files?.[0])}
          />
          <button
            type="button"
            onClick={() => inputRef.current?.click()}
            className="rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)]"
          >
            {submission ? t(uiCopy.replaceFile) : t(uiCopy.chooseFile)}
          </button>
          {error && <p className="text-sm text-[var(--danger)]">{error}</p>}
        </div>
      )}

      {role === "teacher" && !submission && (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherEmpty)}</p>
      )}
    </section>
  );
}

function Session1SubmitPanel({ sessionId }: Props) {
  const { t, role, locale } = useAppUi();
  const { getSubmission, submitSession1Text } = useProgress();
  const { status: authStatus, student, sessionStatuses } = useStudentAuth();
  const studentId = authStatus === "in" && student ? student.id : null;
  // Progress is shared by the browser, so only show it when this student submitted it.
  const submission =
    studentId && readSession1SubmitOwner(sessionId) === studentId
      ? getSubmission(sessionId)
      : undefined;
  const [serverAnswers, setServerAnswers] = useState<Session1QuizSnapshot | null>(null);
  const [serverUpdatedAt, setServerUpdatedAt] = useState<string | null>(null);
  const [serverGrade, setServerGrade] = useState<ThreadGradeRecord | null>(null);
  const [quizReady, setQuizReady] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [savedNote, setSavedNote] = useState<"saved" | "error" | "">("");

  useEffect(() => {
    if (!studentId) {
      setServerAnswers(null);
      setServerUpdatedAt(null);
      setServerGrade(null);
      return;
    }
    let cancel = false;
    void loadSession1Answers().then((result) => {
      if (cancel) return;
      if (result.ok && result.studentId === studentId) {
        const hasAnswers = Boolean(result.answers && Object.keys(result.answers).length > 0);
        setServerAnswers(hasAnswers ? result.answers : null);
        setServerUpdatedAt(result.updatedAt);
        setServerGrade(result.grade);
      }
    });
    return () => {
      cancel = true;
    };
  }, [studentId]);

  useEffect(() => {
    function refresh() {
      setQuizReady(
        !!studentId && isSession1QuizComplete(readSession1StudentQuiz(studentId)),
      );
    }
    refresh();
    window.addEventListener("kids-lms-session1-quiz-changed", refresh);
    window.addEventListener("storage", refresh);
    return () => {
      window.removeEventListener("kids-lms-session1-quiz-changed", refresh);
      window.removeEventListener("storage", refresh);
    };
  }, [studentId]);

  const effectiveAnswers = serverAnswers ?? submission?.quizAnswers ?? null;
  const hasEffectiveAnswers = Boolean(effectiveAnswers && Object.keys(effectiveAnswers).length > 0);
  const effectiveUpdatedAt = serverUpdatedAt ?? submission?.uploadedAt;
  const effectiveComment = (serverGrade?.comment ?? submission?.comment ?? "").trim();
  const serverStatus = serverGrade?.status ?? sessionStatuses[sessionId];
  const status: "none" | "pending" | "pass" | "fail" =
    serverStatus === "pass" || serverStatus === "fail"
      ? serverStatus
      : hasEffectiveAnswers || submission
        ? "pending"
        : "none";

  async function onSubmit() {
    if (saving) return;
    setError("");
    setSavedNote("");
    if (!studentId) {
      setError(t({ vi: "Bạn đăng nhập để nộp bài nhé.", en: "Please log in to submit." }));
      return;
    }
    const quiz = readSession1StudentQuiz(studentId);
    if (!isSession1QuizComplete(quiz)) {
      setError(
        t({
          vi: "Trả lời hết quiz và điền mô tả (câu 4–5) trước khi nộp.",
          en: "Finish every quiz answer and both descriptions (Q4–5) before submitting.",
        }),
      );
      setQuizReady(false);
      return;
    }
    const quizAnswers = toSession1QuizSnapshot(quiz);
    const model = pickSession1Guidance(quizAnswers, quiz);
    setSaving(true);
    try {
      const guidance = await requestSession1Guidance(model.request, model.paragraphs, student?.ageGroup);
      const description = session1DescriptionFromQuiz(quiz);
      submitSession1Text(sessionId, {
        description,
        quizAnswers,
        guidance,
      });
      // Save this student's own Session 1 answers to the server database.
      // Also persist the Gemini guidance (if Gemini answered) so Session 2 reads it from SQLite.
      const saved = await saveSession1Answers(
        quizAnswers,
        guidance.source === "gemini" ? guidance : undefined,
      );
      if (saved.ok) {
        writeSession1SubmitOwner(sessionId, studentId);
        setServerAnswers(quizAnswers);
        setServerUpdatedAt(new Date().toISOString());
        setSavedNote("saved");
      } else {
        setSavedNote("error");
      }
    } finally {
      setSaving(false);
    }
  }

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/80 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.session1Submit)}
          </h2>
          <p className="mt-1 text-sm text-[var(--muted)]">
            {t(uiCopy.session1SubmitHint)}
          </p>
        </div>
        <StatusBadge status={status} />
      </div>

      {hasEffectiveAnswers || submission?.description ? (
        <Session1SubmissionPreview
          answers={effectiveAnswers ?? {}}
          uploadedAt={effectiveUpdatedAt}
          description={submission?.description}
          locale={locale}
          t={t}
        />
      ) : null}

      {effectiveComment ? (
        <div className="mt-4 rounded-xl bg-[var(--sky)]/70 px-4 py-3">
          <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            {t(uiCopy.teacherComment)}
          </p>
          <p className="mt-1 whitespace-pre-wrap break-words text-sm text-[var(--navy)]">
            {effectiveComment}
          </p>
        </div>
      ) : null}

      {role === "learner" && (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <button
            type="button"
            disabled={!quizReady || saving}
            onClick={() => {
              void onSubmit();
            }}
            className="rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)] disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:shadow-none"
          >
            {saving
              ? t({ vi: "Đang lưu gợi ý…", en: "Saving guidance…" })
              : hasEffectiveAnswers || submission
                ? t(uiCopy.session1Resubmit)
                : t(uiCopy.session1SubmitButton)}
          </button>
          {!quizReady ? (
            <p className="text-sm text-[var(--muted)]">
              {t(uiCopy.session1SubmitDisabled)}
            </p>
          ) : null}
          {error ? <p className="text-sm text-[var(--danger)]">{error}</p> : null}
          {savedNote ? (
            <p
              role="status"
              aria-live="polite"
              className={
                savedNote === "saved"
                  ? "text-sm text-[var(--teal-dark)]"
                  : "text-sm text-[var(--danger)]"
              }
            >
              {savedNote === "saved"
                ? t({
                    vi: "Đã nộp và lưu câu trả lời Buổi 1 của bạn vào hệ thống.",
                    en: "Submitted. Your Session 1 answers are saved.",
                  })
                : t({
                    vi: "Chưa lưu được câu trả lời lên hệ thống. Bạn kiểm tra mạng rồi bấm Nộp lại nhé.",
                    en: "Could not save your answers to the server. Please check your connection and submit again.",
                  })}
            </p>
          ) : null}
        </div>
      )}

      {role === "teacher" && !submission && (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherEmpty)}</p>
      )}
    </section>
  );
}

const SESSION1_SUBMIT_OWNER_PREFIX = "kids-lms-session1-submit-owner:";

function readSession1SubmitOwner(sessionId: string): string | null {
  try {
    return localStorage.getItem(SESSION1_SUBMIT_OWNER_PREFIX + sessionId);
  } catch {
    return null;
  }
}

function writeSession1SubmitOwner(sessionId: string, studentId: string): void {
  try {
    localStorage.setItem(SESSION1_SUBMIT_OWNER_PREFIX + sessionId, studentId);
  } catch {
    // Ignore quota / private-mode failures.
  }
}

function Session1SubmissionPreview({
  answers,
  uploadedAt,
  description,
  locale,
  t,
}: {
  answers: Session1QuizSnapshot;
  uploadedAt?: string;
  description?: string;
  locale: Locale;
  t: (s: { vi: string; en: string }) => string;
}) {
  const rows = formatSession1AnswerRows(answers, locale);

  return (
    <div className="mt-4 space-y-3 rounded-xl border border-[var(--line)] bg-[var(--mint)]/60 px-4 py-3">
      <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
        {t(uiCopy.yourWork)}
        {uploadedAt ? " · " + new Date(uploadedAt).toLocaleString() : ""}
      </p>
      <ul className="space-y-2 text-sm text-[var(--navy)]">
        {rows.map((row) => (
          <li key={row.id}>
            <p className="font-semibold">{row.label}</p>
            <p className="mt-0.5 whitespace-pre-wrap text-[var(--ink)]">{row.value}</p>
          </li>
        ))}
      </ul>
      {description && rows.every((r) => r.value === "—") ? (
        <p className="whitespace-pre-wrap text-sm text-[var(--ink)]">
          {description}
        </p>
      ) : null}
    </div>
  );
}

function StatusBadge({
  status,
}: {
  status: "none" | "pending" | "pass" | "fail";
}) {
  const { t } = useAppUi();
  const map = {
    none: "bg-[var(--mint)] text-[var(--muted)]",
    pending: "bg-[var(--accent)]/15 text-[var(--accent-ink)]",
    pass: "bg-[var(--teal)]/15 text-[var(--teal-dark)]",
    fail: "bg-[var(--danger)]/10 text-[var(--danger)]",
  } as const;
  const label =
    status === "none"
      ? t(uiCopy.statusLabels.none)
      : status === "pending"
        ? t(uiCopy.waitingReview)
        : status === "pass"
          ? t(uiCopy.passed)
          : t(uiCopy.failed);

  return (
    <span className={`rounded-full px-3 py-1 text-xs font-semibold ${map[status]}`}>
      {label}
    </span>
  );
}
