import type { Submission } from "./types";

export const SESSION2_ID = "session-2";
export const SESSION2_THREAD_KEY = "kids-lms-session2-thread";
/** In-progress composer text. Also the legacy idea note used for one-time migration. */
export const SESSION2_DRAFT_KEY = "kids-lms-session2-idea";
export const SESSION2_IDEA_MAX = 500;

export type Session2Post = {
  id: string;
  imageDataUrl: string;
  fileName: string;
  text: string;
  createdAt: string;
  teacherComment?: string;
  teacherCommentAt?: string;
};

function isSession2Post(value: unknown): value is Session2Post {
  if (!value || typeof value !== "object") return false;
  const post = value as Partial<Session2Post>;
  return (
    typeof post.id === "string" &&
    typeof post.imageDataUrl === "string" &&
    typeof post.fileName === "string" &&
    typeof post.text === "string" &&
    typeof post.createdAt === "string" &&
    (post.teacherComment === undefined || typeof post.teacherComment === "string") &&
    (post.teacherCommentAt === undefined || typeof post.teacherCommentAt === "string")
  );
}

/** null when the key is missing or unreadable. An empty array means a saved thread with no posts. */
export function readSession2Thread(): Session2Post[] | null {
  try {
    const raw = localStorage.getItem(SESSION2_THREAD_KEY);
    if (!raw) return null;
    const parsed: unknown = JSON.parse(raw);
    if (!Array.isArray(parsed) || !parsed.every(isSession2Post)) return null;
    return parsed;
  } catch {
    return null;
  }
}

export function writeSession2Thread(posts: Session2Post[]): boolean {
  try {
    localStorage.setItem(SESSION2_THREAD_KEY, JSON.stringify(posts));
    return true;
  } catch {
    return false;
  }
}

export function readSession2Draft(): string {
  try {
    const raw = localStorage.getItem(SESSION2_DRAFT_KEY);
    return typeof raw === "string" ? raw.slice(0, SESSION2_IDEA_MAX) : "";
  } catch {
    return "";
  }
}

export function writeSession2Draft(text: string): void {
  try {
    localStorage.setItem(SESSION2_DRAFT_KEY, text.slice(0, SESSION2_IDEA_MAX));
  } catch {
    /* Draft text is a convenience; a full quota should not break the page. */
  }
}

export function clearSession2Draft(): void {
  try {
    localStorage.removeItem(SESSION2_DRAFT_KEY);
  } catch {
    /* ignore */
  }
}

export function createSession2PostId(): string {
  if (typeof crypto !== "undefined" && typeof crypto.randomUUID === "function") {
    return crypto.randomUUID();
  }
  return `s2-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
}

/** Local dd/mm/yyyy, HH:MM (24h). */
export function formatSession2Stamp(iso: string): string {
  const date = new Date(iso);
  if (Number.isNaN(date.getTime())) return "";
  const day = String(date.getDate()).padStart(2, "0");
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const year = String(date.getFullYear());
  const hours = String(date.getHours()).padStart(2, "0");
  const minutes = String(date.getMinutes()).padStart(2, "0");
  return `${day}/${month}/${year}, ${hours}:${minutes}`;
}

/**
 * One-time import when a student already uploaded Session 2 artwork
 * before the thread existed. Keeps uploadedAt and any teacher comment.
 */
export function session2PostFromLegacy(
  submission: Submission | undefined,
): Session2Post | null {
  if (!submission?.imageDataUrl) return null;
  const comment = (submission.comment ?? "").trim();
  const post: Session2Post = {
    id: createSession2PostId(),
    imageDataUrl: submission.imageDataUrl,
    fileName: submission.fileName ?? "",
    text: readSession2Draft().trim(),
    createdAt: submission.uploadedAt,
  };
  if (comment) {
    post.teacherComment = comment;
    post.teacherCommentAt = submission.gradedAt || submission.uploadedAt;
  }
  return post;
}
