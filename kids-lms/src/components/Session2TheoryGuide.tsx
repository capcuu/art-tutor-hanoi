"use client";

import { useEffect, useRef, useState } from "react";
import {
  readSession1StoredQuiz,
  writeSession1StudentQuiz,
  type Session1QuizSnapshot,
} from "@/data/session1Quiz";
import {
  displaySession2GuidanceParagraphs,
  pickSession1Guidance,
  requestSession1Guidance,
  usableStoredGuidance,
} from "@/data/session2Theory";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { useStudentAuth } from "@/lib/studentAuth";
import {
  loadSession1Answers,
  saveSession1Guidance,
} from "@/lib/threadServer";
import type { StoredSessionGuidance } from "@/lib/types";

const SESSION1_ID = "session-1";

type RemoteState = {
  answers: Session1QuizSnapshot | null;
  guidance: StoredSessionGuidance | null;
};

/** Only Gemini-written guidance counts; a stored template is treated as missing. */
function geminiOnly(value: StoredSessionGuidance | null | undefined): StoredSessionGuidance | null {
  const usable = usableStoredGuidance(value ?? undefined);
  return usable && usable.source === "gemini" ? usable : null;
}

function sameSnapshot(
  a: Session1QuizSnapshot | undefined,
  b: Session1QuizSnapshot | null,
): boolean {
  if (!a || !b) return false;
  const keys = new Set([...Object.keys(a), ...Object.keys(b)]);
  for (const key of keys) {
    if (String(a[key] ?? "").trim() !== String(b[key] ?? "").trim()) return false;
  }
  return keys.size > 0;
}

/**
 * Session 2 theory card.
 * Paragraph priority: Gemini guidance saved in SQLite, then this student's matching
 * local Gemini guidance, then one Gemini request (saved back to SQLite), then template.
 */
export function Session2TheoryGuide() {
  const { t } = useAppUi();
  const { getSubmission, hydrated } = useProgress();
  const { status: authStatus, student } = useStudentAuth();
  const studentId = authStatus === "in" && student ? student.id : null;
  const [remote, setRemote] = useState<RemoteState | null>(null);
  const [remoteLoadedFor, setRemoteLoadedFor] = useState<string | null>(null);
  const [generated, setGenerated] = useState<{
    studentId: string;
    guidance: StoredSessionGuidance;
    saved: boolean;
  } | null>(null);
  // One Gemini attempt per student per page load, so failures never loop.
  const attempted = useRef<Set<string>>(new Set());

  useEffect(() => {
    if (!studentId) {
      setRemote(null);
      setRemoteLoadedFor(null);
      return;
    }
    let cancel = false;
    void loadSession1Answers().then((result) => {
      if (cancel) return;
      if (result.ok && result.studentId === studentId) {
        const hasAnswers = Boolean(result.answers && Object.keys(result.answers).length > 0);
        if (hasAnswers && result.answers) writeSession1StudentQuiz(studentId, result.answers);
        setRemote({
          answers: hasAnswers ? result.answers : null,
          guidance: result.guidance,
        });
      } else {
        setRemote(null);
      }
      setRemoteLoadedFor(studentId);
    });
    return () => {
      cancel = true;
    };
  }, [studentId]);

  // Browser progress is shared between accounts: only use it if this student submitted Session 1.
  const submission =
    studentId && readSession1SubmitOwner(SESSION1_ID) === studentId
      ? getSubmission(SESSION1_ID)
      : undefined;

  const remoteReady = Boolean(studentId) && remoteLoadedFor === studentId;
  const dbAnswers = remoteReady && remote ? remote.answers : null;
  const model = pickSession1Guidance(
    dbAnswers ?? submission?.quizAnswers,
    readSession1StoredQuiz(studentId ?? "__none__"),
  );

  const dbGuidance = remoteReady && remote ? geminiOnly(remote.guidance) : null;
  const localMatches = Boolean(
    submission && (!dbAnswers || sameSnapshot(submission.quizAnswers, dbAnswers)),
  );
  const localGuidance = !dbGuidance && localMatches ? geminiOnly(submission?.guidance) : null;
  const freshGuidance =
    generated && generated.studentId === studentId ? generated : null;

  const request = model.request;
  const needsGemini = Boolean(
    studentId &&
      remoteReady &&
      dbAnswers &&
      model.hasSubject &&
      request &&
      !dbGuidance &&
      !localGuidance,
  );

  useEffect(() => {
    if (!needsGemini || !studentId || !request) return;
    if (attempted.current.has(studentId)) return;
    attempted.current.add(studentId);
    let cancel = false;
    void (async () => {
      const result = await requestSession1Guidance(request, model.paragraphs, student?.ageGroup);
      if (cancel || result.source !== "gemini") return;
      setGenerated({ studentId, guidance: result, saved: false });
      // Backfill SQLite with the local copy when it exists, otherwise the fresh Gemini text.
      const toSave = localMatches && geminiOnly(submission?.guidance) ? submission?.guidance ?? result : result;
      const saved = await saveSession1Guidance(toSave);
      if (!cancel && saved.ok) {
        setGenerated({ studentId, guidance: result, saved: true });
      }
    })();
    return () => {
      cancel = true;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [needsGemini, studentId]);

  // Backfill SQLite from this browser's matching Gemini guidance without calling Gemini again.
  useEffect(() => {
    if (!studentId || !remoteReady || !dbAnswers || dbGuidance || !localGuidance) return;
    const key = studentId + ":local";
    if (attempted.current.has(key)) return;
    attempted.current.add(key);
    void saveSession1Guidance(localGuidance);
  }, [studentId, remoteReady, dbAnswers, dbGuidance, localGuidance]);

  if (!hydrated) return null;

  const chosen = dbGuidance
    ? { guidance: dbGuidance, store: "db" as const }
    : localGuidance
      ? { guidance: localGuidance, store: "local" as const }
      : freshGuidance
        ? { guidance: freshGuidance.guidance, store: freshGuidance.saved ? ("db" as const) : ("local" as const) }
        : null;
  const paragraphs = displaySession2GuidanceParagraphs(
    chosen?.guidance.paragraphs ?? model.paragraphs,
    student?.ageGroup,
  );
  const source = chosen ? "gemini" : "template";
  const store = chosen ? chosen.store : "template";

  return (
    <div
      className="mt-5 rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-4 sm:px-5"
      data-guidance={source}
      data-guidance-store={store}
    >
      <h3 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
        {t({
          vi: "Gợi ý từ lựa chọn buổi 1",
          en: "Guidance from your Session 1 choices",
        })}
      </h3>
      {model.rows.length > 0 ? (
        <>
          <p className="mt-3 text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            {t({ vi: "Lựa chọn buổi 1", en: "What you chose" })}
          </p>
          <ul className="mt-2 space-y-1.5 text-sm leading-6 text-[var(--ink)]">
            {model.rows.map((row) => (
              <li key={row.label.en}>
                <span className="font-semibold text-[var(--navy)]">{t(row.label)}: </span>
                <span className="whitespace-pre-wrap">{t(row.value)}</span>
              </li>
            ))}
          </ul>
        </>
      ) : null}
      <div className="mt-3 space-y-2 text-sm leading-7 text-[var(--ink)] sm:text-base sm:leading-7">
        {paragraphs.map((paragraph, index) => (
          <p key={index}>{t(paragraph)}</p>
        ))}
      </div>
    </div>
  );
}

const SESSION1_SUBMIT_OWNER_PREFIX = "kids-lms-session1-submit-owner:";

function readSession1SubmitOwner(sessionId: string): string | null {
  if (typeof localStorage === "undefined") return null;
  try {
    return localStorage.getItem(SESSION1_SUBMIT_OWNER_PREFIX + sessionId);
  } catch {
    return null;
  }
}
