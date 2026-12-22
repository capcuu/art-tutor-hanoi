import type { Submission } from "./types";

/** Sessions that submit work as a post thread. Add an id here to enable it. */
export const THREAD_SUBMISSION_SESSIONS: readonly string[] = [
  "session-2",
  "session-3",
  "session-4",
  "session-5",
  "session-6",
];

export function usesSubmissionThread(sessionId: string): boolean {
  return THREAD_SUBMISSION_SESSIONS.includes(sessionId);
}

/** Saved before the thread key included the hyphen in "session-2". Never delete this. */
const LEGACY_SESSION2_THREAD_KEY = "kids-lms-session2-thread";
const LEGACY_SESSION2_ID = "session-2";
/** In-progress composer text for Session 2 before drafts were stored per student. Never delete this. */
const LEGACY_SESSION2_DRAFT_KEY = "kids-lms-session2-idea";

/** December 2026 trial rows. Never show or upload them again. */
const REMOVED_TEST_POST_IDS = new Set([
  "5d9072e0-cc4f-446c-939c-4794b3e9895a",
  "c32876d0-6afe-4fae-a73a-f2cd2308c000",
]);

export const THREAD_IDEA_MAX = 500;
export const THREAD_IMAGE_MAX_COUNT = 8;
export const THREAD_IMAGE_MAX_BYTES = 6 * 1024 * 1024;
/** Max size of the ORIGINAL file a student/teacher may pick, checked BEFORE compression (25 MB). */
export const RAW_IMAGE_MAX_BYTES = 25 * 1024 * 1024;

export type ThreadImage = {
  dataUrl: string;
  fileName: string;
};

export type ThreadPost = {
  id: string;
  imageDataUrl: string;
  fileName: string;
  text: string;
  createdAt: string;
  teacherComment?: string;
  teacherCommentAt?: string;
  images?: ThreadImage[];
  teacherImages?: ThreadImage[];
};

export function parseThreadImages(value: unknown): ThreadImage[] | undefined {
  if (!Array.isArray(value) || value.length < 1 || value.length > THREAD_IMAGE_MAX_COUNT) {
    return undefined;
  }
  const images: ThreadImage[] = [];
  for (const item of value) {
    if (typeof item === "string" && item.startsWith("data:image/")) {
      images.push({ dataUrl: item, fileName: "" });
      continue;
    }
    if (!item || typeof item !== "object") return undefined;
    const raw = item as Record<string, unknown>;
    const dataUrl =
      typeof raw.dataUrl === "string"
        ? raw.dataUrl
        : typeof raw.imageDataUrl === "string"
          ? raw.imageDataUrl
          : "";
    if (!dataUrl.startsWith("data:image/")) return undefined;
    const fileName = typeof raw.fileName === "string" ? raw.fileName.slice(0, 180) : "";
    images.push({ dataUrl, fileName });
  }
  return images;
}

/** Student images for display. Legacy posts fall back to the single imageDataUrl. */
export function threadPostImages(post: ThreadPost): ThreadImage[] {
  if (post.images && post.images.length > 0) return post.images;
  return [{ dataUrl: post.imageDataUrl, fileName: post.fileName }];
}

export function threadTeacherImages(post: ThreadPost): ThreadImage[] {
  return post.teacherImages && post.teacherImages.length > 0 ? post.teacherImages : [];
}

export function threadPostHasFeedback(post: ThreadPost): boolean {
  return Boolean(post.teacherComment?.trim()) || threadTeacherImages(post).length > 0;
}

function stripRemovedTestPosts(posts: ThreadPost[]): ThreadPost[] {
  return posts.filter((post) => !REMOVED_TEST_POST_IDS.has(post.id));
}

export function threadStorageKey(sessionId: string, studentId: string): string {
  return `kids-lms-${sessionId}-thread-${studentId}`;
}

export function threadDraftKey(sessionId: string, studentId: string): string {
  return `kids-lms-${sessionId}-idea-${studentId}`;
}

function legacyOwnerKey(sessionId: string): string {
  return `kids-lms-${sessionId}-thread-legacy-owner`;
}

function unscopedThreadKey(sessionId: string): string {
  return `kids-lms-${sessionId}-thread`;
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
  return stripRemovedTestPosts(parsed);
}

function readStoredPosts(key: string): ThreadPost[] | null {
  const raw = localStorage.getItem(key);
  if (raw === null) return null;
  return parseThreadPosts(raw);
}

/**
 * Browser cache from before logins. Does not copy or delete the old keys.
 * null when neither key exists. An empty array means the saved thread has no posts left.
 */
export function readUnscopedThread(sessionId: string): ThreadPost[] | null {
  try {
    const currentKey = unscopedThreadKey(sessionId);
    if (localStorage.getItem(currentKey) !== null) return readStoredPosts(currentKey) ?? [];
    if (sessionId !== LEGACY_SESSION2_ID) return null;
    if (localStorage.getItem(LEGACY_SESSION2_THREAD_KEY) === null) return null;
    return readStoredPosts(LEGACY_SESSION2_THREAD_KEY) ?? [];
  } catch {
    return null;
  }
}

export function readLegacyThreadOwner(sessionId: string): string | null {
  try {
    const owner = localStorage.getItem(legacyOwnerKey(sessionId));
    return owner && owner.length > 0 ? owner : null;
  } catch {
    return null;
  }
}

export function markLegacyThreadOwner(sessionId: string, studentId: string): void {
  try {
    localStorage.setItem(legacyOwnerKey(sessionId), studentId);
  } catch {
    /* The server still receives the import when the request succeeds. */
  }
}

/** Old composer text with no student id. Left in place. */
export function readLegacyThreadDraft(sessionId: string): string {
  try {
    const key =
      sessionId === LEGACY_SESSION2_ID ? LEGACY_SESSION2_DRAFT_KEY : `kids-lms-${sessionId}-idea`;
    const raw = localStorage.getItem(key);
    return typeof raw === "string" ? raw.slice(0, THREAD_IDEA_MAX) : "";
  } catch {
    return "";
  }
}

/** null when this student's key is missing or unreadable. An empty array means a saved thread with no posts. */
export function readSubmissionThread(sessionId: string, studentId: string): ThreadPost[] | null {
  try {
    return readStoredPosts(threadStorageKey(sessionId, studentId));
  } catch {
    return null;
  }
}

export function writeSubmissionThread(
  sessionId: string,
  studentId: string,
  posts: ThreadPost[],
): boolean {
  try {
    localStorage.setItem(
      threadStorageKey(sessionId, studentId),
      JSON.stringify(stripRemovedTestPosts(posts)),
    );
    return true;
  } catch {
    return false;
  }
}

export function readThreadDraft(sessionId: string, studentId: string): string {
  try {
    const raw = localStorage.getItem(threadDraftKey(sessionId, studentId));
    return typeof raw === "string" ? raw.slice(0, THREAD_IDEA_MAX) : "";
  } catch {
    return "";
  }
}

export function writeThreadDraft(sessionId: string, studentId: string, text: string): void {
  try {
    localStorage.setItem(threadDraftKey(sessionId, studentId), text.slice(0, THREAD_IDEA_MAX));
  } catch {
    /* Draft text is a convenience; a full quota should not break the page. */
  }
}

export function clearThreadDraft(sessionId: string, studentId: string): void {
  try {
    localStorage.removeItem(threadDraftKey(sessionId, studentId));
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
  if (REMOVED_TEST_POST_IDS.has(raw.id)) return null;
  if (typeof raw.imageDataUrl !== "string" || !raw.imageDataUrl.startsWith("data:image/")) {
    return null;
  }
  if (typeof raw.fileName !== "string" || typeof raw.text !== "string" || typeof raw.createdAt !== "string") {
    return null;
  }
  const imageDataUrl = raw.imageDataUrl;
  const fileName = raw.fileName.slice(0, 180);
  const images = parseThreadImages(raw.images);
  const post: ThreadPost = {
    id: raw.id,
    imageDataUrl,
    fileName,
    text: raw.text.slice(0, THREAD_IDEA_MAX),
    createdAt: raw.createdAt.slice(0, 40),
    images: images ?? [{ dataUrl: imageDataUrl, fileName }],
  };
  const teacherImages = parseThreadImages(raw.teacherImages);
  if (teacherImages) post.teacherImages = teacherImages;
  if (typeof raw.teacherComment === "string") {
    const comment = raw.teacherComment.trim();
    if (comment) {
      post.teacherComment = comment.slice(0, 2000);
    }
  }
  if (
    (post.teacherComment || teacherImages) &&
    typeof raw.teacherCommentAt === "string" &&
    raw.teacherCommentAt
  ) {
    post.teacherCommentAt = raw.teacherCommentAt.slice(0, 40);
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
  submission: Submission | undefined,
  draftText: string,
): ThreadPost | null {
  if (!submission?.imageDataUrl) return null;
  const comment = (submission.comment ?? "").trim();
  const post: ThreadPost = {
    id: createThreadPostId(),
    imageDataUrl: submission.imageDataUrl,
    fileName: submission.fileName ?? "",
    text: draftText.trim().slice(0, THREAD_IDEA_MAX),
    createdAt: submission.uploadedAt,
    images: [{ dataUrl: submission.imageDataUrl, fileName: submission.fileName ?? "" }],
  };
  if (comment) {
    post.teacherComment = comment;
    post.teacherCommentAt = submission.gradedAt || submission.uploadedAt;
  }
  return post;
}
