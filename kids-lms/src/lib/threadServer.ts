import type { StoredSessionGuidance } from "@/lib/types";
import {
  mergeServerThread,
  normalizeThreadPost,
  orderThreadPosts,
  postsToImport,
  threadPostImages,
  type ThreadImage,
  type ThreadPost,
} from "@/lib/submissionThread";
import type { StudioAgeBand } from "@/lib/gallery";

/** Contest bracket stored on thread_accounts (ASCII hyphen). */
export type ThreadAgeGroup = "4-7" | "8-11" | "12-16";

/** Artwork usage consent stored on thread_accounts. */
export type MediaConsent = "agree" | "disagree";

/** Account role returned by submission-thread.php (login / me). */
export type ThreadAccountRole = "student" | "admin";

/** Signed-in student for the submission thread. */
export type ThreadStudent = {
  id: string;
  username: string;
  displayName: string;
  /** "admin" for the teacher/admin account; missing means "student". */
  role?: ThreadAccountRole;
  ageGroup?: ThreadAgeGroup;
  mediaConsent: MediaConsent | null;
  mediaConsentAt: string | null;
};

export function threadAgeToStudioBand(age: string | null | undefined): StudioAgeBand {
  if (age === "8-11") return "10-14";
  if (age === "12-16") return "15-18";
  return "6-9";
}

/** Pass / fail for one student on one session thread. */
export type ThreadGradeRecord = {
  status: "pass" | "fail";
  gradedAt: string;
  comment?: string;
  commentUpdatedAt?: string | null;
};

export type Session1StudentBundleData = {
  answers: Record<string, string | number> | null;
  updatedAt: string | null;
};

export type ThreadServerSnapshot = {
  student: ThreadStudent;
  sessionId: string;
  posts: ThreadPost[];
  grade: ThreadGradeRecord | null;
};

export type ThreadStudentBundle = {
  student: ThreadStudent;
  posts: ThreadPost[];
  grade: ThreadGradeRecord | null;
  session1?: Session1StudentBundleData | null;
};

export type ThreadOpResult<T> =
  | { ok: true; data: T }
  | { ok: false; reason: "login" | "unavailable" };

export type AddStudentResult =
  | { ok: true; data: ThreadStudent }
  | { ok: false; reason: "taken" | "username" | "password" | "age" | "unavailable" };

/** Same rule as submission-thread.php. */
export const THREAD_USERNAME_PATTERN = /^[A-Za-z0-9._-]{2,40}$/;

export function threadPasswordOk(password: string): boolean {
  return password.length >= 1 && password.length <= 200 && !password.includes("\0");
}

const ENDPOINT = "/api/submission-thread.php";
const READ_TIMEOUT_MS = 10000;
const WRITE_TIMEOUT_MS = 60000;

function parseGrade(value: unknown): ThreadGradeRecord | null {
  if (!value || typeof value !== "object") return null;
  const grade = value as Record<string, unknown>;
  if (grade.status !== "pass" && grade.status !== "fail") return null;
  if (typeof grade.gradedAt !== "string" || grade.gradedAt.length < 1 || grade.gradedAt.length > 40) {
    return null;
  }
  const comment = typeof grade.comment === "string" ? grade.comment : undefined;
  const commentUpdatedAt =
    typeof grade.commentUpdatedAt === "string" && grade.commentUpdatedAt.length > 0
      ? grade.commentUpdatedAt
      : null;
  return {
    status: grade.status,
    gradedAt: grade.gradedAt,
    ...(comment !== undefined ? { comment } : {}),
    ...(commentUpdatedAt !== null ? { commentUpdatedAt } : {}),
  };
}

function parseThreadAgeGroup(value: unknown): ThreadAgeGroup | undefined {
  if (value === "4-7" || value === "8-11" || value === "12-16") return value;
  return undefined;
}

function parseMediaConsent(value: unknown): MediaConsent | null {
  if (value === "agree" || value === "disagree") return value;
  return null;
}

function parseMediaConsentAt(value: unknown, consent: MediaConsent | null): string | null {
  if (!consent) return null;
  if (typeof value !== "string" || value.length < 1 || value.length > 40) return null;
  return value;
}

export function parseThreadStudent(value: unknown): ThreadStudent | null {
  if (!value || typeof value !== "object") return null;
  const student = value as Record<string, unknown>;
  if (typeof student.id !== "string" || student.id.length < 1 || student.id.length > 80) return null;
  if (typeof student.username !== "string" || student.username.length < 1 || student.username.length > 40) {
    return null;
  }
  const displayName =
    typeof student.displayName === "string" && student.displayName.trim()
      ? student.displayName.trim()
      : student.username;
  const ageGroup = parseThreadAgeGroup(student.age_group);
  const mediaConsent = parseMediaConsent(student.mediaConsent ?? student.media_consent);
  const mediaConsentAt = parseMediaConsentAt(
    student.mediaConsentAt ?? student.media_consent_at,
    mediaConsent,
  );
  const role: ThreadAccountRole =
    student.role === "admin" || student.role === "teacher" ? "admin" : "student";
  return {
    id: student.id,
    username: student.username,
    displayName,
    ...(ageGroup ? { ageGroup } : {}),
    mediaConsent,
    mediaConsentAt,
    role,
  };
}

function parseSnapshot(value: unknown, sessionId: string): ThreadServerSnapshot | null {
  if (!value || typeof value !== "object") return null;
  const data = value as Record<string, unknown>;
  const student = parseThreadStudent(data.student);
  if (!student) return null;
  if (data.sessionId !== sessionId) return null;
  if (!Array.isArray(data.posts)) return null;
  const posts: ThreadPost[] = [];
  for (const item of data.posts) {
    const post = normalizeThreadPost(item);
    if (post) posts.push(post);
  }
  return {
    student,
    sessionId,
    posts: orderThreadPosts(posts),
    grade: parseGrade(data.grade),
  };
}

function parseBundles(value: unknown, sessionId: string): ThreadStudentBundle[] | null {
  if (!value || typeof value !== "object") return null;
  const data = value as Record<string, unknown>;
  if (data.sessionId !== sessionId || !Array.isArray(data.students)) return null;
  const bundles: ThreadStudentBundle[] = [];
  for (const item of data.students) {
    if (!item || typeof item !== "object") return null;
    const row = item as Record<string, unknown>;
    const student = parseThreadStudent(row.student);
    if (!student || !Array.isArray(row.posts)) return null;
    const posts: ThreadPost[] = [];
    for (const post of row.posts) {
      const parsed = normalizeThreadPost(post);
      if (parsed) posts.push(parsed);
    }
    let session1: Session1StudentBundleData | null | undefined;
    if (row.session1 && typeof row.session1 === "object") {
      const s1 = row.session1 as Record<string, unknown>;
      session1 = {
        answers: s1.answers === null ? null : parseSession1Answers(s1.answers),
        updatedAt: typeof s1.updatedAt === "string" ? s1.updatedAt : null,
      };
    }
    bundles.push({
      student,
      posts: orderThreadPosts(posts),
      grade: parseGrade(row.grade),
      ...(session1 !== undefined ? { session1 } : {}),
    });
  }
  return bundles;
}

function errorCode(data: unknown): string {
  if (!data || typeof data !== "object") return "";
  const error = (data as { error?: unknown }).error;
  return typeof error === "string" ? error : "";
}

async function requestThread(
  init:
    | { method: "GET"; query: Record<string, string>; timeout?: number }
    | { method: "POST"; body: Record<string, unknown>; timeout?: number },
): Promise<{ status: number; data: unknown } | null> {
  const timeout = init.timeout ?? READ_TIMEOUT_MS;
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), timeout);
  try {
    const query =
      init.method === "GET"
        ? `?${new URLSearchParams(init.query).toString()}`
        : "";
    const res = await fetch(`${ENDPOINT}${query}`, {
      method: init.method,
      headers:
        init.method === "POST"
          ? { Accept: "application/json", "Content-Type": "application/json" }
          : { Accept: "application/json" },
      body: init.method === "POST" ? JSON.stringify(init.body) : undefined,
      signal: ctrl.signal,
      cache: "no-store",
      credentials: "include",
    });
    let data: unknown = null;
    try {
      data = await res.json();
    } catch {
      data = null;
    }
    return { status: res.status, data };
  } catch {
    return null;
  } finally {
    clearTimeout(timer);
  }
}

function snapshotResult(
  res: { status: number; data: unknown } | null,
  sessionId: string,
): ThreadOpResult<ThreadServerSnapshot> {
  if (!res || res.status !== 200) {
    return { ok: false, reason: res?.status === 401 ? "login" : "unavailable" };
  }
  const snapshot = parseSnapshot(res.data, sessionId);
  if (!snapshot) return { ok: false, reason: "unavailable" };
  return { ok: true, data: snapshot };
}

/** Server-side teacher grades per session (from thread_grades). */
export type ThreadSessionStatuses = Record<string, "pass" | "fail">;

export type ThreadSessionResult =
  | {
      ok: true;
      student: ThreadStudent | null;
      sessionStatuses: ThreadSessionStatuses;
      passedSessions: string[];
    }
  | { ok: false };

function parseSessionGrades(data: unknown): {
  sessionStatuses: ThreadSessionStatuses;
  passedSessions: string[];
} {
  const sessionStatuses: ThreadSessionStatuses = {};
  if (data && typeof data === "object") {
    const raw = (data as { sessionStatuses?: unknown }).sessionStatuses;
    if (raw && typeof raw === "object" && !Array.isArray(raw)) {
      for (const [sessionId, status] of Object.entries(raw as Record<string, unknown>)) {
        if (sessionId.length > 40) continue;
        if (status === "pass" || status === "fail") sessionStatuses[sessionId] = status;
      }
    }
  }
  return {
    sessionStatuses,
    passedSessions: Object.keys(sessionStatuses).filter((id) => sessionStatuses[id] === "pass"),
  };
}

export async function loadThreadSession(): Promise<ThreadSessionResult> {
  const res = await requestThread({ method: "GET", query: { action: "me" } });
  if (!res || res.status !== 200 || !res.data || typeof res.data !== "object") return { ok: false };
  const student = (res.data as { student?: unknown }).student;
  if (student == null) return { ok: true, student: null, sessionStatuses: {}, passedSessions: [] };
  const parsed = parseThreadStudent(student);
  if (!parsed) return { ok: false };
  return { ok: true, student: parsed, ...parseSessionGrades(res.data) };
}

export async function loginThreadStudent(
  username: string,
  password: string,
): Promise<
  | {
      ok: true;
      student: ThreadStudent;
      sessionStatuses: ThreadSessionStatuses;
      passedSessions: string[];
    }
  | { ok: false; reason: "invalid" | "unavailable" }
> {
  const res = await requestThread({
    method: "POST",
    body: { action: "login", username, password },
  });
  if (!res) return { ok: false, reason: "unavailable" };
  if (res.status === 401) return { ok: false, reason: "invalid" };
  if (res.status !== 200) return { ok: false, reason: "unavailable" };
  const student = parseThreadStudent(
    res.data && typeof res.data === "object" ? (res.data as { student?: unknown }).student : null,
  );
  if (!student) return { ok: false, reason: "unavailable" };
  return { ok: true, student, ...parseSessionGrades(res.data) };
}

export async function logoutThreadStudent(): Promise<boolean> {
  const res = await requestThread({ method: "POST", body: { action: "logout" } });
  return Boolean(res && res.status === 200);
}

export type Session1AnswersLoad =
  | {
      ok: true;
      studentId: string;
      answers: Record<string, string | number> | null;
      updatedAt: string | null;
      grade: ThreadGradeRecord | null;
      /** Session 2 guidance saved with the Session 1 answers (SQLite), or null. */
      guidance: StoredSessionGuidance | null;
    }
  | { ok: false; status: number };

function parseStoredGuidance(value: unknown): StoredSessionGuidance | null {
  if (!value || typeof value !== "object" || Array.isArray(value)) return null;
  const g = value as Record<string, unknown>;
  if (g.source !== "gemini" && g.source !== "template") return null;
  if (!Array.isArray(g.paragraphs) || g.paragraphs.length < 1) return null;
  const paragraphs: { vi: string; en: string }[] = [];
  for (const item of g.paragraphs) {
    if (!item || typeof item !== "object") return null;
    const row = item as Record<string, unknown>;
    if (typeof row.vi !== "string" || typeof row.en !== "string") return null;
    if (!row.vi.trim() || !row.en.trim()) return null;
    paragraphs.push({ vi: row.vi, en: row.en });
  }
  return { source: g.source, paragraphs };
}

function parseSession1Answers(value: unknown): Record<string, string | number> | null {
  if (!value || typeof value !== "object" || Array.isArray(value)) return null;
  const out: Record<string, string | number> = {};
  for (const [key, item] of Object.entries(value as Record<string, unknown>)) {
    if (typeof item === "string" || (typeof item === "number" && Number.isInteger(item))) {
      out[key] = item;
    }
  }
  return out;
}

/** Load the signed-in student's own Session 1 answers from the server database. */
export async function loadSession1Answers(): Promise<Session1AnswersLoad> {
  const res = await requestThread({ method: "GET", query: { action: "session1" } });
  if (!res || res.status !== 200 || !res.data || typeof res.data !== "object") {
    return { ok: false, status: res?.status ?? 0 };
  }
  const data = res.data as Record<string, unknown>;
  if (typeof data.studentId !== "string") return { ok: false, status: res.status };
  return {
    ok: true,
    studentId: data.studentId,
    answers: data.answers === null ? null : parseSession1Answers(data.answers),
    updatedAt: typeof data.updatedAt === "string" ? data.updatedAt : null,
    grade: parseGrade(data.grade),
    guidance: parseStoredGuidance(data.guidance),
  };
}

/** Save the signed-in student's own Session 1 answers to the server database. */
export async function saveSession1Answers(
  answers: Record<string, string | number>,
  guidance?: StoredSessionGuidance | null,
): Promise<{ ok: boolean; status: number }> {
  const res = await requestThread({
    method: "POST",
    body:
      guidance === undefined
        ? { action: "session1Save", answers }
        : { action: "session1Save", answers, guidance },
  });
  return { ok: Boolean(res && res.status === 200), status: res?.status ?? 0 };
}

/** Save Session 2 guidance for the signed-in student's already-saved Session 1 answers. */
export async function saveSession1Guidance(
  guidance: StoredSessionGuidance,
): Promise<{ ok: boolean; status: number }> {
  const res = await requestThread({
    method: "POST",
    body: { action: "session1Guidance", guidance },
  });
  return { ok: Boolean(res && res.status === 200), status: res?.status ?? 0 };
}

export async function loadSubmissionThread(
  sessionId: string,
): Promise<ThreadOpResult<ThreadServerSnapshot>> {
  const res = await requestThread({
    method: "GET",
    query: { sessionId },
  });
  return snapshotResult(res, sessionId);
}

export async function addSubmissionThreadPost(
  sessionId: string,
  post: ThreadPost,
): Promise<ThreadOpResult<ThreadServerSnapshot>> {
  const res = await requestThread({
    method: "POST",
    body: {
      action: "add",
      sessionId,
      post: {
        id: post.id,
        imageDataUrl: post.imageDataUrl,
        fileName: post.fileName,
        images: threadPostImages(post),
        text: post.text,
        createdAt: post.createdAt,
      },
    },
    timeout: WRITE_TIMEOUT_MS,
  });
  return snapshotResult(res, sessionId);
}

export async function commentSubmissionThreadPost(
  sessionId: string,
  studentId: string,
  postId: string,
  comment: string,
  teacherImages?: ThreadImage[],
): Promise<ThreadOpResult<ThreadServerSnapshot>> {
  const res = await requestThread({
    method: "POST",
    body: {
      action: "comment",
      role: "teacher",
      sessionId,
      studentId,
      postId,
      comment,
      ...(teacherImages && teacherImages.length > 0 ? { teacherImages } : {}),
    },
    timeout: WRITE_TIMEOUT_MS,
  });
  return snapshotResult(res, sessionId);
}

export async function gradeSubmissionThread(input: {
  sessionId: string;
  studentId: string;
  status: "pass" | "fail";
  comment: string;
  postId?: string;
  teacherImages?: ThreadImage[];
}): Promise<ThreadOpResult<ThreadServerSnapshot>> {
  const res = await requestThread({
    method: "POST",
    body: {
      action: "grade",
      role: "teacher",
      sessionId: input.sessionId,
      studentId: input.studentId,
      status: input.status,
      comment: input.comment,
      postId: input.postId,
      ...(input.teacherImages && input.teacherImages.length > 0
        ? { teacherImages: input.teacherImages }
        : {}),
    },
    timeout: WRITE_TIMEOUT_MS,
  });
  return snapshotResult(res, input.sessionId);
}

export async function importSubmissionThreadPosts(
  sessionId: string,
  posts: ThreadPost[],
): Promise<ThreadOpResult<ThreadServerSnapshot>> {
  const res = await requestThread({
    method: "POST",
    body: {
      action: "import",
      sessionId,
      posts: posts.map((post) => ({
        id: post.id,
        imageDataUrl: post.imageDataUrl,
        fileName: post.fileName,
        images: threadPostImages(post),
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
  return snapshotResult(res, sessionId);
}

export async function loadTeacherThread(
  sessionId: string,
): Promise<ThreadOpResult<ThreadStudentBundle[]>> {
  const res = await requestThread({
    method: "GET",
    query: { action: "all", sessionId, role: "teacher" },
    timeout: WRITE_TIMEOUT_MS,
  });
  if (!res || res.status !== 200) {
    return { ok: false, reason: res?.status === 401 ? "login" : "unavailable" };
  }
  const bundles = parseBundles(res.data, sessionId);
  if (!bundles) return { ok: false, reason: "unavailable" };
  return { ok: true, data: bundles };
}

export async function addThreadStudent(input: {
  username: string;
  password: string;
  displayName?: string;
  ageGroup?: ThreadAgeGroup;
}): Promise<AddStudentResult> {
  const res = await requestThread({
    method: "POST",
    body: {
      action: "addStudent",
      role: "teacher",
      username: input.username,
      password: input.password,
      ...(input.displayName ? { displayName: input.displayName } : {}),
      ...(input.ageGroup ? { age_group: input.ageGroup } : {}),
    },
  });
  if (!res) return { ok: false, reason: "unavailable" };
  const code = errorCode(res.data);
  if (res.status === 409 || code === "username_taken") return { ok: false, reason: "taken" };
  if (code === "username") return { ok: false, reason: "username" };
  if (code === "password") return { ok: false, reason: "password" };
  if (code === "age_group") return { ok: false, reason: "age" };
  if (res.status !== 200) return { ok: false, reason: "unavailable" };
  const student = parseThreadStudent(
    res.data && typeof res.data === "object" ? (res.data as { student?: unknown }).student : null,
  );
  if (!student) return { ok: false, reason: "unavailable" };
  return { ok: true, data: student };
}

export async function saveMediaConsent(
  consent: MediaConsent,
): Promise<
  | { ok: true; data: ThreadStudent }
  | { ok: false; reason: "login" | "invalid" | "unavailable" }
> {
  const res = await requestThread({
    method: "POST",
    body: { action: "setMediaConsent", consent },
  });
  if (!res) return { ok: false, reason: "unavailable" };
  if (res.status === 401) return { ok: false, reason: "login" };
  if (res.status === 400) return { ok: false, reason: "invalid" };
  if (res.status !== 200) return { ok: false, reason: "unavailable" };
  const student = parseThreadStudent(
    res.data && typeof res.data === "object" ? (res.data as { student?: unknown }).student : null,
  );
  if (!student || student.mediaConsent !== consent) return { ok: false, reason: "unavailable" };
  return { ok: true, data: student };
}

export async function setThreadStudentAgeGroup(input: {
  studentId: string;
  ageGroup: ThreadAgeGroup;
}): Promise<{ ok: true; data: ThreadStudent } | { ok: false; reason: "unavailable" }> {
  const res = await requestThread({
    method: "POST",
    body: {
      action: "setAgeGroup",
      role: "teacher",
      studentId: input.studentId,
      age_group: input.ageGroup,
    },
  });
  if (!res || res.status !== 200) return { ok: false, reason: "unavailable" };
  const student = parseThreadStudent(
    res.data && typeof res.data === "object" ? (res.data as { student?: unknown }).student : null,
  );
  if (!student) return { ok: false, reason: "unavailable" };
  return { ok: true, data: student };
}

/**
 * Load the server thread, import browser-only posts once, and push a comment
 * that never reached the server. Login failure when the cookie is missing.
 */
export async function pullSubmissionThread(
  sessionId: string,
  studentId: string,
  localPosts: ThreadPost[],
  hadStoredThread: boolean,
): Promise<ThreadOpResult<ThreadServerSnapshot>> {
  const remote = await loadSubmissionThread(sessionId);
  if (!remote.ok) return remote;

  let current = remote.data;
  const toImport = postsToImport(hadStoredThread, localPosts, current.posts);
  if (toImport.length > 0) {
    const imported = await importSubmissionThreadPosts(sessionId, toImport);
    if (!imported.ok) {
      if (imported.reason === "login") return imported;
    } else {
      current = imported.data;
    }
  }

  const commentSource = hadStoredThread ? localPosts : toImport;
  for (const post of commentSource) {
    const onServer = current.posts.find((item) => item.id === post.id);
    const localComment = post.teacherComment?.trim() ?? "";
    const serverComment = onServer?.teacherComment?.trim() ?? "";
    if (!onServer || !localComment || serverComment) continue;
    const saved = await commentSubmissionThreadPost(sessionId, studentId, post.id, localComment);
    if (!saved.ok) {
      if (saved.reason === "login") return saved;
      continue;
    }
    current = saved.data;
  }

  const baseLocal = hadStoredThread ? localPosts : toImport;
  return {
    ok: true,
    data: {
      ...current,
      posts: mergeServerThread(current.posts, baseLocal),
    },
  };
}
