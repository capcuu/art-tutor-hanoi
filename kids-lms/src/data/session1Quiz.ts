import type { Locale, LocalizedString } from "@/lib/types";

export type Session1QuizQuestion = {
  id: string;
  prompt: LocalizedString;
  /** Multiple-choice options. Empty for free-text questions. */
  options: LocalizedString[];
  /** Optional free-text example shown under the prompt (and as textarea placeholder). */
  freeTextExample?: LocalizedString;
};

/** Planning choices for Session 1 — no correct/incorrect answers. */
export const session1QuizQuestions: Session1QuizQuestion[] = [
  {
    id: "q1",
    prompt: {
      vi: "Chọn chất liệu",
      en: "Which medium will you choose?",
    },
    options: [
      { vi: "Màu chì", en: "Coloured pencils" },
      { vi: "Màu nước", en: "Watercolour" },
      { vi: "Dán giấy", en: "Paper collage" },
      { vi: "Màu sáp", en: "Crayons" },
      { vi: "Bút dạ màu", en: "Felt-tip markers" },
      { vi: "Khác (tự điền chất liệu)", en: "Other (enter your medium)" },
    ],
  },
  {
    id: "q2",
    prompt: {
      vi: "Chọn kích thước tranh",
      en: "Picture size",
    },
    options: [
      { vi: "A4 (210 × 297 mm)", en: "A4 (210 × 297 mm)" },
      { vi: "A3 (297 × 420 mm)", en: "A3 (297 × 420 mm)" },
      { vi: "Khác (tự điền kích thước)", en: "Other (write your size)" },
    ],
  },
  {
    id: "q3",
    prompt: {
      vi: "Chọn loài vật chính trong tranh",
      en: "Choose the main animal in your picture",
    },
    options: [
      { vi: "Voi", en: "Elephant" },
      { vi: "Bọ cánh cứng", en: "Beetle" },
      { vi: "Hải ly", en: "Beaver" },
      { vi: "Chim gõ kiến", en: "Woodpecker" },
      { vi: "San hô", en: "Coral" },
      { vi: "Khác (tự điền loài vật)", en: "Other (write your animal)" },
    ],
  },
  {
    id: "q4",
    prompt: {
      vi: "Loài vật đang làm gì?",
      en: "What is your animal doing?",
    },
    options: [],
    freeTextExample: {
      vi: "Ví dụ: Con hải ly đang đứng ăn cây để chuẩn bị làm con đập ngăn dòng sông.",
      en: "e.g. The beaver is standing and eating a tree to get ready to build a dam across the river.",
    },
  },
  {
    id: "q5",
    prompt: {
      vi: "Loài vật đang ở đâu? Môi trường đó như thế nào?",
      en: "Imagine where your animal is. What is that place like?",
    },
    options: [],
    freeTextExample: {
      vi: "Ví dụ: Con hải ly đang đắp đập gỗ bên bờ suối xanh mát trong khu rừng.",
      en: "e.g. The beaver is building a wooden dam beside a clear forest stream.",
    },
  },
];

export const session1QuizHint: LocalizedString = {
  vi: "Chọn đáp án và điền mô tả cho mỗi câu. Buổi 1 không cần nộp ảnh tranh — nộp quiz và mô tả là đủ.",
  en: "Pick answers and write the descriptions. Session 1 does not need an artwork upload — quiz + description is enough.",
};

export const SESSION1_QUIZ_STORAGE_KEY = "kids-lms-session1-quiz";

export const SESSION1_Q1_OTHER_KEY = "q1Other";
export const SESSION1_Q2_OTHER_KEY = "q2Other";
export const SESSION1_Q3_OTHER_KEY = "q3Other";
export const SESSION1_Q4_TEXT_KEY = "q4Text";
export const SESSION1_Q5_TEXT_KEY = "q5Text";

export const SESSION1_Q1_OTHER_OPTION_INDEX = 5;
export const SESSION1_Q2_OTHER_OPTION_INDEX = 2;
export const SESSION1_Q3_OTHER_OPTION_INDEX = 5;

export type Session1QuizAnswers = Record<string, number>;

export type Session1StoredQuiz = {
  answers: Session1QuizAnswers;
  otherTexts: Record<string, string>;
  freeTexts: Record<string, string>;
};

export type Session1QuizSnapshot = Record<string, string | number>;

export const EMPTY_SESSION1_STORED_QUIZ: Session1StoredQuiz = {
  answers: {},
  otherTexts: {},
  freeTexts: {},
};

/**
 * Per-student browser cache key. The legacy shared key (SESSION1_QUIZ_STORAGE_KEY)
 * is never read for a signed-in student, so answers do not leak between accounts
 * on the same browser.
 */
export function session1QuizStorageKeyFor(studentId: string): string {
  return SESSION1_QUIZ_STORAGE_KEY + ":" + studentId;
}

/** Parse a Session 1 quiz snapshot (localStorage JSON or server answers). */
export function parseSession1QuizSnapshot(value: unknown): Session1StoredQuiz {
  return readSession1StoredQuiz(undefined, value);
}

/** Read this student's cached Session 1 quiz answers from localStorage (browser only). */
export function readSession1StudentQuiz(studentId: string): Session1StoredQuiz {
  if (typeof localStorage === "undefined") return EMPTY_SESSION1_STORED_QUIZ;
  try {
    const raw = localStorage.getItem(session1QuizStorageKeyFor(studentId));
    if (!raw) return EMPTY_SESSION1_STORED_QUIZ;
    return parseSession1QuizSnapshot(JSON.parse(raw) as unknown);
  } catch {
    return EMPTY_SESSION1_STORED_QUIZ;
  }
}

/** Cache this student's Session 1 quiz answers in localStorage (browser only). */
export function writeSession1StudentQuiz(
  studentId: string,
  payload: Record<string, number | string>,
): void {
  try {
    localStorage.setItem(
      session1QuizStorageKeyFor(studentId),
      JSON.stringify(payload),
    );
  } catch {
    // Ignore quota / private-mode failures.
  }
}

/** Read Session 1 quiz answers from localStorage (browser only). */
export function readSession1StoredQuiz(
  studentId?: string,
  override?: unknown,
): Session1StoredQuiz {
  const empty: Session1StoredQuiz = {
    answers: {},
    otherTexts: {},
    freeTexts: {},
  };
  if (override === undefined && typeof localStorage === "undefined") {
    return empty;
  }
  try {
    let parsed: unknown;
    if (override !== undefined) {
      parsed = override;
    } else {
      const raw = localStorage.getItem(
        studentId ? session1QuizStorageKeyFor(studentId) : SESSION1_QUIZ_STORAGE_KEY,
      );
      if (!raw) return empty;
      parsed = JSON.parse(raw) as unknown;
    }
    if (!parsed || typeof parsed !== "object" || Array.isArray(parsed)) {
      return empty;
    }
    const record = parsed as Record<string, unknown>;
    const answers: Session1QuizAnswers = {};
    const otherTexts: Record<string, string> = {};
    const freeTexts: Record<string, string> = {};

    const otherKeyToQuestion: Record<string, string> = {
      [SESSION1_Q1_OTHER_KEY]: "q1",
      [SESSION1_Q2_OTHER_KEY]: "q2",
      [SESSION1_Q3_OTHER_KEY]: "q3",
    };
    const freeTextKeys = new Set([
      SESSION1_Q4_TEXT_KEY,
      SESSION1_Q5_TEXT_KEY,
    ]);

    for (const [key, value] of Object.entries(record)) {
      if (key in otherKeyToQuestion) {
        if (typeof value === "string") {
          const questionId = otherKeyToQuestion[key];
          otherTexts[questionId] = value.slice(0, 60);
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

/** True when every Session 1 question (including Other + free-text descriptions) is filled. */
export function isSession1QuizComplete(quiz: Session1StoredQuiz): boolean {
  const q1 = quiz.answers.q1;
  if (typeof q1 !== "number" || q1 < 0 || q1 > SESSION1_Q1_OTHER_OPTION_INDEX) return false;
  if (q1 === SESSION1_Q1_OTHER_OPTION_INDEX) {
    if (!(quiz.otherTexts.q1 ?? "").trim()) return false;
  }

  const q2 = quiz.answers.q2;
  if (typeof q2 !== "number" || q2 < 0 || q2 > 2) return false;
  if (q2 === SESSION1_Q2_OTHER_OPTION_INDEX) {
    if (!(quiz.otherTexts.q2 ?? "").trim()) return false;
  }

  const q3 = quiz.answers.q3;
  if (typeof q3 !== "number" || q3 < 0 || q3 > 5) return false;
  if (q3 === SESSION1_Q3_OTHER_OPTION_INDEX) {
    if (!(quiz.otherTexts.q3 ?? "").trim()) return false;
  }

  const q4 = (quiz.freeTexts[SESSION1_Q4_TEXT_KEY] ?? "").trim();
  const q5 = (quiz.freeTexts[SESSION1_Q5_TEXT_KEY] ?? "").trim();
  return q4.length > 0 && q5.length > 0;
}

/** Flatten quiz into a submission snapshot (quiz answers + description fields). */
export function toSession1QuizSnapshot(
  quiz: Session1StoredQuiz,
): Session1QuizSnapshot {
  const snapshot: Session1QuizSnapshot = { ...quiz.answers };
  if (quiz.otherTexts.q1) snapshot[SESSION1_Q1_OTHER_KEY] = quiz.otherTexts.q1;
  if (quiz.otherTexts.q2) snapshot[SESSION1_Q2_OTHER_KEY] = quiz.otherTexts.q2;
  if (quiz.otherTexts.q3) snapshot[SESSION1_Q3_OTHER_KEY] = quiz.otherTexts.q3;
  if (quiz.freeTexts[SESSION1_Q4_TEXT_KEY]) {
    snapshot[SESSION1_Q4_TEXT_KEY] = quiz.freeTexts[SESSION1_Q4_TEXT_KEY];
  }
  if (quiz.freeTexts[SESSION1_Q5_TEXT_KEY]) {
    snapshot[SESSION1_Q5_TEXT_KEY] = quiz.freeTexts[SESSION1_Q5_TEXT_KEY];
  }
  return snapshot;
}

/** Combined description text from free-text answers (q4 + q5). */
export function session1DescriptionFromQuiz(quiz: Session1StoredQuiz): string {
  const q4 = (quiz.freeTexts[SESSION1_Q4_TEXT_KEY] ?? "").trim();
  const q5 = (quiz.freeTexts[SESSION1_Q5_TEXT_KEY] ?? "").trim();
  return [q4, q5].filter(Boolean).join("\n\n");
}

export type Session1AnswerRow = {
  id: string;
  label: string;
  value: string;
};

/** Format a Session 1 quiz snapshot into readable Q1–Q5 rows for student & teacher views. */
export function formatSession1AnswerRows(
  answers: Session1QuizSnapshot,
  locale: Locale,
): Session1AnswerRow[] {
  return session1QuizQuestions.map((question, index) => {
    const label = (index + 1) + ". " + question.prompt[locale];
    if (question.options.length === 0) {
      const key =
        question.id === "q4"
          ? SESSION1_Q4_TEXT_KEY
          : question.id === "q5"
            ? SESSION1_Q5_TEXT_KEY
            : question.id + "Text";
      const text = String(answers[key] ?? "").trim();
      return { id: question.id, label, value: text || "—" };
    }
    const selected = answers[question.id];
    if (typeof selected !== "number" || !question.options[selected]) {
      return { id: question.id, label, value: "—" };
    }
    let value = question.options[selected][locale];
    if (question.id === "q1" && selected === SESSION1_Q1_OTHER_OPTION_INDEX) {
      const other = String(answers[SESSION1_Q1_OTHER_KEY] ?? "").trim();
      if (other) value = value + ": " + other;
    }
    if (question.id === "q2" && selected === SESSION1_Q2_OTHER_OPTION_INDEX) {
      const other = String(answers[SESSION1_Q2_OTHER_KEY] ?? "").trim();
      if (other) value = value + ": " + other;
    }
    if (question.id === "q3" && selected === SESSION1_Q3_OTHER_OPTION_INDEX) {
      const other = String(answers[SESSION1_Q3_OTHER_KEY] ?? "").trim();
      if (other) value = value + ": " + other;
    }
    return { id: question.id, label, value };
  });
}
