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
const Q3_OTHER_KEY = "q3Other";
const Q4_TEXT_KEY = "q4Text";
const Q5_TEXT_KEY = "q5Text";

const Q2_OTHER_OPTION_INDEX = 2;
const Q3_OTHER_OPTION_INDEX = 5;

type OtherFieldConfig = {
  storageKey: string;
  optionIndex: number;
  maxLength: number;
  placeholder: LocalizedString;
  label: LocalizedString;
};

const otherFieldsByQuestion: Record<string, OtherFieldConfig> = {
  q2: {
    storageKey: Q2_OTHER_KEY,
    optionIndex: Q2_OTHER_OPTION_INDEX,
    maxLength: 60,
    placeholder: {
      vi: "Ví dụ: 250 × 350 mm",
      en: "e.g. 250 × 350 mm",
    },
    label: {
      vi: "Kích thước khác của em",
      en: "Your other picture size",
    },
  },
  q3: {
    storageKey: Q3_OTHER_KEY,
    optionIndex: Q3_OTHER_OPTION_INDEX,
    maxLength: 60,
    placeholder: {
      vi: "Ví dụ: Rái cá",
      en: "e.g. Otter",
    },
    label: {
      vi: "Loài vật khác của em",
      en: "Your other animal",
    },
  },
};

type StoredQuiz = {
  answers: Answers;
  otherTexts: Record<string, string>;
  freeTexts: Record<string, string>;
};

function readStoredQuiz(): StoredQuiz {
  const empty: StoredQuiz = { answers: {}, otherTexts: {}, freeTexts: {} };
  if (typeof localStorage === "undefined") {
    return empty;
  }
  try {
    const raw = localStorage.getItem(SESSION1_QUIZ_STORAGE_KEY);
    if (!raw) return empty;
    const parsed = JSON.parse(raw) as unknown;
    if (!parsed || typeof parsed !== "object" || Array.isArray(parsed)) {
      return empty;
    }
    const record = parsed as Record<string, unknown>;
    const answers: Answers = {};
    const otherTexts: Record<string, string> = {};
    const freeTexts: Record<string, string> = {};

    const otherKeyToQuestion: Record<string, string> = {
      [Q2_OTHER_KEY]: "q2",
      [Q3_OTHER_KEY]: "q3",
    };
    const freeTextKeys = new Set([Q4_TEXT_KEY, Q5_TEXT_KEY]);

    for (const [key, value] of Object.entries(record)) {
      if (key in otherKeyToQuestion) {
        if (typeof value === "string") {
          const questionId = otherKeyToQuestion[key];
          const max = otherFieldsByQuestion[questionId]?.maxLength ?? 60;
          otherTexts[questionId] = value.slice(0, max);
        }
        continue;
      }
      if (freeTextKeys.has(key)) {
        if (typeof value === "string") {
          freeTexts[key] = value.slice(0, 500);
        }
        continue;
      }
      // Skip legacy numeric choices for free-text questions.
      if (key === "q4" || key === "q5") {
        continue;
      }
      if (typeof value === "number" && Number.isInteger(value) && value >= 0) {
        answers[key] = value;
      }
    }
    return { answers, otherTexts, freeTexts };
  } catch {
    return empty;
  }
}

export function Session1Quiz() {
  const { t } = useAppUi();
  const [answers, setAnswers] = useState<Answers>({});
  const [otherTexts, setOtherTexts] = useState<Record<string, string>>({});
  const [freeTexts, setFreeTexts] = useState<Record<string, string>>({});
  const [hydrated, setHydrated] = useState(false);

  useEffect(() => {
    const stored = readStoredQuiz();
    setAnswers(stored.answers);
    setOtherTexts(stored.otherTexts);
    setFreeTexts(stored.freeTexts);
    setHydrated(true);
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    try {
      const payload: Record<string, number | string> = { ...answers };
      for (const [questionId, text] of Object.entries(otherTexts)) {
        if (!text) continue;
        const storageKey = otherFieldsByQuestion[questionId]?.storageKey;
        if (storageKey) {
          payload[storageKey] = text;
        }
      }
      for (const [key, text] of Object.entries(freeTexts)) {
        if (text) {
          payload[key] = text;
        }
      }
      localStorage.setItem(SESSION1_QUIZ_STORAGE_KEY, JSON.stringify(payload));
    } catch {
      // Ignore quota / private-mode failures.
    }
  }, [answers, otherTexts, freeTexts, hydrated]);

  function selectAnswer(questionId: string, optionIndex: number) {
    setAnswers((prev) => ({ ...prev, [questionId]: optionIndex }));
  }

  function setOtherText(questionId: string, value: string) {
    const max = otherFieldsByQuestion[questionId]?.maxLength ?? 60;
    setOtherTexts((prev) => ({ ...prev, [questionId]: value.slice(0, max) }));
  }

  function setFreeText(storageKey: string, value: string) {
    setFreeTexts((prev) => ({ ...prev, [storageKey]: value.slice(0, 500) }));
  }

  return (
    <div className="mt-3 space-y-5">
      <p className="text-sm leading-relaxed text-white/85">{t(session1QuizHint)}</p>
      {session1QuizQuestions.map((question, qIndex) => {
        const selected = answers[question.id];
        const name = `session1-quiz-${question.id}`;
        const otherConfig = otherFieldsByQuestion[question.id];
        const isFreeText = question.options.length === 0;

        if (isFreeText) {
          const example = question.freeTextExample
            ? t(question.freeTextExample)
            : "";
          const textareaId = `${name}-text`;
          const storageKey =
            question.id === "q4"
              ? Q4_TEXT_KEY
              : question.id === "q5"
                ? Q5_TEXT_KEY
                : `${question.id}Text`;
          const textValue = freeTexts[storageKey] ?? "";
          return (
            <fieldset key={question.id} className="min-w-0 border-0 p-0">
              <legend className="text-sm font-semibold leading-snug text-white sm:text-base">
                <span className="mr-1.5 text-white/70">{qIndex + 1}.</span>
                {t(question.prompt)}
              </legend>
              {example ? (
                <p className="mt-2 text-sm leading-snug text-white/75">{example}</p>
              ) : null}
              <textarea
                id={textareaId}
                rows={4}
                value={textValue}
                placeholder={example}
                aria-label={t(question.prompt)}
                onChange={(event) => setFreeText(storageKey, event.target.value)}
                className={[
                  "mt-2 box-border w-full min-h-11 resize-y rounded-xl border border-white/25 bg-white/10 px-3 py-2.5",
                  "text-sm leading-snug text-white placeholder:text-white/45",
                  "outline-none focus:outline focus:outline-2 focus:outline-offset-2 focus:outline-[var(--accent)]",
                ].join(" ")}
              />
            </fieldset>
          );
        }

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
                  !!otherConfig && optionIndex === otherConfig.optionIndex;
                const showOtherInput =
                  isOtherOption && selected === otherConfig.optionIndex;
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
                    {showOtherInput && otherConfig ? (
                      <input
                        id={`${name}-other-text`}
                        type="text"
                        value={otherTexts[question.id] ?? ""}
                        maxLength={otherConfig.maxLength}
                        placeholder={t(otherConfig.placeholder)}
                        aria-label={t(otherConfig.label)}
                        onChange={(event) =>
                          setOtherText(question.id, event.target.value)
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
