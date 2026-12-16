import type { Submission } from "./types";

/** Sessions that submit work as a post thread. Add an id here to enable it. */
export const THREAD_SUBMISSION_SESSIONS: readonly string[] = ["session-2"];

export function usesSubmissionThread(sessionId: string): boolean {
  return THREAD_SUBMISSION_SESSIONS.includes(sessionId);
}

/** Saved before the thread key included the hyphen in "session-2". Never delete this. */
const LEGACY_SESSION2_THREAD_KEY = "kids-lms-session2-thread";
const LEGACY_SESSION2_ID = "session-2";
/** In-progress composer text for Session 2. Also the legacy idea note used for one-time migration. */
const LEGACY_SESSION2_DRAFT_KEY = "kids-lms-session2-idea";

export const THREAD_IDEA_MAX = 500;

export type ThreadPost = {
  id: string;
  imageDataUrl: string;
  fileName: string;
  text: string;
  createdAt: string;
  teacherComment?: string;
  teacherCommentAt?: string;
};

export function threadStorageKey(sessionId: string): string {
  return `kids-lms-${sessionId}-thread`;
}

export function threadDraftKey(sessionId: string): string {
  if (sessionId === LEGACY_SESSION2_ID) return LEGACY_SESSION2_DRAFT_KEY;
  return `kids-lms-${sessionId}-idea`;
}

function isThreadPost(value: unknown): value is ThreadPost {
  if (!value || typeof value !== "object") return false;
  const post = value as Partial<ThreadPost>;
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

function parseThreadPosts(raw: string): ThreadPost[] | null {
  const parsed: unknown = JSON.parse(raw);
  if (!Array.isArray(parsed) || !parsed.every(isThreadPost)) return null;
  return parsed;
}

/**
 * Copy Session 2 posts from kids-lms-session2-thread when the new key is absent.
 * Leaves the old key in place so existing student data is not removed.
 */
function readLegacySession2Thread(sessionId: string, key: string): ThreadPost[] | null {
  if (sessionId !== LEGACY_SESSION2_ID || key === LEGACY_SESSION2_THREAD_KEY) return null;
  const legacyRaw = localStorage.getItem(LEGACY_SESSION2_THREAD_KEY);
  if (!legacyRaw) return null;
  const legacy = parseThreadPosts(legacyRaw);
  if (!legacy) return null;
  try {
    localStorage.setItem(key, legacyRaw);
  } catch {
    /* Still show the posts when the new key cannot be written. */
  }
  return legacy;
}

/** null when the key is missing or unreadable. An empty array means a saved thread with no posts. */
export function readSubmissionThread(sessionId: string): ThreadPost[] | null {
  try {
    const key = threadStorageKey(sessionId);
    const raw = localStorage.getItem(key);
    if (raw) return parseThreadPosts(raw);
    return readLegacySession2Thread(sessionId, key);
  } catch {
    return null;
  }
}

export function writeSubmissionThread(sessionId: string, posts: ThreadPost[]): boolean {
  try {
    localStorage.setItem(threadStorageKey(sessionId), JSON.stringify(posts));
    return true;
  } catch {
    return false;
  }
}

export function readThreadDraft(sessionId: string): string {
  try {
    const raw = localStorage.getItem(threadDraftKey(sessionId));
    return typeof raw === "string" ? raw.slice(0, THREAD_IDEA_MAX) : "";
  } catch {
    return "";
  }
}

export function writeThreadDraft(sessionId: string, text: string): void {
  try {
    localStorage.setItem(threadDraftKey(sessionId), text.slice(0, THREAD_IDEA_MAX));
  } catch {
    /* Draft text is a convenience; a full quota should not break the page. */
  }
}

export function clearThreadDraft(sessionId: string): void {
  try {
    localStorage.removeItem(threadDraftKey(sessionId));
  } catch {
    /* ignore */
  }
}

export function createThreadPostId(): string {
  if (typeof crypto !== "undefined" && typeof crypto.randomUUID === "function") {
    return crypto.randomUUID();
  }
  return `post-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
}

/** Keep server order, then any post that exists only in this browser. */
export function mergeServerThread(serverPosts: ThreadPost[], localPosts: ThreadPost[]): ThreadPost[] {
  const localById = new Map(localPosts.map((post) => [post.id, post]));
  const merged = serverPosts.map((post) => {
    const local = localById.get(post.id);
    if (!local) return post;
    const serverComment = post.teacherComment?.trim() ?? "";
    const localComment = local.teacherComment?.trim() ?? "";
    if (!serverComment && localComment) {
      return {
        ...post,
        teacherComment: localComment,
        ...(local.teacherCommentAt ? { teacherCommentAt: local.teacherCommentAt } : {}),
      };
    }
    return post;
  });
  const serverIds = new Set(serverPosts.map((post) => post.id));
  const extras = localPosts.filter((post) => !serverIds.has(post.id));
  return orderThreadPosts([...merged, ...extras]);
}

/**
 * Posts to upload once. A row minted on this page load (no saved thread yet)
 * is sent only when that image is not already on the server.
 */
export function postsToImport(
  hadStoredThread: boolean,
  localPosts: ThreadPost[],
  serverPosts: ThreadPost[],
): ThreadPost[] {
  if (!hadStoredThread) {
    return localPosts.filter(
      (post) => !serverPosts.some((item) => item.imageDataUrl === post.imageDataUrl),
    );
  }
  const serverIds = new Set(serverPosts.map((post) => post.id));
  return localPosts.filter((post) => !serverIds.has(post.id));
}

export function orderThreadPosts(posts: ThreadPost[]): ThreadPost[] {
  return [...posts].sort((a, b) => {
    const byTime = a.createdAt.localeCompare(b.createdAt);
    return byTime !== 0 ? byTime : a.id.localeCompare(b.id);
  });
}

/** Accept a server post. Drops anything that is not an image data URL. */
export function normalizeThreadPost(value: unknown): ThreadPost | null {
  if (!value || typeof value !== "object") return null;
  const raw = value as Record<string, unknown>;
  if (typeof raw.id !== "string" || raw.id.length < 1 || raw.id.length > 80) return null;
  if (typeof raw.imageDataUrl !== "string" || !raw.imageDataUrl.startsWith("data:image/")) {
    return null;
  }
  if (typeof raw.fileName !== "string" || typeof raw.text !== "string" || typeof raw.createdAt !== "string") {
    return null;
  }
  const post: ThreadPost = {
    id: raw.id,
    imageDataUrl: raw.imageDataUrl,
    fileName: raw.fileName.slice(0, 180),
    text: raw.text.slice(0, THREAD_IDEA_MAX),
    createdAt: raw.createdAt.slice(0, 40),
  };
  if (typeof raw.teacherComment === "string") {
    const comment = raw.teacherComment.trim();
    if (comment) {
      post.teacherComment = comment.slice(0, 2000);
      if (typeof raw.teacherCommentAt === "string" && raw.teacherCommentAt) {
        post.teacherCommentAt = raw.teacherCommentAt.slice(0, 40);
      }
    }
  }
  return post;
}

/** Local dd/mm/yyyy, HH:MM (24h). */
export function formatThreadStamp(iso: string): string {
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
 * One-time import when a student already uploaded artwork before the thread existed.
 * Keeps uploadedAt and any teacher comment. The first post's text is the saved idea draft.
 */
export function threadPostFromLegacy(
  sessionId: string,
  submission: Submission | undefined,
): ThreadPost | null {
  if (!submission?.imageDataUrl) return null;
  const comment = (submission.comment ?? "").trim();
  const post: ThreadPost = {
    id: createThreadPostId(),
    imageDataUrl: submission.imageDataUrl,
    fileName: submission.fileName ?? "",
    text: readThreadDraft(sessionId).trim(),
    createdAt: submission.uploadedAt,
  };
  if (comment) {
    post.teacherComment = comment;
    post.teacherCommentAt = submission.gradedAt || submission.uploadedAt;
  }
  return post;
}
