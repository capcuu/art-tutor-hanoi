import { SAMPLE_STUDENT_ID } from "@/lib/studentDb";
import {
  mergeServerThread,
  normalizeThreadPost,
  orderThreadPosts,
  postsToImport,
  type ThreadPost,
} from "@/lib/submissionThread";

/** Pass / fail for one session thread. */
export type ThreadGradeRecord = {
  status: "pass" | "fail";
  gradedAt: string;
};

export type ThreadServerSnapshot = {
  student: { id: string; nameVi: string; nameEn: string };
  sessionId: string;
  posts: ThreadPost[];
  grade: ThreadGradeRecord | null;
};

const ENDPOINT = "/api/submission-thread.php";
const READ_TIMEOUT_MS = 10000;
const WRITE_TIMEOUT_MS = 20000;

function parseGrade(value: unknown): ThreadGradeRecord | null {
  if (!value || typeof value !== "object") return null;
  const grade = value as Record<string, unknown>;
  if (grade.status !== "pass" && grade.status !== "fail") return null;
  if (typeof grade.gradedAt !== "string" || grade.gradedAt.length < 1 || grade.gradedAt.length > 40) {
    return null;
  }
  return { status: grade.status, gradedAt: grade.gradedAt };
}

function parseSnapshot(value: unknown, sessionId: string): ThreadServerSnapshot | null {
  if (!value || typeof value !== "object") return null;
  const data = value as Record<string, unknown>;
  const student = data.student;
  if (!student || typeof student !== "object") return null;
  if ((student as { id?: unknown }).id !== SAMPLE_STUDENT_ID) return null;
  if (data.sessionId !== sessionId) return null;
  if (!Array.isArray(data.posts)) return null;
  const posts: ThreadPost[] = [];
  for (const item of data.posts) {
    const post = normalizeThreadPost(item);
    if (post) posts.push(post);
  }
  const record = student as { nameVi?: unknown; nameEn?: unknown };
  return {
    student: {
      id: SAMPLE_STUDENT_ID,
      nameVi: typeof record.nameVi === "string" ? record.nameVi : "",
      nameEn: typeof record.nameEn === "string" ? record.nameEn : "",
    },
    sessionId,
    posts: orderThreadPosts(posts),
    grade: parseGrade(data.grade),
  };
}

async function callApi(
  sessionId: string,
  init: { method: "GET" } | { method: "POST"; body: Record<string, unknown>; timeout?: number },
): Promise<ThreadServerSnapshot | null> {
  const timeout = init.method === "POST" ? (init.timeout ?? READ_TIMEOUT_MS) : READ_TIMEOUT_MS;
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), timeout);
  try {
    const res = await fetch(
      init.method === "GET"
        ? `${ENDPOINT}?sessionId=${encodeURIComponent(sessionId)}`
        : ENDPOINT,
      {
        method: init.method,
        headers:
          init.method === "POST"
            ? { Accept: "application/json", "Content-Type": "application/json" }
            : { Accept: "application/json" },
        body: init.method === "POST" ? JSON.stringify({ sessionId, ...init.body }) : undefined,
        signal: ctrl.signal,
        cache: "no-store",
      },
    );
    if (!res.ok) return null;
    return parseSnapshot(await res.json(), sessionId);
  } catch {
    return null;
  } finally {
    clearTimeout(timer);
  }
}

/** Null when the server cannot be reached or the payload is unusable. */
export function loadSubmissionThread(sessionId: string): Promise<ThreadServerSnapshot | null> {
  return callApi(sessionId, { method: "GET" });
}

export function addSubmissionThreadPost(
  sessionId: string,
  post: ThreadPost,
): Promise<ThreadServerSnapshot | null> {
  return callApi(sessionId, {
    method: "POST",
    body: {
      action: "add",
      post: {
        id: post.id,
        imageDataUrl: post.imageDataUrl,
        fileName: post.fileName,
        text: post.text,
        createdAt: post.createdAt,
      },
    },
    timeout: WRITE_TIMEOUT_MS,
  });
}

export function commentSubmissionThreadPost(
  sessionId: string,
  postId: string,
  comment: string,
): Promise<ThreadServerSnapshot | null> {
  return callApi(sessionId, {
    method: "POST",
    body: { action: "comment", postId, comment },
  });
}

export function gradeSubmissionThread(input: {
  sessionId: string;
  status: "pass" | "fail";
  comment: string;
  postId?: string;
}): Promise<ThreadServerSnapshot | null> {
  return callApi(input.sessionId, {
    method: "POST",
    body: {
      action: "grade",
      status: input.status,
      comment: input.comment,
      postId: input.postId,
    },
  });
}

export function importSubmissionThreadPosts(
  sessionId: string,
  posts: ThreadPost[],
): Promise<ThreadServerSnapshot | null> {
  return callApi(sessionId, {
    method: "POST",
    body: {
      action: "import",
      posts: posts.map((post) => ({
        id: post.id,
        imageDataUrl: post.imageDataUrl,
        fileName: post.fileName,
        text: post.text,
        createdAt: post.createdAt,
        ...(post.teacherComment
          ? {
              teacherComment: post.teacherComment,
              teacherCommentAt: post.teacherCommentAt,
            }
          : {}),
      })),
    },
    timeout: WRITE_TIMEOUT_MS,
  });
}

/**
 * Load the server thread, import browser-only posts once, and push a comment
 * that never reached the server. Null when the first load fails.
 */
export async function pullSubmissionThread(
  sessionId: string,
  localPosts: ThreadPost[],
  hadStoredThread: boolean,
): Promise<ThreadServerSnapshot | null> {
  const remote = await loadSubmissionThread(sessionId);
  if (!remote) return null;

  let current = remote;
  const toImport = postsToImport(hadStoredThread, localPosts, current.posts);
  if (toImport.length > 0) {
    const imported = await importSubmissionThreadPosts(sessionId, toImport);
    if (imported) current = imported;
  }

  const commentSource = hadStoredThread ? localPosts : toImport;
  for (const post of commentSource) {
    const onServer = current.posts.find((item) => item.id === post.id);
    const localComment = post.teacherComment?.trim() ?? "";
    const serverComment = onServer?.teacherComment?.trim() ?? "";
    if (!onServer || !localComment || serverComment) continue;
    const saved = await commentSubmissionThreadPost(sessionId, post.id, localComment);
    if (saved) current = saved;
  }

  const baseLocal = hadStoredThread ? localPosts : toImport;
  return {
    ...current,
    posts: mergeServerThread(current.posts, baseLocal),
  };
}
