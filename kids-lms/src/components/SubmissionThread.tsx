"use client";

import type { ThreadGradeRecord } from "@/lib/threadServer";

import { useEffect, useRef, useState } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import {
  readProgressState,
  useProgress,
  withThreadLatestPost,
  writeProgressState,
} from "@/lib/progress";
import { compressThreadImage, isSupportedUploadImage, RAW_IMAGE_MAX_BYTES } from "@/lib/imageCompress";
import {
  THREAD_IDEA_MAX,
  THREAD_IMAGE_MAX_COUNT,
  clearThreadDraft,
  createThreadPostId,
  formatThreadStamp,
  markLegacyThreadOwner,
  mergeServerThread,
  readLegacyThreadDraft,
  readLegacyThreadOwner,
  readSubmissionThread,
  readThreadDraft,
  readUnscopedThread,
  threadPostFromLegacy,
  threadPostHasFeedback,
  threadPostImages,
  threadStorageKey,
  threadTeacherImages,
  writeSubmissionThread,
  writeThreadDraft,
  type ThreadImage,
  type ThreadPost,
} from "@/lib/submissionThread";
import { useStudentAuth } from "@/lib/studentAuth";
import { addSubmissionThreadPost, pullSubmissionThread 
} from "@/lib/threadServer";
import { ThreadImageGallery, ThreadImageThumbs } from "./ThreadImageGallery";

const chooseButtonClass =
  "rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)]";

const updateButtonClass = `${chooseButtonClass} disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:shadow-none disabled:hover:bg-[var(--muted)] disabled:hover:shadow-none`;

const fieldClass =
  "mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2";

function postedComment(post: ThreadPost): string {
  return post.teacherComment?.trim() ?? "";
}

function ThreadStatusBadge({
  posts,
  gradeStatus,
}: {
  posts: ThreadPost[];
  gradeStatus?: "pass" | "fail";
}) {
  const { t } = useAppUi();
  const latest = posts[posts.length - 1];
  const kind =
    gradeStatus === "pass"
      ? "pass"
      : gradeStatus === "fail"
        ? "fail"
        : !latest
          ? "none"
          : threadPostHasFeedback(latest)
            ? "commented"
            : "waiting";
  const className =
    kind === "none"
      ? "bg-[var(--mint)] text-[var(--muted)]"
      : kind === "fail"
        ? "bg-[var(--danger)]/15 text-[var(--danger)]"
        : kind === "waiting"
          ? "bg-[var(--accent)]/15 text-[var(--accent-ink)]"
          : "bg-[var(--teal)]/15 text-[var(--teal-dark)]";
  const label =
    kind === "pass"
      ? t(uiCopy.statusLabels.pass)
      : kind === "fail"
        ? t(uiCopy.statusLabels.fail)
        : kind === "none"
          ? t(uiCopy.statusLabels.none)
          : kind === "waiting"
            ? t(uiCopy.waitingReview)
            : t(uiCopy.session2TeacherCommented);

  return (
    <span className={"rounded-full px-3 py-1 text-xs font-semibold " + className}>
      {label}
    </span>
  );
}

function byline(name: string, iso: string | undefined): string {
  const stamp = iso ? formatThreadStamp(iso) : "";
  return stamp ? `${name} · ${stamp}` : name;
}

function ThreadPostCard({
  post,
  isLatest,
  gradeStatus,
}: {
  post: ThreadPost;
  isLatest: boolean;
  gradeStatus?: "pass" | "fail";
}) {
  const { t } = useAppUi();
  const comment = postedComment(post);
  const teacherImages = threadTeacherImages(post);
  const hasFeedback = threadPostHasFeedback(post);

  return (
    <article className="rounded-xl border border-[var(--line)] bg-white p-3">
      <p className="text-xs font-semibold text-[var(--navy)]">
        {byline(t(uiCopy.session2Student), post.createdAt)}
      </p>
      <ThreadImageGallery
        images={threadPostImages(post)}
        altFallback={t(uiCopy.yourWork)}
      />
      {post.text.trim() ? (
        <p className="mt-3 whitespace-pre-wrap break-words text-sm leading-relaxed text-[var(--navy)]">
          {post.text}
        </p>
      ) : null}

      <div className="mt-3 border-t border-[var(--line)] pt-3">
        {hasFeedback ? (
          <div className="rounded-xl bg-[var(--sky)]/70 px-4 py-3">
            <p className="text-xs font-semibold text-[var(--teal-dark)]">
              {byline(t(uiCopy.roleTeacher), post.teacherCommentAt)}
            </p>
            {comment ? (
              <p className="mt-1 whitespace-pre-wrap break-words text-sm text-[var(--navy)]">
                {comment}
              </p>
            ) : null}
            {teacherImages.length > 0 ? (
              <div className="mt-2">
                <p className="text-xs font-semibold text-[var(--muted)]">
                  {t(uiCopy.threadTeacherImages)}
                </p>
                <ThreadImageGallery
                  images={teacherImages}
                  altFallback={t(uiCopy.threadTeacherImages)}
                  maxHeightClass="max-h-64"
                />
              </div>
            ) : null}
          </div>
        ) : (
          <p className="text-sm text-[var(--muted)]">
            {isLatest && gradeStatus === "fail"
              ? t({
                  vi: "Giáo viên đã chấm Chưa đạt — hãy xem góp ý hoặc nộp lại bản mới.",
                  en: "Marked Needs revision — please review feedback or upload a revised version.",
                })
              : isLatest && gradeStatus === "pass"
                ? t({ vi: "Giáo viên đã chấm Đạt buổi này.", en: "Teacher marked this session Passed." })
                : t(uiCopy.session2WaitingComment)}
          </p>
        )}
      </div>
    </article>
  );
}

export function SubmissionThread({ sessionId }: { sessionId: string }) {
  const { t } = useAppUi();
  const {
    student,
    status: authStatus,
    unavailable,
    login: loginStudent,
    logout: logoutStudent,
    markSignedOut,
    sessionStatuses,
  } = useStudentAuth();
  const { hydrated, getSubmission, commitProgressState } = useProgress();
  const submissionRef = useRef(getSubmission(sessionId));
  submissionRef.current = getSubmission(sessionId);
  const inputRef = useRef<HTMLInputElement>(null);
  const didInit = useRef<string | null>(null);
  const postLock = useRef(false);
  const postsRef = useRef<ThreadPost[]>([]);
  const syncSeq = useRef(0);
  const mounted = useRef(true);
  const studentIdRef = useRef<string | null>(null);

  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [loginError, setLoginError] = useState(false);
  const [loginBusy, setLoginBusy] = useState(false);
  const [ready, setReady] = useState(false);
  const [posts, setPosts] = useState<ThreadPost[]>([]);
  const [serverGrade, setServerGrade] = useState<ThreadGradeRecord | null>(null);
  const [serverNotice, setServerNotice] = useState<"post" | "auth" | null>(null);
  const [text, setText] = useState("");
  const [draftImages, setDraftImages] = useState<ThreadImage[]>([]);
  const [reading, setReading] = useState(false);
  const [fileError, setFileError] = useState("");
  const [storageError, setStorageError] = useState(false);

  const studentId = student?.id ?? null;
  studentIdRef.current = studentId;
  const [trackedStudentId, setTrackedStudentId] = useState<string | null>(studentId);
  if (studentId !== trackedStudentId) {
    setTrackedStudentId(studentId);
    if (!studentId) {
      setPosts([]);
      setServerGrade(null);
      setReady(false);
      setDraftImages([]);
      setText("");
    }
  }

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  useEffect(() => {
    if (!hydrated || !studentId) {
      if (!studentId) {
        didInit.current = null;
        postsRef.current = [];
      }
      return;
    }
    const token = `${sessionId}:${studentId}`;
    if (didInit.current === token) return;
    didInit.current = token;
    let localPosts: ThreadPost[] = [];
    let hadStored = false;
    let consumedDraft = false;
    try {
      const existing = readSubmissionThread(sessionId, studentId);
      const owner = readLegacyThreadOwner(sessionId);
      if (owner === null) markLegacyThreadOwner(sessionId, studentId);
      if (existing) {
        hadStored = true;
        localPosts = existing;
        setText(readThreadDraft(sessionId, studentId));
      } else if (owner === null || owner === studentId) {
        const unscoped = readUnscopedThread(sessionId);
        if (unscoped !== null) {
          hadStored = true;
          localPosts = unscoped;
          const ownDraft = readThreadDraft(sessionId, studentId);
          const draft = ownDraft || readLegacyThreadDraft(sessionId);
          setText(draft);
          if (!ownDraft && draft) writeThreadDraft(sessionId, studentId, draft);
        } else {
          const legacyDraft = readLegacyThreadDraft(sessionId);
          const legacy = threadPostFromLegacy(submissionRef.current, legacyDraft);
          if (legacy) {
            localPosts = [legacy];
            consumedDraft = true;
            setText("");
          } else {
            const ownDraft = readThreadDraft(sessionId, studentId);
            const draft = ownDraft || legacyDraft;
            setText(draft);
            if (!ownDraft && draft) writeThreadDraft(sessionId, studentId, draft);
          }
        }
      } else {
        setText(readThreadDraft(sessionId, studentId));
      }
    } catch {
      setStorageError(true);
    }
    postsRef.current = localPosts;
    setPosts(localPosts);
    setReady(true);

    const seq = ++syncSeq.current;
    let cancel = false;
    void (async () => {
      const pulled = await pullSubmissionThread(sessionId, studentId, localPosts, hadStored);
      if (cancel || seq !== syncSeq.current || !mounted.current) return;
      if (studentIdRef.current !== studentId) return;
      if (!pulled.ok) {
        if (pulled.reason === "login") {
          studentIdRef.current = null;
          markSignedOut();
          setReady(false);
          postsRef.current = [];
          setPosts([]);
          return;
        }
        if (!hadStored && localPosts.length > 0) {
          if (writeSubmissionThread(sessionId, studentId, localPosts)) {
            if (consumedDraft) clearThreadDraft(sessionId, studentId);
          } else {
            setStorageError(true);
          }
        }
        setServerNotice("auth");
        return;
      }
      const provisionalId = !hadStored && localPosts.length > 0 ? localPosts[0]?.id : undefined;
      const extras = postsRef.current.filter((post) => {
        if (provisionalId && post.id === provisionalId) {
          return pulled.data.posts.some((item) => item.id === post.id);
        }
        return true;
      });
      const next = mergeServerThread(pulled.data.posts, extras);
      const droppedProvisional = Boolean(
        provisionalId && !next.some((post) => post.id === provisionalId),
      );
      postsRef.current = next;
      setPosts(next);
      setServerGrade(pulled.data.grade);
      writeSubmissionThread(sessionId, studentId, next);
      if (droppedProvisional) {
        setText(readThreadDraft(sessionId, studentId));
      } else if (consumedDraft) {
        clearThreadDraft(sessionId, studentId);
      }
      setServerNotice(null);
    })();
    return () => {
      cancel = true;
      if (didInit.current === token) didInit.current = null;
    };
  }, [hydrated, markSignedOut, sessionId, studentId]);

  useEffect(() => {
    if (!studentId) return;
    const key = threadStorageKey(sessionId, studentId);
    function onStorage(event: StorageEvent) {
      if (event.key !== key || !studentId) return;
      const next = readSubmissionThread(sessionId, studentId) ?? [];
      postsRef.current = next;
      setPosts(next);
    }
    window.addEventListener("storage", onStorage);
    return () => window.removeEventListener("storage", onStorage);
  }, [sessionId, studentId]);

  function clearNotices() {
    setFileError("");
    setStorageError(false);
  }

  function onIdea(value: string) {
    if (!studentId) return;
    const next = value.slice(0, THREAD_IDEA_MAX);
    setText(next);
    writeThreadDraft(sessionId, studentId, next);
  }

  async function onFiles(fileList: FileList | null) {
    if (inputRef.current) inputRef.current.value = "";
    const files = fileList ? Array.from(fileList) : [];
    if (files.length === 0) return;
    const room = THREAD_IMAGE_MAX_COUNT - draftImages.length;
    if (room <= 0) {
      setStorageError(false);
      setFileError(t(uiCopy.threadImageMax));
      return;
    }
    const chosen = files.slice(0, room);
    if (files.length > room) {
      setStorageError(false);
      setFileError(t(uiCopy.threadImageMax));
    }
    for (const file of chosen) {
      if (!isSupportedUploadImage(file)) {
        setStorageError(false);
        setFileError(t(uiCopy.threadImageType));
        return;
      }
      if (file.size > RAW_IMAGE_MAX_BYTES) {
        setStorageError(false);
        setFileError(t(uiCopy.threadImageSize));
        return;
      }
    }
    setReading(true);
    try {
      const next: ThreadImage[] = [];
      for (const file of chosen) {
        next.push(await compressThreadImage(file));
      }
      setDraftImages((current) => [...current, ...next].slice(0, THREAD_IMAGE_MAX_COUNT));
      if (files.length <= room) clearNotices();
    } catch {
      setStorageError(false);
      setFileError(t(uiCopy.threadImageRead));
    } finally {
      setReading(false);
    }
  }

  function onUpdate() {
    const currentStudent = studentIdRef.current;
    if (postLock.current || draftImages.length === 0 || reading || !currentStudent) return;
    postLock.current = true;
    let posted: ThreadPost | null = null;
    try {
      const createdAt = new Date().toISOString();
      const first = draftImages[0];
      const post: ThreadPost = {
        id: createThreadPostId(),
        imageDataUrl: first.dataUrl,
        fileName: first.fileName,
        images: draftImages,
        text: text.trim(),
        createdAt,
      };
      const nextPosts = [
        ...mergeServerThread(
          readSubmissionThread(sessionId, currentStudent) ?? [],
          postsRef.current,
        ),
        post,
      ];
      const baseProgress = readProgressState();
      const nextProgress = withThreadLatestPost(baseProgress, sessionId, {
        imageDataUrl: post.imageDataUrl,
        fileName: post.fileName,
        uploadedAt: createdAt,
      });
      if (!writeProgressState(nextProgress)) {
        setFileError("");
        setStorageError(true);
        return;
      }
      if (!writeSubmissionThread(sessionId, currentStudent, nextPosts)) {
        writeProgressState(baseProgress);
        setFileError("");
        setStorageError(true);
        return;
      }
      clearThreadDraft(sessionId, currentStudent);
      postsRef.current = nextPosts;
      setPosts(nextPosts);
      setText("");
      setDraftImages([]);
      commitProgressState(nextProgress);
      clearNotices();
      setServerNotice(null);
      posted = post;
    } finally {
      postLock.current = false;
    }
    if (!posted) return;
    syncSeq.current += 1;
    const sent = posted;
    const sentStudent = currentStudent;
    void (async () => {
      const saved = await addSubmissionThreadPost(sessionId, sent);
      if (!mounted.current || studentIdRef.current !== sentStudent) return;
      if (!saved.ok) {
        if (saved.reason === "login") {
          studentIdRef.current = null;
          markSignedOut();
          setReady(false);
          postsRef.current = [];
          setPosts([]);
          return;
        }
        setServerNotice("post");
        return;
      }
      const next = mergeServerThread(saved.data.posts, postsRef.current);
      postsRef.current = next;
      setPosts(next);
      writeSubmissionThread(sessionId, sentStudent, next);
      setServerNotice(null);
    })();
  }

  async function onLogin() {
    setLoginError(false);
    setLoginBusy(true);
    const result = await loginStudent(username.trim(), password);
    if (!mounted.current) return;
    setLoginBusy(false);
    if (result !== "ok") {
      if (result === "invalid") setLoginError(true);
      else setServerNotice("auth");
      return;
    }
    setPassword("");
    setLoginError(false);
    setServerNotice(null);
  }

  async function onLogout() {
    syncSeq.current += 1;
    const previous = studentIdRef.current;
    studentIdRef.current = null;
    const ok = await logoutStudent();
    if (!mounted.current) return;
    if (!ok) {
      studentIdRef.current = previous;
      setServerNotice("auth");
      return;
    }
    didInit.current = null;
    postsRef.current = [];
    setPosts([]);
    setReady(false);
    setText("");
    setDraftImages([]);
  }

  const message = storageError ? t(uiCopy.session2StorageFull) : fileError;
  const serverNoticeText =
    serverNotice === "post"
      ? t(uiCopy.session2ServerPending)
      : serverNotice === "auth" || unavailable
        ? t(uiCopy.threadLoadFailed)
        : "";
  const ideaId = `${sessionId}-idea`;
  const usernameId = `${sessionId}-username`;
  const passwordId = `${sessionId}-password`;
  const showLearner = true;

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/80 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.upload)}
          </h2>
          <p className="mt-1 text-sm text-[var(--muted)]">
            {t(sessionId === "session-2" ? uiCopy.uploadHintSession2 : uiCopy.uploadHint)}
          </p>
        </div>
        {ready && showLearner && student ? (
          <ThreadStatusBadge
            posts={posts}
            gradeStatus={serverGrade?.status ?? sessionStatuses[sessionId]}
          />
        ) : null}
      </div>

      {message ? <p className="mt-3 text-sm text-[var(--danger)]">{message}</p> : null}
      {serverNoticeText ? (
        <p className="mt-3 text-sm text-[var(--accent-ink)]">{serverNoticeText}</p>
      ) : null}

      {showLearner && authStatus === "loading" ? (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p>
      ) : null}

      {showLearner && authStatus === "out" ? (
        <form
          className="mt-4 max-w-sm space-y-3"
          onSubmit={(event) => {
            event.preventDefault();
            void onLogin();
          }}
        >
          <label htmlFor={usernameId} className="block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.threadUsername)}
            <input
              id={usernameId}
              name="username"
              autoComplete="username"
              value={username}
              onChange={(event) => {
                setLoginError(false);
                setUsername(event.target.value);
              }}
              className={fieldClass}
            />
          </label>
          <label htmlFor={passwordId} className="block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.threadPassword)}
            <input
              id={passwordId}
              name="password"
              type="password"
              autoComplete="current-password"
              value={password}
              onChange={(event) => {
                setLoginError(false);
                setPassword(event.target.value);
              }}
              className={fieldClass}
            />
          </label>
          {loginError ? (
            <p className="text-sm text-[var(--danger)]">{t(uiCopy.threadSignInFailed)}</p>
          ) : null}
          <button type="submit" disabled={loginBusy} className={updateButtonClass}>
            {t(uiCopy.threadSignIn)}
          </button>
        </form>
      ) : null}

      {showLearner && student ? (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <p className="text-sm font-semibold text-[var(--navy)]">
            {t(uiCopy.threadHello)} {student.displayName}
          </p>
          <button
            type="button"
            onClick={() => void onLogout()}
            className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(uiCopy.threadSignOut)}
          </button>
        </div>
      ) : null}

      {ready && showLearner && student ? (
        <div className="mt-4">
          <div className="flex flex-wrap items-center gap-3">
            <input
              ref={inputRef}
              type="file"
              accept="image/*,.heic,.heif"
              className="hidden"
              multiple
              onChange={(event) => void onFiles(event.target.files)}
            />
            <button
              type="button"
              onClick={() => inputRef.current?.click()}
              className={chooseButtonClass}
            >
              {draftImages.length > 0 ? t(uiCopy.threadAddImages) : t(uiCopy.threadChooseImages)}
            </button>
          </div>

          <ThreadImageThumbs
            images={draftImages}
            onRemove={(index) =>
              setDraftImages((current) => current.filter((_, i) => i !== index))
            }
          />

          <label htmlFor={ideaId} className="mt-4 block text-xs font-semibold text-[var(--navy)]">
            {t(uiCopy.session2IdeaLabel)}
          </label>
          <textarea
            id={ideaId}
            rows={3}
            maxLength={THREAD_IDEA_MAX}
            value={text}
            placeholder={t(uiCopy.session2IdeaPlaceholder)}
            onChange={(event) => onIdea(event.target.value)}
            className={fieldClass}
          />
          <p className="mt-1 text-right text-xs text-[var(--muted)]">
            {text.length}/{THREAD_IDEA_MAX}
          </p>
          <div className="mt-3 flex flex-wrap items-center gap-3">
            <button
              type="button"
              disabled={draftImages.length === 0 || reading}
              onClick={onUpdate}
              className={updateButtonClass}
            >
              {t(uiCopy.session2Update)}
            </button>
            {draftImages.length === 0 && !reading ? (
              <p className="text-sm text-[var(--muted)]">{t(uiCopy.session2NeedImage)}</p>
            ) : null}
          </div>
        </div>
      ) : null}

      {ready && showLearner && student && posts.length > 0 ? (
        <div className="mt-5 space-y-4">
          {posts.map((post, idx) => (
            <ThreadPostCard
              key={post.id}
              post={post}
              isLatest={idx === posts.length - 1}
              gradeStatus={serverGrade?.status ?? sessionStatuses[sessionId]}
            />
          ))}
        </div>
      ) : null}
    </section>
  );
}
