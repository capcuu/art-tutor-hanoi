"use client";

import { useEffect, useState } from "react";
import {
  readSession1StoredQuiz,
  writeSession1StudentQuiz,
  type Session1QuizSnapshot,
} from "@/data/session1Quiz";
import {
  displaySession2GuidanceParagraphs,
  pickSession1Guidance,
  usableStoredGuidance,
} from "@/data/session2Theory";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { useStudentAuth } from "@/lib/studentAuth";
import { loadSession1Answers } from "@/lib/threadServer";

const SESSION1_ID = "session-1";

/**
 * Session 2 theory card.
 * Order: server database (per signed-in student), then browser cache, then template.
 */
export function Session2TheoryGuide() {
  const { t } = useAppUi();
  const { getSubmission, hydrated } = useProgress();
  const { status: authStatus, student } = useStudentAuth();
  const studentId = authStatus === "in" && student ? student.id : null;
  const [remoteAnswers, setRemoteAnswers] = useState<Session1QuizSnapshot | null>(null);
  const [remoteLoadedFor, setRemoteLoadedFor] = useState<string | null>(null);

  useEffect(() => {
    if (!studentId) {
      setRemoteAnswers(null);
      setRemoteLoadedFor(null);
      return;
    }
    let cancel = false;
    void loadSession1Answers().then((result) => {
      if (cancel) return;
      if (
        result.ok &&
        result.studentId === studentId &&
        result.answers &&
        Object.keys(result.answers).length > 0
      ) {
        writeSession1StudentQuiz(studentId, result.answers);
        setRemoteAnswers(result.answers);
      } else {
        setRemoteAnswers(null);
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

  if (!hydrated) return null;

  const dbAnswers = remoteLoadedFor === studentId ? remoteAnswers : null;
  const model = pickSession1Guidance(
    dbAnswers ?? submission?.quizAnswers,
    readSession1StoredQuiz(studentId ?? "__none__"),
  );
  const local = usableStoredGuidance(submission?.guidance);
  const stored = dbAnswers ? null : local;
  const paragraphs = displaySession2GuidanceParagraphs(
    stored?.paragraphs ?? model.paragraphs,
  );
  const source = stored?.source ?? "template";
  const store = dbAnswers ? "db" : local ? "local" : "template";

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
