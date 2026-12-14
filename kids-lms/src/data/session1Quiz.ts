import type { LocalizedString } from "@/lib/types";

export type Session1QuizQuestion = {
  id: string;
  prompt: LocalizedString;
  options: LocalizedString[];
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
    ],
  },
  {
    id: "q4",
    prompt: {
      vi: "Loài vật của em đang làm gì nhỉ?",
      en: "What is your animal doing?",
    },
    options: [
      { vi: "Đang ăn cây", en: "Eating trees" },
      { vi: "Đang đẩy phân", en: "Rolling dung" },
      { vi: "Đang bơi với đàn con", en: "Swimming with its babies" },
      { vi: "Đang gõ vào thân cây thật mạnh", en: "Knocking hard on a tree trunk" },
    ],
  },
  {
    id: "q5",
    prompt: {
      vi: "Hãy tưởng tượng xem loài vật của em đang ở nơi như thế nào nhé?",
      en: "Imagine where your animal is. What is that place like?",
    },
    options: [
      { vi: "Rừng rậm", en: "Dense forest" },
      { vi: "Bãi đất trống", en: "Open land" },
      { vi: "Ao hồ", en: "Pond or lake" },
      { vi: "Giữa đại dương", en: "In the middle of the ocean" },
      { vi: "Trên các thân cây", en: "On tree trunks" },
    ],
  },
];

export const session1QuizHint: LocalizedString = {
  vi: "Chọn một đáp án cho mỗi câu nhé.",
  en: "Choose one answer for each question.",
};

export const SESSION1_QUIZ_STORAGE_KEY = "kids-lms-session1-quiz";
