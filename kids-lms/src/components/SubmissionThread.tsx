"use client";

import { useEffect, useRef, useState } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import {
  readProgressState,
  useProgress,
  withThreadLatestPost,
  writeProgressState,
} from "@/lib/progress";
import {
  THREAD_IDEA_MAX,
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
  threadStorageKey,
  writeSubmissionThread,
  writeThreadDraft,
  type ThreadPost,
} from "@/lib/submissionThread";
import {
  addSubmissionThreadPost,
  loadThreadSession,
  loginThreadStudent,
  logoutThreadStudent,
  pullSubmissionThread,
  type ThreadStudent,
} from "@/lib/threadServer";
import { StaticLink } from "./StaticLink";

const chooseButtonClass =
  "rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)]";

const updateButtonClass = `${chooseButtonClass} disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:shadow-none disabled:hover:bg-[var(--muted)] disabled:hover:shadow-none`;

const fieldClass =
  "mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2";

function postedComment(post: ThreadPost): string {
  return post.teacherComment?.trim() ?? "";
}

function ThreadStatusBadge({ posts }: { posts: ThreadPost[] }) {
  const { t } = useAppUi();
  const latest = posts[posts.length - 1];
  const kind = !latest ? "none" : postedComment(latest) ? "commented" : "waiting";
  const className =
    kind === "none"
      ? "bg-[var(--mint)] text-[var(--muted)]"
      : kind === "waiting"
        ? "bg-[var(--accent)]/15 text-[var(--accent-ink)]"
        : "bg-[var(--teal)]/15 text-[var(--teal-dark)]";
  const label =
    kind === "none"
      ? t(uiCopy.statusLabels.none)
      : kind === "waiting"
        ? t(uiCopy.waitingReview)
        : t(uiCopy.session2TeacherCommented);

  return (
    <span className={`rounded-full px-3 py-1 text-xs font-semibold ${className}`}>
      {label}
    </span>
  );
}

function byline(name: string, iso: string | undefined): string {
  const stamp = iso ? formatThreadStamp(iso) : "";
  return stamp ? `${name} · ${stamp}` : name;
}

function ThreadPostCard({ post }: { post: ThreadPost }) {
  const { t } = useAppUi();
  const comment = postedComment(post);

  return (
    <article className="rounded-xl border border-[var(--line)] bg-white p-3">
      <p className="text-xs font-semibold text-[var(--navy)]">
        {byline(t(uiCopy.session2Student), post.createdAt)}
      </p>
      <div className="mt-2 overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={post.imageDataUrl}
          alt={post.fileName || t(uiCopy.yourWork)}
          className="max-h-80 w-full object-contain"
        />
      </div>
      {post.text.trim() ? (
        <p className="mt-3 whitespace-pre-wrap break-words text-sm leading-relaxed text-[var(--navy)]">
          {post.text}
        </p>
      ) : null}

      <div className="mt-3 border-t border-[var(--line)] pt-3">
        {comment ? (
          <div className="rounded-xl bg-[var(--sky)]/70 px-4 py-3">
            <p className="text-xs font-semibold text-[var(--teal-dark)]">
              {byline(t(uiCopy.roleTeacher), post.teacherCommentAt)}
            </p>
            <p className="mt-1 whitespace-pre-wrap break-words text-sm text-[var(--navy)]">
              {comment}
            </p>
          </div>
        ) : (
          <p className="text-sm text-[var(--muted)]">{t(uiCopy.session2WaitingComment)}</p>
        )}
      </div>
    </article>
  );
}

type AuthState =
  | { status: "loading" }
  | { status: "out" }
  | { status: "in"; student: ThreadStudent };

export function SubmissionThread({ sessionId }: { sessionId: string }) {
  const { t, role } = useAppUi();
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

  const [auth, setAuth] = useState<AuthState>({ status: "loading" });
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [loginError, setLoginError] = useState(false);
  const [loginBusy, setLoginBusy] = useState(false);
  const [ready, setReady] = useState(false);
  const [posts, setPosts] = useState<ThreadPost[]>([]);
  const [serverNotice, setServerNotice] = useState<"post" | "auth" | null>(null);
  const [text, setText] = useState("");
  const [draftImage, setDraftImage] = useState<{ dataUrl: string; fileName: string } | null>(
    null,
  );
  const [reading, setReading] = useState(false);
  const [fileError, setFileError] = useState("");
  const [storageError, setStorageError] = useState(false);

  const student = auth.status === "in" ? auth.student : null;
  const studentId = student?.id ?? null;
  studentIdRef.current = studentId;

  useEffect(() => {
    mounted.current = true;
    return () => {
      mounted.current = false;
    };
  }, []);

  useEffect(() => {
    let cancel = false;
    void (async () => {
      const result = await loadThreadSession();
      if (cancel || !mounted.current) return;
      if (!result.ok) {
        setServerNotice("auth");
        setAuth({ status: "out" });
        return;
      }
      setAuth(result.student ? { status: "in", student: result.student } : { status: "out" });
    })();
    return () => {
      cancel = true;
    };
  }, []);

  useEffect(() => {
    if (role === "teacher" || !hydrated || !studentId) return;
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
          setAuth({ status: "out" });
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
  }, [hydrated, role, sessionId, studentId]);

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

  function onFile(file: File | undefined) {
    if (inputRef.current) inputRef.current.value = "";
    if (!file) return;
    if (!file.type.startsWith("image/")) {
      setStorageError(false);
      setFileError(t({ vi: "Chỉ nhận ảnh JPG/PNG.", en: "Images only (JPG/PNG)." }));
      return;
    }
    if (file.size > 6 * 1024 * 1024) {
      setStorageError(false);
      setFileError(t({ vi: "Tối đa 6MB cho bản demo.", en: "Max 6MB for this demo." }));
      return;
    }
    setReading(true);
    const reader = new FileReader();
    reader.onload = () => {
      setReading(false);
      const result = reader.result;
      if (typeof result === "string") {
        setDraftImage({ dataUrl: result, fileName: file.name });
        clearNotices();
      }
    };
    reader.onerror = () => {
      setReading(false);
      setStorageError(false);
      setFileError(t({ vi: "Không đọc được ảnh.", en: "Couldn't read that image." }));
    };
    reader.readAsDataURL(file);
  }

  function onUpdate() {
    const currentStudent = studentIdRef.current;
    if (postLock.current || !draftImage || reading || !currentStudent) return;
    postLock.current = true;
    let posted: ThreadPost | null = null;
    try {
      const createdAt = new Date().toISOString();
      const post: ThreadPost = {
        id: createThreadPostId(),
        imageDataUrl: draftImage.dataUrl,
        fileName: draftImage.fileName,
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
      setDraftImage(null);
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
          setAuth({ status: "out" });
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
    const result = await loginThreadStudent(username.trim(), password);
    if (!mounted.current) return;
    setLoginBusy(false);
    if (!result.ok) {
      if (result.reason === "invalid") setLoginError(true);
      else setServerNotice("auth");
      return;
    }
    setPassword("");
    setLoginError(false);
    setServerNotice(null);
    setAuth({ status: "in", student: result.student });
  }

  async function onLogout() {
    syncSeq.current += 1;
    const previous = studentIdRef.current;
    studentIdRef.current = null;
    const ok = await logoutThreadStudent();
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
    setDraftImage(null);
    setAuth({ status: "out" });
  }

  const message = storageError ? t(uiCopy.session2StorageFull) : fileError;
  const serverNoticeText =
    serverNotice === "post"
      ? t(uiCopy.session2ServerPending)
      : serverNotice === "auth"
        ? t(uiCopy.threadLoadFailed)
        : "";
  const ideaId = `${sessionId}-idea`;
  const usernameId = `${sessionId}-username`;
  const passwordId = `${sessionId}-password`;
  const showLearner = role === "learner";

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/80 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.upload)}
          </h2>
          <p className="mt-1 text-sm text-[var(--muted)]">{t(uiCopy.uploadHint)}</p>
        </div>
        {ready && showLearner && student ? <ThreadStatusBadge posts={posts} /> : null}
      </div>

      {message ? <p className="mt-3 text-sm text-[var(--danger)]">{message}</p> : null}
      {serverNoticeText ? (
        <p className="mt-3 text-sm text-[var(--accent-ink)]">{serverNoticeText}</p>
      ) : null}

      {role === "teacher" ? (
        <p className="mt-4 text-sm text-[var(--navy)]">
          {t(uiCopy.threadTeacherBeforeLink)}{" "}
          <StaticLink
            href="/teacher/"
            className="font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(uiCopy.threadTeacherLink)}
          </StaticLink>
          .
        </p>
      ) : null}

      {showLearner && auth.status === "loading" ? (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p>
      ) : null}

      {showLearner && auth.status === "out" ? (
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
              accept="image/*"
              className="hidden"
              onChange={(event) => onFile(event.target.files?.[0])}
            />
            <button
              type="button"
              onClick={() => inputRef.current?.click()}
              className={chooseButtonClass}
            >
              {draftImage ? t(uiCopy.replaceFile) : t(uiCopy.chooseFile)}
            </button>
          </div>

          {draftImage ? (
            <div className="mt-4 overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={draftImage.dataUrl}
                alt={draftImage.fileName || t(uiCopy.yourWork)}
                className="max-h-80 w-full object-contain"
              />
              <div className="flex items-center justify-between gap-3 border-t border-[var(--line)] px-3 py-2">
                <p className="min-w-0 truncate text-xs text-[var(--muted)]">
                  {draftImage.fileName}
                </p>
                <button
                  type="button"
                  onClick={() => setDraftImage(null)}
                  className="shrink-0 text-xs font-semibold text-[var(--danger)] hover:underline"
                >
                  {t(uiCopy.session2RemoveImage)}
                </button>
              </div>
            </div>
          ) : null}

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
              disabled={!draftImage || reading}
              onClick={onUpdate}
              className={updateButtonClass}
            >
              {t(uiCopy.session2Update)}
            </button>
            {!draftImage && !reading ? (
              <p className="text-sm text-[var(--muted)]">{t(uiCopy.session2NeedImage)}</p>
            ) : null}
          </div>
        </div>
      ) : null}

      {ready && showLearner && student && posts.length > 0 ? (
        <div className="mt-5 space-y-4">
          {posts.map((post) => (
            <ThreadPostCard key={post.id} post={post} />
          ))}
        </div>
      ) : null}
    </section>
  );
}
