"use client";

import { useEffect, useState } from "react";
import { readSession1StoredQuiz, type Session1QuizSnapshot } from "@/data/session1Quiz";
import {
  displaySession2GuidanceParagraphs,
  pickSession1Guidance,
  usableStoredGuidance,
} from "@/data/session2Theory";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { loadSampleStudent } from "@/lib/studentDb";
import type { StoredSessionGuidance } from "@/lib/types";

const SESSION1_ID = "session-1";

type RemoteNotes = {
  guidance: StoredSessionGuidance;
  quizAnswers: Session1QuizSnapshot;
};

/**
 * Session 2 theory card. Reads guidance saved for the sample student.
 * Order: database, then localStorage, then the template. Never calls Gemini.
 */
export function Session2TheoryGuide() {
  const { t } = useAppUi();
  const { getSubmission, hydrated } = useProgress();
  const submission = getSubmission(SESSION1_ID);
  const [remote, setRemote] = useState<RemoteNotes | null>(null);

  useEffect(() => {
    let cancel = false;
    loadSampleStudent().then((data) => {
      if (cancel || !data?.submission) return;
      const guidance = usableStoredGuidance(data.submission.guidance);
      if (!guidance) return;
      setRemote({ guidance, quizAnswers: data.submission.quizAnswers });
    });
    return () => {
      cancel = true;
    };
  }, []);

  if (!hydrated) return null;

  const model = pickSession1Guidance(
    remote?.quizAnswers ?? submission?.quizAnswers,
    readSession1StoredQuiz(),
  );
  const local = usableStoredGuidance(submission?.guidance);
  const stored = remote?.guidance ?? local;
  const paragraphs = displaySession2GuidanceParagraphs(
    stored?.paragraphs ?? model.paragraphs,
  );
  const source = stored?.source ?? "template";
  const store = remote ? "db" : local ? "local" : "template";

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
