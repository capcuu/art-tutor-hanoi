import type { LocalizedString } from "@/lib/types";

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
      vi: "Em chọn loại màu gì?",
      en: "Which kind of colour will you choose?",
    },
    options: [
      { vi: "Màu chì", en: "Coloured pencils" },
      { vi: "Màu nước", en: "Watercolour" },
      { vi: "Dán giấy", en: "Paper collage" },
      { vi: "Màu sáp", en: "Crayons" },
      { vi: "Bút dạ màu", en: "Felt-tip markers" },
    ],
  },
  {
    id: "q2",
    prompt: {
      vi: "Kích thước tranh",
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
      vi: "Hãy chọn loài vật chính trong tranh của em nhé",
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
      vi: "Loài vật của em đang làm gì nhỉ?",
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
      vi: "Hãy tưởng tượng xem loài vật của em đang ở nơi như thế nào nhé?",
      en: "Imagine where your animal is. What is that place like?",
    },
    options: [],
    freeTextExample: {
      vi: "Ví dụ: Con hải ly đang ở bên bờ ao giữa vũ trụ bao la.",
      en: "e.g. The beaver is by the edge of a pond in the middle of the vast universe.",
    },
  },
];

export const session1QuizHint: LocalizedString = {
  vi: "Chọn đáp án và điền mô tả cho mỗi câu. Buổi 1 không cần upload tranh — nộp quiz + mô tả là đủ.",
  en: "Pick answers and write the descriptions. Session 1 does not need an artwork upload — quiz + description is enough.",
};

export const SESSION1_QUIZ_STORAGE_KEY = "kids-lms-session1-quiz";

export const SESSION1_Q2_OTHER_KEY = "q2Other";
export const SESSION1_Q3_OTHER_KEY = "q3Other";
export const SESSION1_Q4_TEXT_KEY = "q4Text";
export const SESSION1_Q5_TEXT_KEY = "q5Text";

export const SESSION1_Q2_OTHER_OPTION_INDEX = 2;
export const SESSION1_Q3_OTHER_OPTION_INDEX = 5;

export type Session1QuizAnswers = Record<string, number>;

export type Session1StoredQuiz = {
  answers: Session1QuizAnswers;
  otherTexts: Record<string, string>;
  freeTexts: Record<string, string>;
};

export type Session1QuizSnapshot = Record<string, string | number>;

/** Read Session 1 quiz answers from localStorage (browser only). */
export function readSession1StoredQuiz(): Session1StoredQuiz {
  const empty: Session1StoredQuiz = {
    answers: {},
    otherTexts: {},
    freeTexts: {},
  };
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
    const answers: Session1QuizAnswers = {};
    const otherTexts: Record<string, string> = {};
    const freeTexts: Record<string, string> = {};

    const otherKeyToQuestion: Record<string, string> = {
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
  if (typeof q1 !== "number" || q1 < 0 || q1 > 4) return false;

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
