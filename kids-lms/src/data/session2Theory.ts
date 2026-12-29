import {
  SESSION1_Q1_OTHER_KEY,
  SESSION1_Q1_OTHER_OPTION_INDEX,
  SESSION1_Q2_OTHER_KEY,
  SESSION1_Q2_OTHER_OPTION_INDEX,
  SESSION1_Q3_OTHER_KEY,
  SESSION1_Q3_OTHER_OPTION_INDEX,
  SESSION1_Q4_TEXT_KEY,
  SESSION1_Q5_TEXT_KEY,
  session1QuizQuestions,
  type Session1QuizSnapshot,
  type Session1StoredQuiz,
} from "@/data/session1Quiz";
import type { LocalizedString, StoredSessionGuidance } from "@/lib/types";
import type { ThreadAgeGroup } from "@/lib/threadServer";

/** Fields sent to the server so Gemini can write richer sketch notes. No API key. */
export type Session2GuidanceRequest = {
  subjectVi: string;
  subjectEn: string;
  action: string;
  place: string;
  mediumVi: string;
  mediumEn: string;
  sizeVi: string;
  sizeEn: string;
  /** Registered age group: 4-7 → "bé", 8-11 → "em", 12-16 / missing → "bạn". */
  ageGroup?: ThreadAgeGroup;
};

export type Session2TheoryModel = {
  /** True when Session 1 has a usable main animal (including a filled Other). */
  hasSubject: boolean;
  rows: { label: LocalizedString; value: LocalizedString }[];
  /** Template copy. Shown immediately, and kept if Gemini is unavailable. */
  paragraphs: LocalizedString[];
  /** Null when Session 1 has no animal yet. */
  request: Session2GuidanceRequest | null;
};

type SubjectBits = {
  phrase: LocalizedString;
  short: LocalizedString;
  search: LocalizedString;
};

/**
 * Sketch-search hints keyed by Session 1 question 3 option index.
 * Index 5 is "Other" and is built from the student's own text.
 */
const KNOWN_SUBJECTS: SubjectBits[] = [
  {
    phrase: { vi: "con voi", en: "an elephant" },
    short: { vi: "voi", en: "the elephant" },
    search: {
      vi: "con voi đang làm việc, con voi tương tác với cây cối, kéo gỗ hoặc đứng gần nước",
      en: "an elephant at work, an elephant interacting with trees, pulling logs, or standing near water",
    },
  },
  {
    phrase: { vi: "con bọ cánh cứng", en: "a beetle" },
    short: { vi: "bọ cánh cứng", en: "the beetle" },
    search: {
      vi: "con bọ cánh cứng đang làm việc, bọ tương tác với lá, vỏ cây, gỗ hoặc mặt đất",
      en: "a beetle at work, a beetle on leaves, bark, wood, or the ground",
    },
  },
  {
    phrase: { vi: "con hải ly", en: "a beaver" },
    short: { vi: "hải ly", en: "the beaver" },
    search: {
      vi: "con hải ly đang làm việc, hải ly gặm cây, xây đập hoặc ở bờ sông",
      en: "a beaver at work, a beaver chewing trees, building a dam, or at the riverbank",
    },
  },
  {
    phrase: { vi: "con chim gõ kiến", en: "a woodpecker" },
    short: { vi: "chim gõ kiến", en: "the woodpecker" },
    search: {
      vi: "con chim gõ kiến đang làm việc, chim gõ kiến tương tác với thân cây và cành",
      en: "a woodpecker at work, a woodpecker on a tree trunk and branches",
    },
  },
  {
    phrase: { vi: "san hô", en: "coral" },
    short: { vi: "san hô", en: "the coral" },
    search: {
      vi: "san hô trong rạn, san hô tương tác với nước, cá và đá xung quanh",
      en: "coral on a reef, coral interacting with water, fish, and the rock around it",
    },
  },
];

const ROW_LABELS: Record<string, LocalizedString> = {
  q3: { vi: "Loài vật / chủ thể", en: "Animal / subject" },
  q4: { vi: "Hành động", en: "Action" },
  q5: { vi: "Nơi / môi trường", en: "Place / setting" },
  q1: { vi: "Chất liệu", en: "Medium" },
  q2: { vi: "Kích thước", en: "Picture size" },
};

const FALLBACK_PARAGRAPHS: LocalizedString[] = [
  {
    vi: "Chưa có loài vật từ buổi 1, nên gợi ý dưới đây còn chung. Làm xong quiz buổi 1 (chọn loài, viết việc đang làm và nơi ở) rồi mở lại buổi 2 — phần này sẽ gọi đúng loài đã chọn.",
    en: "Session 1 does not have a main animal yet, so this hint stays general. Finish the Session 1 quiz (pick the animal, write what it is doing and where it is), then reopen Session 2 — this section will name your animal.",
  },
  {
    vi: "Trong lúc đó: ký họa kỹ sư sinh thái đang tương tác với môi trường xung quanh. Tìm trên mạng hình ảnh loài đó đang làm việc, tương tác với cây cối hoặc nơi sống. Rồi vẽ nhiều dáng, nhiều hành động và môi trường xung quanh.",
    en: "Meanwhile: sketch the engineer species interacting with its surroundings. Search online for pictures of that animal at work, with trees or the place it lives. Then draw many poses, many actions, and the surrounding environment.",
  },
];

type NormalizedAnswers = {
  q1: number | null;
  q2: number | null;
  q3: number | null;
  q1Other: string;
  q2Other: string;
  q3Other: string;
  action: string;
  place: string;
};

function clip(value: string, max: number): string {
  return value.trim().slice(0, max);
}

function asIndex(value: unknown, max: number): number | null {
  if (typeof value !== "number" || !Number.isInteger(value) || value < 0 || value > max) {
    return null;
  }
  return value;
}

function asText(value: unknown, max: number): string {
  return typeof value === "string" ? clip(value, max) : "";
}

function optionLabel(questionId: string, index: number): LocalizedString | null {
  const question = session1QuizQuestions.find((item) => item.id === questionId);
  return question?.options[index] ?? null;
}

function sameBoth(text: string): LocalizedString {
  return { vi: text, en: text };
}

function customSubject(name: string): SubjectBits {
  return {
    phrase: { vi: `“${name}”`, en: `“${name}”` },
    short: { vi: name, en: name },
    search: {
      vi: `${name} đang làm việc, ${name} tương tác với cây cối và môi trường xung quanh`,
      en: `${name} at work, and ${name} interacting with trees and the surrounding environment`,
    },
  };
}

function subjectFrom(answers: NormalizedAnswers): SubjectBits | null {
  if (answers.q3 === null) return null;
  if (answers.q3 === SESSION1_Q3_OTHER_OPTION_INDEX) {
    return answers.q3Other ? customSubject(answers.q3Other) : null;
  }
  return KNOWN_SUBJECTS[answers.q3] ?? null;
}

function choiceValue(
  questionId: "q1" | "q2" | "q3",
  index: number | null,
  otherText: string,
  otherIndex: number,
): LocalizedString | null {
  if (index === null) return null;
  if (index === otherIndex && otherText) return sameBoth(otherText);
  return optionLabel(questionId, index);
}

function paragraphsFor(
  subject: SubjectBits | null,
  action: string,
  place: string,
): LocalizedString[] {
  if (!subject) return FALLBACK_PARAGRAPHS;

  const paragraphs: LocalizedString[] = [
    {
      vi: `Buổi 1 đã chọn ${subject.phrase.vi}. Gợi ý: ký họa ${subject.phrase.vi}, với các hoạt động tương tác với môi trường xung quanh.`,
      en: `In Session 1 you chose ${subject.phrase.en}. Suggestion: sketch ${subject.phrase.en}, with actions that interact with the surroundings.`,
    },
    {
      vi: `Cách làm: tìm trên mạng hình ảnh ${subject.search.vi}. Rồi vẽ nhiều dáng, nhiều hành động và môi trường xung quanh ${subject.short.vi}.`,
      en: `How: search online for pictures of ${subject.search.en}. Then draw many poses, many actions, and the environment around ${subject.short.en}.`,
    },
  ];

  if (action && place) {
    paragraphs.push({
      vi: `Bám ý đã viết ở buổi 1: hành động — «${action}»; nơi — «${place}». Tìm thêm ảnh gần với ý đó, rồi phác nhiều dáng của hành động ấy trong môi trường đó.`,
      en: `Stay with what you wrote in Session 1: action — “${action}”; place — “${place}”. Search for more pictures close to that idea, then sketch many poses of that action in that environment.`,
    });
  } else if (action) {
    paragraphs.push({
      vi: `Bám hành động đã viết ở buổi 1: «${action}». Tìm thêm ảnh gần với việc đó, rồi phác nhiều dáng của hành động ấy.`,
      en: `Stay with the action you wrote in Session 1: “${action}”. Search for more pictures of that activity, then sketch many poses of it.`,
    });
  } else if (place) {
    paragraphs.push({
      vi: `Bám nơi đã viết ở buổi 1: «${place}». Tìm thêm ảnh của nơi đó, rồi phác môi trường xung quanh cùng nhiều dáng trong cảnh ấy.`,
      en: `Stay with the place you wrote in Session 1: “${place}”. Search for more pictures of that place, then sketch the surroundings and many poses in that setting.`,
    });
  }

  return paragraphs;
}

function modelFrom(answers: NormalizedAnswers): Session2TheoryModel {
  const subject = subjectFrom(answers);
  const animal = choiceValue(
    "q3",
    answers.q3,
    answers.q3Other,
    SESSION1_Q3_OTHER_OPTION_INDEX,
  );
  const medium = choiceValue(
    "q1",
    answers.q1,
    answers.q1Other,
    SESSION1_Q1_OTHER_OPTION_INDEX,
  );
  const size = choiceValue(
    "q2",
    answers.q2,
    answers.q2Other,
    SESSION1_Q2_OTHER_OPTION_INDEX,
  );

  const rows: Session2TheoryModel["rows"] = [];
  if (subject && animal) rows.push({ label: ROW_LABELS.q3, value: animal });
  if (answers.action) rows.push({ label: ROW_LABELS.q4, value: sameBoth(answers.action) });
  if (answers.place) rows.push({ label: ROW_LABELS.q5, value: sameBoth(answers.place) });
  if (medium) rows.push({ label: ROW_LABELS.q1, value: medium });
  if (size) rows.push({ label: ROW_LABELS.q2, value: size });

  return {
    hasSubject: subject !== null,
    rows,
    paragraphs: paragraphsFor(subject, answers.action, answers.place),
    request:
      subject && animal
        ? {
            subjectVi: animal.vi,
            subjectEn: animal.en,
            action: answers.action,
            place: answers.place,
            mediumVi: medium?.vi ?? "",
            mediumEn: medium?.en ?? "",
            sizeVi: size?.vi ?? "",
            sizeEn: size?.en ?? "",
          }
        : null,
  };
}

function cleanGeminiParagraphs(value: unknown): string[] | null {
  if (!Array.isArray(value) || value.length < 1 || value.length > 4) return null;
  const paragraphs: string[] = [];
  for (const item of value) {
    if (typeof item !== "string") return null;
    const text = item.trim();
    if (text.length < 40 || text.length > 800) return null;
    if (/https?:\/\//i.test(text) || /<script/i.test(text)) return null;
    paragraphs.push(text);
  }
  return paragraphs;
}

/**
 * Accept a Gemini JSON body only when both languages name the chosen animal.
 * Otherwise the caller keeps the template paragraphs.
 */
export function paragraphsFromGemini(
  data: unknown,
  request: Session2GuidanceRequest,
): LocalizedString[] | null {
  if (!data || typeof data !== "object") return null;
  const record = data as Record<string, unknown>;
  const vi = cleanGeminiParagraphs(record.vi);
  const en = cleanGeminiParagraphs(record.en);
  if (!vi || !en || vi.length !== en.length) return null;
  const subjectVi = request.subjectVi.trim().toLowerCase();
  const subjectEn = request.subjectEn.trim().toLowerCase();
  if (!subjectVi || !subjectEn) return null;
  if (!vi.join(" ").toLowerCase().includes(subjectVi)) return null;
  if (!en.join(" ").toLowerCase().includes(subjectEn)) return null;
  return vi.map((paragraph, index) => ({ vi: paragraph, en: en[index] }));
}

function fromSnapshot(snapshot: Session1QuizSnapshot): NormalizedAnswers {
  return {
    q1: asIndex(snapshot.q1, SESSION1_Q1_OTHER_OPTION_INDEX),
    q2: asIndex(snapshot.q2, 2),
    q3: asIndex(snapshot.q3, SESSION1_Q3_OTHER_OPTION_INDEX),
    q1Other: asText(snapshot[SESSION1_Q1_OTHER_KEY], 60),
    q2Other: asText(snapshot[SESSION1_Q2_OTHER_KEY], 60),
    q3Other: asText(snapshot[SESSION1_Q3_OTHER_KEY], 60),
    action: asText(snapshot[SESSION1_Q4_TEXT_KEY], 500),
    place: asText(snapshot[SESSION1_Q5_TEXT_KEY], 500),
  };
}

function fromStored(quiz: Session1StoredQuiz): NormalizedAnswers {
  return {
    q1: asIndex(quiz.answers.q1, SESSION1_Q1_OTHER_OPTION_INDEX),
    q2: asIndex(quiz.answers.q2, 2),
    q3: asIndex(quiz.answers.q3, SESSION1_Q3_OTHER_OPTION_INDEX),
    q1Other: asText(quiz.otherTexts.q1, 60),
    q2Other: asText(quiz.otherTexts.q2, 60),
    q3Other: asText(quiz.otherTexts.q3, 60),
    action: asText(quiz.freeTexts[SESSION1_Q4_TEXT_KEY], 500),
    place: asText(quiz.freeTexts[SESSION1_Q5_TEXT_KEY], 500),
  };
}

/**
 * Prefer the Session 1 submission snapshot when it names an animal.
 * Otherwise use the in-progress quiz in localStorage.
 * If neither has a subject, keep whichever source has more saved choices
 * and show the general sketch hint.
 */
export function pickSession1Guidance(
  snapshot: Session1QuizSnapshot | undefined,
  stored: Session1StoredQuiz,
): Session2TheoryModel {
  const fromLive = modelFrom(fromStored(stored));
  if (!snapshot) return fromLive;
  const fromSubmitted = modelFrom(fromSnapshot(snapshot));
  if (fromSubmitted.hasSubject) return fromSubmitted;
  if (fromLive.hasSubject) return fromLive;
  if (fromSubmitted.rows.length >= fromLive.rows.length && fromSubmitted.rows.length > 0) {
    return fromSubmitted;
  }
  return fromLive.rows.length > 0 ? fromLive : fromSubmitted;
}

/** Previously saved Gemini VI paragraphs for the sample student's elephant sketch notes. */
const SAMPLE_ELEPHANT_SAVED_VI = [
  'Em đã chọn con voi cho bức tranh Global Canvas của mình và đó là một lựa chọn tuyệt vời. Trong tự nhiên, voi là loài động vật kỹ sư sinh thái quan trọng, chúng thường dùng vòi để kéo những khúc gỗ lớn, xô đổ cây nhỏ để tạo khoảng trống cho ánh sáng chiếu xuống và dọn đường đi trong rừng. Khi sinh sống ở vùng rừng Tây Nguyên, voi còn ăn lá cây, uống nước ở các dòng suối và để lại dấu chân lớn làm nơi sinh sống cho nhiều loài sinh vật nhỏ, góp phần giữ cho khu rừng luôn xanh tốt.',
  'Để có thêm ý tưởng phác thảo, em hãy tìm kiếm hình ảnh tham khảo trên mạng về các tư thế của con voi trong tự nhiên. Em có thể tìm kiếm các từ khóa như con voi kéo gỗ, voi trong rừng Tây Nguyên, và voi tương tác với cây cối xung quanh để quan sát kỹ hơn về hình dáng cơ thể, chiếc vòi khỏe mạnh và đôi tai lớn của chúng.',
  'Bắt đầu với việc vẽ nhiều bản phác thảo nhanh trên giấy khổ A3 bằng màu chì với nhiều tư thế và hành động khác nhau của con voi. Em hãy tập trung vẽ cảnh con voi đang đứng giữa khu rừng màu xanh và vàng với rất nhiều cây cối, thể hiện rõ hành động kéo gỗ để xây nhà mà em đã tưởng tượng nhé.',
] as const;

/** Display-only VI rewrite for that saved elephant guidance. EN paragraphs stay as stored. */
export const SAMPLE_ELEPHANT_REVISED_VI = [
  'Bạn đã chọn loài voi làm chủ thể cho bức tranh Global Canvas của mình và đó là một lựa chọn tốt. Trong tự nhiên, voi là loài động vật đóng vai trò kỹ sư sinh thái quan trọng, chúng thường dùng vòi để kéo những khúc gỗ lớn, xô đổ cây nhỏ để tạo khoảng trống cho ánh sáng chiếu xuống và dọn đường đi trong rừng. Khi sinh sống ở vùng rừng Tây Nguyên, voi còn hay xuống uống nước ở các dòng suối và để lại dấu chân lớn làm nơi sinh sống cho nhiều loài sinh vật nhỏ, góp phần giữ cho khu rừng luôn xanh tốt.',
  'Để có thêm ý tưởng phác thảo, bạn hãy tìm kiếm hình ảnh tham khảo trên mạng về các tư thế của con voi trong tự nhiên. Bạn có thể tìm thêm các từ khóa như con voi kéo gỗ, voi trong rừng Tây Nguyên, và voi tương tác với cây cối xung quanh để quan sát kỹ hơn về hình dáng cơ thể, chiếc vòi khỏe mạnh và đôi tai lớn của chúng.',
  'Bắt đầu với việc vẽ nhiều bản phác thảo nhanh trên giấy khổ A3 bằng màu chì với nhiều tư thế và hành động khác nhau của con voi. Hãy tập trung vẽ cảnh con voi đang đứng giữa khu rừng với rất nhiều cây cối, thể hiện rõ hành động kéo gỗ để xây nhà mà bạn đã tưởng tượng.',
] as const;

/** Vietnamese address for the student by registered age group (Trang, 22/12/2026). */
export function viStudentPronounForAge(ageGroup: string | null | undefined): "bé" | "em" | "bạn" {
  if (ageGroup === "4-7") return "bé";
  if (ageGroup === "8-11") return "em";
  return "bạn";
}

const VI_STUDENT_PRONOUN =
  /(?<![\p{L}\p{N}])(Bạn|bạn|Em|em|Bé|bé)(?![\p{L}\p{N}])/gu;

/**
 * Display-only: make standalone Vietnamese student pronouns match the age group.
 * "bạn bè" (friends) is left alone. Capitalization follows the original word.
 */
function normalizeViStudentPronouns(text: string, target: "bé" | "em" | "bạn"): string {
  return text.replace(VI_STUDENT_PRONOUN, (word, _g, offset: number, full: string) => {
    if (
      (word === "Bạn" || word === "bạn") &&
      /^\s+[Bb]è(?![\p{L}\p{N}])/u.test(full.slice(offset + word.length))
    ) {
      return word;
    }
    const capitalized = word === "Bạn" || word === "Em" || word === "Bé";
    return capitalized ? target.charAt(0).toUpperCase() + target.slice(1) : target;
  });
}

function isSavedElephantGuidance(paragraphs: LocalizedString[]): boolean {
  if (paragraphs.length !== SAMPLE_ELEPHANT_SAVED_VI.length) return false;
  return paragraphs.every(
    (paragraph, index) =>
      paragraph.vi.trim() === SAMPLE_ELEPHANT_SAVED_VI[index],
  );
}

/**
 * Display-only: rewrite the saved elephant notes, then adapt standalone Vietnamese
 * pronouns (bạn / em / bé) to the student's age group: 4-7 "bé", 8-11 "em", 12-16 "bạn".
 */
export function displaySession2GuidanceParagraphs(
  paragraphs: LocalizedString[],
  ageGroup?: string | null,
): LocalizedString[] {
  const target = viStudentPronounForAge(ageGroup);
  const base = isSavedElephantGuidance(paragraphs)
    ? paragraphs.map((paragraph, index) => ({
        vi: SAMPLE_ELEPHANT_REVISED_VI[index] ?? paragraph.vi,
        en: paragraph.en,
      }))
    : paragraphs;
  return base.map((paragraph) => ({
    vi: normalizeViStudentPronouns(paragraph.vi, target),
    en: paragraph.en,
  }));
}

const GUIDANCE_URL = "/api/session2-guidance.php";

/** Read guidance saved on the Session 1 submission. Never calls the network. */
export function usableStoredGuidance(
  value: StoredSessionGuidance | undefined,
): StoredSessionGuidance | null {
  if (!value || (value.source !== "gemini" && value.source !== "template")) return null;
  if (!Array.isArray(value.paragraphs) || value.paragraphs.length < 1) return null;
  for (const paragraph of value.paragraphs) {
    if (!paragraph || typeof paragraph.vi !== "string" || typeof paragraph.en !== "string") {
      return null;
    }
    if (!paragraph.vi.trim() || !paragraph.en.trim()) return null;
  }
  return value;
}

/**
 * One Gemini request at Session 1 submit. Any failure stores the template
 * so Session 2 still has text and does not call Gemini again.
 */
export async function requestSession1Guidance(
  request: Session2GuidanceRequest | null,
  template: LocalizedString[],
  ageGroup?: ThreadAgeGroup | null,
): Promise<StoredSessionGuidance> {
  const fallback: StoredSessionGuidance = { source: "template", paragraphs: template };
  if (!request) return fallback;
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 16000);
  try {
    const res = await fetch(GUIDANCE_URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(ageGroup ? { ...request, ageGroup } : request),
      signal: ctrl.signal,
    });
    if (!res.ok) return fallback;
    const paragraphs = paragraphsFromGemini(await res.json(), request);
    if (!paragraphs) return fallback;
    return { source: "gemini", paragraphs };
  } catch {
    return fallback;
  } finally {
    clearTimeout(timer);
  }
}
