"use client";

import { useEffect, useRef, useState } from "react";
import {
  EMPTY_SESSION1_STORED_QUIZ,
  SESSION1_Q1_OTHER_KEY,
  SESSION1_Q1_OTHER_OPTION_INDEX,
  SESSION1_Q2_OTHER_KEY,
  SESSION1_Q2_OTHER_OPTION_INDEX,
  SESSION1_Q3_OTHER_KEY,
  SESSION1_Q3_OTHER_OPTION_INDEX,
  SESSION1_Q4_TEXT_KEY,
  SESSION1_Q5_TEXT_KEY,
  parseSession1QuizSnapshot,
  readSession1StudentQuiz,
  toSession1QuizSnapshot,
  writeSession1StudentQuiz,
  session1QuizHint,
  session1QuizQuestions,
  type Session1QuizAnswers,
} from "@/data/session1Quiz";
import { useAppUi } from "@/lib/i18n";
import { useStudentAuth } from "@/lib/studentAuth";
import { loadSession1Answers, saveSession1Answers } from "@/lib/threadServer";
import type { LocalizedString } from "@/lib/types";

type OtherFieldConfig = {
  storageKey: string;
  optionIndex: number;
  maxLength: number;
  placeholder: LocalizedString;
  label: LocalizedString;
};

const otherFieldsByQuestion: Record<string, OtherFieldConfig> = {
  q1: {
    storageKey: SESSION1_Q1_OTHER_KEY,
    optionIndex: SESSION1_Q1_OTHER_OPTION_INDEX,
    maxLength: 60,
    placeholder: {
      vi: "Nhập chất liệu bạn muốn dùng (ví dụ: màu chì, sáp dầu, acrylic...)",
      en: "Enter the medium you want to use (e.g. colored pencil, oil pastel, acrylic...)",
    },
    label: {
      vi: "Chất liệu khác",
      en: "Your other medium",
    },
  },
  q2: {
    storageKey: SESSION1_Q2_OTHER_KEY,
    optionIndex: SESSION1_Q2_OTHER_OPTION_INDEX,
    maxLength: 60,
    placeholder: {
      vi: "Ví dụ: 250 × 350 mm",
      en: "e.g. 250 × 350 mm",
    },
    label: {
      vi: "Kích thước khác",
      en: "Your other picture size",
    },
  },
  q3: {
    storageKey: SESSION1_Q3_OTHER_KEY,
    optionIndex: SESSION1_Q3_OTHER_OPTION_INDEX,
    maxLength: 60,
    placeholder: {
      vi: "Ví dụ: Rái cá",
      en: "e.g. Otter",
    },
    label: {
      vi: "Loài vật khác",
      en: "Your other animal",
    },
  },
};

type SaveState = "idle" | "saving" | "saved" | "error";

const SERVER_SAVE_DELAY_MS = 900;

export function Session1Quiz() {
  const { status: authStatus, student } = useStudentAuth();
  const studentId = authStatus === "in" && student ? student.id : null;
  // Remount per account so no in-memory answers carry over when switching accounts.
  return (
    <Session1QuizForStudent
      key={studentId ?? "guest"}
      studentId={studentId}
      authLoading={authStatus === "loading"}
    />
  );
}

function Session1QuizForStudent({
  studentId,
  authLoading,
}: {
  studentId: string | null;
  authLoading: boolean;
}) {
  const { t } = useAppUi();
  const [answers, setAnswers] = useState<Session1QuizAnswers>({});
  const [otherTexts, setOtherTexts] = useState<Record<string, string>>({});
  const [freeTexts, setFreeTexts] = useState<Record<string, string>>({});
  // Student id whose answers are currently loaded (null until loaded).
  const [loadedFor, setLoadedFor] = useState<string | null>(null);
  const [dirty, setDirty] = useState(false);
  const [saveState, setSaveState] = useState<SaveState>("idle");
  const saveTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const pendingSave = useRef<Record<string, number | string> | null>(null);

  // Flush a pending debounced save if the student leaves the page.
  useEffect(() => {
    return () => {
      if (saveTimer.current) clearTimeout(saveTimer.current);
      if (pendingSave.current) {
        void saveSession1Answers(pendingSave.current);
        pendingSave.current = null;
      }
    };
  }, []);
  const hydrated = loadedFor !== null && loadedFor === studentId;

  // Load this student's answers: server database first, then this student's own browser cache.
  useEffect(() => {
    if (authLoading || !studentId) return;
    let cancel = false;
    const apply = (stored: {
      answers: Session1QuizAnswers;
      otherTexts: Record<string, string>;
      freeTexts: Record<string, string>;
    }) => {
      setAnswers(stored.answers);
      setOtherTexts(stored.otherTexts);
      setFreeTexts(stored.freeTexts);
      setLoadedFor(studentId);
    };
    void loadSession1Answers().then((result) => {
      if (cancel) return;
      if (result.ok && result.studentId === studentId && result.answers !== null) {
        const stored = parseSession1QuizSnapshot(result.answers);
        writeSession1StudentQuiz(studentId, toSession1QuizSnapshot(stored));
        window.dispatchEvent(new Event("kids-lms-session1-quiz-changed"));
        apply(stored);
        return;
      }
      // No server row yet (or server unreachable): use only this student's cache.
      const cached =
        result.ok || result.status !== 401
          ? readSession1StudentQuiz(studentId)
          : EMPTY_SESSION1_STORED_QUIZ;
      apply(cached);
    });
    return () => {
      cancel = true;
    };
  }, [authLoading, studentId]);

  function buildPayload(): Record<string, number | string> {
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
    return payload;
  }

  // Cache edits for this student only, and notify the Session 1 submit panel.
  useEffect(() => {
    if (!hydrated || !studentId) return;
    writeSession1StudentQuiz(studentId, buildPayload());
    window.dispatchEvent(new Event("kids-lms-session1-quiz-changed"));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [answers, otherTexts, freeTexts, hydrated, studentId]);

  // Save edits to the server database (per student), debounced.
  useEffect(() => {
    if (!hydrated || !studentId || !dirty) return;
    const payload = buildPayload();
    pendingSave.current = payload;
    if (saveTimer.current) clearTimeout(saveTimer.current);
    saveTimer.current = setTimeout(() => {
      pendingSave.current = null;
      setSaveState("saving");
      void saveSession1Answers(payload).then((result) => {
        setSaveState(result.ok ? "saved" : "error");
      });
    }, SERVER_SAVE_DELAY_MS);
    return () => {
      if (saveTimer.current) clearTimeout(saveTimer.current);
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [answers, otherTexts, freeTexts, dirty, hydrated, studentId]);

  function markDirty() {
    setDirty(true);
  }

  function selectAnswer(questionId: string, optionIndex: number) {
    markDirty();
    setAnswers((prev) => ({ ...prev, [questionId]: optionIndex }));
  }

  function setOtherText(questionId: string, value: string) {
    const max = otherFieldsByQuestion[questionId]?.maxLength ?? 60;
    markDirty();
    setOtherTexts((prev) => ({ ...prev, [questionId]: value.slice(0, max) }));
  }

  function setFreeText(storageKey: string, value: string) {
    markDirty();
    setFreeTexts((prev) => ({ ...prev, [storageKey]: value.slice(0, 500) }));
  }

  return (
    <div className="mt-3 space-y-5" aria-busy={!hydrated}>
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
              ? SESSION1_Q4_TEXT_KEY
              : question.id === "q5"
                ? SESSION1_Q5_TEXT_KEY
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
                disabled={!hydrated}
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
                        disabled={!hydrated}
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
                        disabled={!hydrated}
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
      {studentId && hydrated && saveState !== "idle" ? (
        <p
          role="status"
          aria-live="polite"
          className={[
            "text-xs leading-snug",
            saveState === "error" ? "text-amber-200" : "text-white/70",
          ].join(" ")}
        >
          {saveState === "saving"
            ? t({ vi: "Đang lưu câu trả lời…", en: "Saving your answers…" })
            : saveState === "saved"
              ? t({
                  vi: "Đã lưu câu trả lời Buổi 1 vào hệ thống.",
                  en: "Your Session 1 answers are saved.",
                })
              : t({
                  vi: "Chưa lưu được lên hệ thống. Câu trả lời vẫn được giữ trên máy này, bạn thử lại sau nhé.",
                  en: "Could not save to the server yet. Your answers are kept on this device; please try again later.",
                })}
        </p>
      ) : null}
    </div>
  );
}
