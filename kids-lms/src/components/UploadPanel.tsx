"use client";

import { useEffect, useRef, useState } from "react";
import {
  SESSION1_Q2_OTHER_KEY,
  SESSION1_Q3_OTHER_KEY,
  SESSION1_Q4_TEXT_KEY,
  SESSION1_Q5_TEXT_KEY,
  isSession1QuizComplete,
  readSession1StoredQuiz,
  session1DescriptionFromQuiz,
  session1QuizQuestions,
  toSession1QuizSnapshot,
} from "@/data/session1Quiz";
import { pickSession1Guidance, requestSession1Guidance } from "@/data/session2Theory";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { saveSampleStudent } from "@/lib/studentDb";
import type { Locale, Submission } from "@/lib/types";

type Props = {
  sessionId: string;
};

const SESSION1_ID = "session-1";
const SESSION2_ID = "session-2";
const SESSION2_IDEA_KEY = "kids-lms-session2-idea";
const SESSION2_SAVED_KEY = "kids-lms-session2-saved";
const SESSION2_IDEA_MAX = 500;

type Session2SavedRecord = {
  idea: string;
  imageKey: string;
  savedAt: string;
};

function session2ImageKey(submission: Submission | undefined): string {
  if (!submission?.imageDataUrl) return "";
  return `${submission.uploadedAt}${submission.fileName ?? ""}`;
}

function readSession2Saved(): Session2SavedRecord | null {
  try {
    const raw = localStorage.getItem(SESSION2_SAVED_KEY);
    if (!raw) return null;
    const parsed: unknown = JSON.parse(raw);
    if (!parsed || typeof parsed !== "object") return null;
    const record = parsed as Partial<Session2SavedRecord>;
    if (
      typeof record.idea !== "string" ||
      typeof record.imageKey !== "string" ||
      typeof record.savedAt !== "string"
    ) {
      return null;
    }
    return {
      idea: record.idea,
      imageKey: record.imageKey,
      savedAt: record.savedAt,
    };
  } catch {
    return null;
  }
}

function formatSavedClock(iso: string): string | null {
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return null;
  const hours = String(date.getHours()).padStart(2, "0");
  const minutes = String(date.getMinutes()).padStart(2, "0");
  return `${hours}:${minutes}`;
}

export function UploadPanel({ sessionId }: Props) {
  if (sessionId === SESSION1_ID) {
    return <Session1SubmitPanel sessionId={sessionId} />;
  }
  return <ArtworkUploadPanel sessionId={sessionId} />;
}

function ArtworkUploadPanel({ sessionId }: Props) {
  const { t, role } = useAppUi();
  const { getSubmission, uploadArtwork } = useProgress();
  const submission = getSubmission(sessionId);
  const inputRef = useRef<HTMLInputElement>(null);
  const [error, setError] = useState("");

  function onFile(file: File | undefined) {
    setError("");
    if (!file) return;
    if (!file.type.startsWith("image/")) {
      setError(t({ vi: "Chỉ nhận ảnh JPG/PNG.", en: "Images only (JPG/PNG)." }));
      return;
    }
    if (file.size > 6 * 1024 * 1024) {
      setError(t({ vi: "Tối đa 6MB cho bản demo.", en: "Max 6MB for this demo." }));
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      const result = reader.result;
      if (typeof result === "string") {
        uploadArtwork(sessionId, result, file.name);
      }
    };
    reader.readAsDataURL(file);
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
            accept="image/*"
            className="hidden"
            onChange={(e) => onFile(e.target.files?.[0])}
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

      {sessionId === SESSION2_ID ? (
        <Session2IdeaField submission={submission} />
      ) : null}

      {role === "teacher" && !submission && (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherEmpty)}</p>
      )}
    </section>
  );
}

function Session2IdeaField({
  submission,
}: {
  submission: Submission | undefined;
}) {
  const { t, role } = useAppUi();
  const [idea, setIdea] = useState("");
  const [saved, setSaved] = useState<Session2SavedRecord | null>(null);
  const [storageReady, setStorageReady] = useState(false);
  const ideaId = "session-2-idea";
  const imageKey = session2ImageKey(submission);

  useEffect(() => {
    try {
      const draft = localStorage.getItem(SESSION2_IDEA_KEY);
      if (typeof draft === "string") {
        setIdea(draft.slice(0, SESSION2_IDEA_MAX));
      }
    } catch {
      /* ignore private mode / blocked storage */
    }
    setSaved(readSession2Saved());
    setStorageReady(true);
  }, []);

  function onChange(value: string) {
    const next = value.slice(0, SESSION2_IDEA_MAX);
    setIdea(next);
    try {
      localStorage.setItem(SESSION2_IDEA_KEY, next);
    } catch {
      /* ignore private mode / blocked storage */
    }
  }

  function onSave() {
    const record: Session2SavedRecord = {
      idea,
      imageKey,
      savedAt: new Date().toISOString(),
    };
    try {
      localStorage.setItem(SESSION2_IDEA_KEY, idea);
      localStorage.setItem(SESSION2_SAVED_KEY, JSON.stringify(record));
      setSaved(record);
    } catch {
      /* ignore private mode / blocked storage */
    }
  }

  const hasDraft = idea.length > 0 || imageKey !== "";
  const dirty = saved
    ? saved.idea !== idea || saved.imageKey !== imageKey
    : hasDraft;
  const savedClock = saved ? formatSavedClock(saved.savedAt) : null;

  return (
    <div className="mt-4">
      <label htmlFor={ideaId} className="block text-xs font-semibold text-[var(--navy)]">
        {t(uiCopy.session2IdeaLabel)}
      </label>
      <textarea
        id={ideaId}
        rows={3}
        maxLength={SESSION2_IDEA_MAX}
        value={idea}
        readOnly={role === "teacher"}
        placeholder={t(uiCopy.session2IdeaPlaceholder)}
        onChange={(event) => onChange(event.target.value)}
        className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
      />
      <p className="mt-1 text-right text-xs text-[var(--muted)]">
        {idea.length}/{SESSION2_IDEA_MAX}
      </p>
      {role === "learner" ? (
        <div className="mt-3 flex flex-wrap items-center gap-3">
          <button
            type="button"
            onClick={onSave}
            className="rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)]"
          >
            {t(uiCopy.session2Save)}
          </button>
          {storageReady && dirty ? (
            <p className="text-xs text-[var(--accent-ink)]">{t(uiCopy.session2Unsaved)}</p>
          ) : null}
          {storageReady && !dirty && savedClock ? (
            <p className="text-xs text-[var(--teal-dark)]">
              {t(uiCopy.session2SavedAt)} {savedClock}
            </p>
          ) : null}
        </div>
      ) : null}
    </div>
  );
}

function Session1SubmitPanel({ sessionId }: Props) {
  const { t, role, locale } = useAppUi();
  const { getSubmission, submitSession1Text } = useProgress();
  const submission = getSubmission(sessionId);
  const [quizReady, setQuizReady] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    function refresh() {
      setQuizReady(isSession1QuizComplete(readSession1StoredQuiz()));
    }
    refresh();
    window.addEventListener("kids-lms-session1-quiz-changed", refresh);
    window.addEventListener("storage", refresh);
    return () => {
      window.removeEventListener("kids-lms-session1-quiz-changed", refresh);
      window.removeEventListener("storage", refresh);
    };
  }, []);

  const status = submission?.status ?? "none";

  async function onSubmit() {
    if (saving) return;
    setError("");
    const quiz = readSession1StoredQuiz();
    if (!isSession1QuizComplete(quiz)) {
      setError(
        t({
          vi: "Hãy trả lời hết quiz và điền mô tả (câu 4–5) trước khi nộp.",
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
      const guidance = await requestSession1Guidance(model.request, model.paragraphs);
      const description = session1DescriptionFromQuiz(quiz);
      submitSession1Text(sessionId, {
        description,
        quizAnswers,
        guidance,
      });
      // Database is the shared copy. localStorage above still works if this fails.
      await saveSampleStudent({ description, quizAnswers, guidance });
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

      {submission && (submission.quizAnswers || submission.description) ? (
        <Session1SubmissionPreview
          submission={submission}
          locale={locale}
          t={t}
        />
      ) : null}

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
              : submission
                ? t(uiCopy.session1Resubmit)
                : t(uiCopy.session1SubmitButton)}
          </button>
          {!quizReady ? (
            <p className="text-sm text-[var(--muted)]">
              {t(uiCopy.session1SubmitDisabled)}
            </p>
          ) : null}
          {error ? <p className="text-sm text-[var(--danger)]">{error}</p> : null}
        </div>
      )}

      {role === "teacher" && !submission && (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherEmpty)}</p>
      )}
    </section>
  );
}

function Session1SubmissionPreview({
  submission,
  locale,
  t,
}: {
  submission: Submission;
  locale: Locale;
  t: (s: { vi: string; en: string }) => string;
}) {
  const answers = submission.quizAnswers ?? {};
  const rows = session1QuizQuestions.map((question, index) => {
    const label = `${index + 1}. ${question.prompt[locale]}`;
    if (question.options.length === 0) {
      const key =
        question.id === "q4"
          ? SESSION1_Q4_TEXT_KEY
          : question.id === "q5"
            ? SESSION1_Q5_TEXT_KEY
            : `${question.id}Text`;
      const text = String(answers[key] ?? "").trim();
      return { label, value: text || "—" };
    }
    const selected = answers[question.id];
    if (typeof selected !== "number" || !question.options[selected]) {
      return { label, value: "—" };
    }
    let value = question.options[selected][locale];
    if (question.id === "q2" && selected === 2) {
      const other = String(answers[SESSION1_Q2_OTHER_KEY] ?? "").trim();
      if (other) value = `${value}: ${other}`;
    }
    if (question.id === "q3" && selected === 5) {
      const other = String(answers[SESSION1_Q3_OTHER_KEY] ?? "").trim();
      if (other) value = `${value}: ${other}`;
    }
    return { label, value };
  });

  return (
    <div className="mt-4 space-y-3 rounded-xl border border-[var(--line)] bg-[var(--mint)]/60 px-4 py-3">
      <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
        {t(uiCopy.yourWork)}
        {submission.uploadedAt
          ? ` · ${new Date(submission.uploadedAt).toLocaleString()}`
          : ""}
      </p>
      <ul className="space-y-2 text-sm text-[var(--navy)]">
        {rows.map((row) => (
          <li key={row.label}>
            <p className="font-semibold">{row.label}</p>
            <p className="mt-0.5 whitespace-pre-wrap text-[var(--ink)]">{row.value}</p>
          </li>
        ))}
      </ul>
      {submission.description && rows.every((r) => r.value === "—") ? (
        <p className="whitespace-pre-wrap text-sm text-[var(--ink)]">
          {submission.description}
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
