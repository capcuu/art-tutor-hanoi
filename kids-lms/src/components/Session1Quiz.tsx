"use client";

import { useEffect, useState } from "react";
import {
  SESSION1_QUIZ_STORAGE_KEY,
  session1QuizHint,
  session1QuizQuestions,
} from "@/data/session1Quiz";
import { useAppUi } from "@/lib/i18n";

type Answers = Record<string, number>;

function readStoredAnswers(): Answers {
  if (typeof localStorage === "undefined") return {};
  try {
    const raw = localStorage.getItem(SESSION1_QUIZ_STORAGE_KEY);
    if (!raw) return {};
    const parsed = JSON.parse(raw) as unknown;
    if (!parsed || typeof parsed !== "object" || Array.isArray(parsed)) {
      return {};
    }
    const out: Answers = {};
    for (const [key, value] of Object.entries(parsed as Record<string, unknown>)) {
      if (typeof value === "number" && Number.isInteger(value) && value >= 0) {
        out[key] = value;
      }
    }
    return out;
  } catch {
    return {};
  }
}

export function Session1Quiz() {
  const { t } = useAppUi();
  const [answers, setAnswers] = useState<Answers>({});
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    setAnswers(readStoredAnswers());
    setHydrated(true);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      localStorage.setItem(SESSION1_QUIZ_STORAGE_KEY, JSON.stringify(answers));
    } catch {
      // Ignore quota / private-mode failures.
    }
  }, [answers, hydrated]);

  function selectAnswer(questionId: string, optionIndex: number) {
    setAnswers((prev) => ({ ...prev, [questionId]: optionIndex }));
  }

  return (
    <div className="mt-3 space-y-5">
      <p className="text-sm leading-relaxed text-white/85">{t(session1QuizHint)}</p>
      {session1QuizQuestions.map((question, qIndex) => {
        const selected = answers[question.id];
        const name = `session1-quiz-${question.id}`;
        return (
          <fieldset key={question.id} className="min-w-0 border-0 p-0">
            <legend className="text-sm font-semibold leading-snug text-white sm:text-base">
              <span className="mr-1.5 text-white/70">{qIndex + 1}.</span>
              {t(question.prompt)}
            </legend>
            <div
              className="mt-2.5 flex flex-col gap-2"
              role="radiogroup"
              aria-label={t(question.prompt)}
            >
              {question.options.map((option, optionIndex) => {
                const isSelected = selected === optionIndex;
                const optionId = `${name}-${optionIndex}`;
                return (
                  <label
                    key={optionId}
                    htmlFor={optionId}
                    className={[
                      "flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border px-3 py-2.5 text-sm leading-snug transition",
                      "focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--accent)]",
                      isSelected
                        ? "border-[var(--accent)] bg-[var(--accent)]/25 text-white"
                        : "border-white/25 bg-white/10 text-white/95 hover:border-white/45 hover:bg-white/15",
                    ].join(" ")}
                  >
                    <input
                      id={optionId}
                      type="radio"
                      name={name}
                      value={optionIndex}
                      checked={isSelected}
                      onChange={() => selectAnswer(question.id, optionIndex)}
                      className="mt-0.5 h-4 w-4 shrink-0 accent-[var(--accent)]"
                    />
                    <span className="min-w-0 break-words">{t(option)}</span>
                  </label>
                );
              })}
            </div>
          </fieldset>
        );
      })}
    </div>
  );
}
