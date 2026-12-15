"use client";

import { useEffect, useState } from "react";
import { readSession1StoredQuiz } from "@/data/session1Quiz";
import {
  paragraphsFromGemini,
  pickSession1Guidance,
  type Session2GuidanceRequest,
} from "@/data/session2Theory";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import type { LocalizedString } from "@/lib/types";

const SESSION1_ID = "session-1";

type GeminiNotes = {
  key: string;
  paragraphs: LocalizedString[];
};

/**
 * Session 2 theory card. Restates Session 1 choices, then asks the server
 * for Gemini notes. The template stays on screen if that call fails.
 */
export function Session2TheoryGuide() {
  const { t } = useAppUi();
  const { getSubmission, hydrated } = useProgress();
  const submission = getSubmission(SESSION1_ID);
  const [gemini, setGemini] = useState<GeminiNotes | null>(null);

  const model = hydrated
    ? pickSession1Guidance(submission?.quizAnswers, readSession1StoredQuiz())
    : null;
  const requestKey = model?.request ? JSON.stringify(model.request) : "";

  useEffect(() => {
    if (!requestKey) return;
    const request = JSON.parse(requestKey) as Session2GuidanceRequest;
    const ctrl = new AbortController();
    (async () => {
      try {
        const res = await fetch("/api/session2-guidance.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
          },
          body: requestKey,
          signal: ctrl.signal,
        });
        if (!res.ok) return;
        const data: unknown = await res.json();
        const paragraphs = paragraphsFromGemini(data, request);
        if (paragraphs) setGemini({ key: requestKey, paragraphs });
      } catch {
        /* Keep the template paragraphs. */
      }
    })();
    return () => ctrl.abort();
  }, [requestKey]);

  if (!model) return null;

  const fromGemini = gemini !== null && gemini.key === requestKey;
  const paragraphs = fromGemini ? gemini.paragraphs : model.paragraphs;

  return (
    <div
      className="mt-5 rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-4 sm:px-5"
      data-guidance={fromGemini ? "gemini" : "template"}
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
      <div
        className="mt-3 space-y-2 text-sm leading-7 text-[var(--ink)] sm:text-base sm:leading-7"
        aria-live="polite"
      >
        {paragraphs.map((paragraph, index) => (
          <p key={index}>{t(paragraph)}</p>
        ))}
      </div>
    </div>
  );
}
