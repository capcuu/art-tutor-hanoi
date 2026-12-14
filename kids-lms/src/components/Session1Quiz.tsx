"use client";

import { useEffect, useState } from "react";
import {
  SESSION1_QUIZ_STORAGE_KEY,
  session1QuizHint,
  session1QuizQuestions,
} from "@/data/session1Quiz";
import { useAppUi } from "@/lib/i18n";
import type { LocalizedString } from "@/lib/types";

type Answers = Record<string, number>;

const Q2_OTHER_KEY = "q2Other";
const Q2_OTHER_OPTION_INDEX = 2;

const q2OtherPlaceholder: LocalizedString = {
  vi: "Ví dụ: 250 × 350 mm",
  en: "e.g. 250 × 350 mm",
};

const q2OtherLabel: LocalizedString = {
  vi: "Kích thước khác của em",
  en: "Your other picture size",
};

type StoredQuiz = {
  answers: Answers;
  q2Other: string;
};

function readStoredQuiz(): StoredQuiz {
  if (typeof localStorage === "undefined") {
    return { answers: {}, q2Other: "" };
  }
  try {
    const raw = localStorage.getItem(SESSION1_QUIZ_STORAGE_KEY);
    if (!raw) return { answers: {}, q2Other: "" };
    const parsed = JSON.parse(raw) as unknown;
    if (!parsed || typeof parsed !== "object" || Array.isArray(parsed)) {
      return { answers: {}, q2Other: "" };
    }
    const record = parsed as Record<string, unknown>;
    const answers: Answers = {};
    let q2Other = "";
    for (const [key, value] of Object.entries(record)) {
      if (key === Q2_OTHER_KEY) {
        if (typeof value === "string") {
          q2Other = value.slice(0, 60);
        }
        continue;
      }
      if (typeof value === "number" && Number.isInteger(value) && value >= 0) {
        answers[key] = value;
      }
    }
    return { answers, q2Other };
  } catch {
    return { answers: {}, q2Other: "" };
  }
}

export function Session1Quiz() {
  const { t } = useAppUi();
  const [answers, setAnswers] = useState<Answers>({});
  const [q2Other, setQ2Other] = useState("");
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    const stored = readStoredQuiz();
    setAnswers(stored.answers);
    setQ2Other(stored.q2Other);
    setHydrated(true);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      const payload: Record<string, number | string> = { ...answers };
      if (q2Other) {
        payload[Q2_OTHER_KEY] = q2Other;
      }
      localStorage.setItem(SESSION1_QUIZ_STORAGE_KEY, JSON.stringify(payload));
    } catch {
      // Ignore quota / private-mode failures.
    }
  }, [answers, q2Other, hydrated]);

  function selectAnswer(questionId: string, optionIndex: number) {
    setAnswers((prev) => ({ ...prev, [questionId]: optionIndex }));
  }

  return (
    <div className="mt-3 space-y-5">
      <p className="text-sm leading-relaxed text-white/85">{t(session1QuizHint)}</p>
      {session1QuizQuestions.map((question, qIndex) => {
        const selected = answers[question.id];
        const name = `session1-quiz-${question.id}`;
        const showQ2Other =
          question.id === "q2" && selected === Q2_OTHER_OPTION_INDEX;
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
                const isOtherOption =
                  question.id === "q2" && optionIndex === Q2_OTHER_OPTION_INDEX;
                return (
                  <div key={optionId} className="min-w-0">
                    <label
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
                    {isOtherOption && showQ2Other ? (
                      <input
                        id={`${name}-other-text`}
                        type="text"
                        value={q2Other}
                        maxLength={60}
                        placeholder={t(q2OtherPlaceholder)}
                        aria-label={t(q2OtherLabel)}
                        onChange={(event) =>
                          setQ2Other(event.target.value.slice(0, 60))
                        }
                        className={[
                          "mt-2 box-border w-full min-h-11 rounded-xl border border-white/25 bg-white/10 px-3 py-2.5",
                          "text-sm leading-snug text-white placeholder:text-white/45",
                          "outline-none focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-[var(--accent)]",
                        ].join(" ")}
                      />
                    ) : null}
                  </div>
                );
              })}
            </div>
          </fieldset>
        );
      })}
    </div>
  );
}
