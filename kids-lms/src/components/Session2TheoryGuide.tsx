"use client";

import { readSession1StoredQuiz } from "@/data/session1Quiz";
import {
  pickSession1Guidance,
  usableStoredGuidance,
} from "@/data/session2Theory";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";

const SESSION1_ID = "session-1";

/**
 * Session 2 theory card. Shows the guidance saved when Session 1 was submitted.
 * Does not call Gemini. If nothing was saved, shows the local template.
 */
export function Session2TheoryGuide() {
  const { t } = useAppUi();
  const { getSubmission, hydrated } = useProgress();
  const submission = getSubmission(SESSION1_ID);

  if (!hydrated) return null;

  const model = pickSession1Guidance(submission?.quizAnswers, readSession1StoredQuiz());
  const stored = usableStoredGuidance(submission?.guidance);
  const paragraphs = stored?.paragraphs ?? model.paragraphs;
  const source = stored?.source ?? "template";

  return (
    <div
      className="mt-5 rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-4 sm:px-5"
      data-guidance={source}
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
            {t({ vi: "Lựa chọn của em", en: "What you chose" })}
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
