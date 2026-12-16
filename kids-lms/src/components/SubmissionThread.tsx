"use client";

import { useEffect, useRef, useState } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import {
  readProgressState,
  useProgress,
  withThreadLatestPost,
  withThreadTeacherComment,
  writeProgressState,
} from "@/lib/progress";
import {
  THREAD_IDEA_MAX,
  clearThreadDraft,
  createThreadPostId,
  formatThreadStamp,
  readSubmissionThread,
  readThreadDraft,
  threadPostFromLegacy,
  threadStorageKey,
  writeSubmissionThread,
  writeThreadDraft,
  type ThreadPost,
} from "@/lib/submissionThread";

const chooseButtonClass =
  "rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)]";

const updateButtonClass = `${chooseButtonClass} disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:shadow-none disabled:hover:bg-[var(--muted)] disabled:hover:shadow-none`;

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

function ThreadPostCard({
  sessionId,
  post,
  isEditing,
  draft,
  onDraft,
  onStartEdit,
  onCancelEdit,
  onSubmit,
}: {
  sessionId: string;
  post: ThreadPost;
  isEditing: boolean;
  draft: string;
  onDraft: (value: string) => void;
  onStartEdit: () => void;
  onCancelEdit: () => void;
  onSubmit: () => void;
}) {
  const { t, role } = useAppUi();
  const comment = postedComment(post);
  const showForm = role === "teacher" && (!comment || isEditing);
  const fieldId = `${sessionId}-comment-${post.id}`;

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
        {comment && !showForm ? (
          <div className="rounded-xl bg-[var(--sky)]/70 px-4 py-3">
            <p className="text-xs font-semibold text-[var(--teal-dark)]">
              {byline(t(uiCopy.roleTeacher), post.teacherCommentAt)}
            </p>
            <p className="mt-1 whitespace-pre-wrap break-words text-sm text-[var(--navy)]">
              {comment}
            </p>
            {role === "teacher" ? (
              <button
                type="button"
                onClick={onStartEdit}
                className="mt-2 text-sm font-semibold text-[var(--teal-dark)] hover:underline"
              >
                {t(uiCopy.session2EditComment)}
              </button>
            ) : null}
          </div>
        ) : null}

        {role === "learner" && !comment ? (
          <p className="text-sm text-[var(--muted)]">{t(uiCopy.session2WaitingComment)}</p>
        ) : null}

        {showForm ? (
          <div>
            <label htmlFor={fieldId} className="block">
              <span className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
                {t(uiCopy.teacherComment)}
              </span>
              <textarea
                id={fieldId}
                value={draft}
                onChange={(event) => onDraft(event.target.value)}
                rows={3}
                placeholder={t(uiCopy.commentPlaceholder)}
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              />
            </label>
            <div className="mt-3 flex flex-wrap items-center gap-3">
              <button
                type="button"
                disabled={!draft.trim()}
                onClick={onSubmit}
                className="rounded-full bg-[var(--teal)] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)] disabled:hover:bg-[var(--muted)]"
              >
                {t(uiCopy.session2PostComment)}
              </button>
              {comment ? (
                <button
                  type="button"
                  onClick={onCancelEdit}
                  className="text-sm font-semibold text-[var(--muted)] hover:underline"
                >
                  {t(uiCopy.session2Cancel)}
                </button>
              ) : null}
            </div>
          </div>
        ) : null}
      </div>
    </article>
  );
}

export function SubmissionThread({ sessionId }: { sessionId: string }) {
  const { t, role } = useAppUi();
  const { hydrated, getSubmission, commitProgressState } = useProgress();
  const submissionRef = useRef(getSubmission(sessionId));
  submissionRef.current = getSubmission(sessionId);
  const inputRef = useRef<HTMLInputElement>(null);
  const didInit = useRef(false);
  const postLock = useRef(false);

  const [ready, setReady] = useState(false);
  const [posts, setPosts] = useState<ThreadPost[]>([]);
  const [text, setText] = useState("");
  const [draftImage, setDraftImage] = useState<{ dataUrl: string; fileName: string } | null>(
    null,
  );
  const [reading, setReading] = useState(false);
  const [fileError, setFileError] = useState("");
  const [storageError, setStorageError] = useState(false);
  const [editingId, setEditingId] = useState<string | null>(null);
  const [commentDrafts, setCommentDrafts] = useState<Record<string, string>>({});

  useEffect(() => {
    if (!hydrated || didInit.current) return;
    didInit.current = true;
    try {
      const existing = readSubmissionThread(sessionId);
      if (existing) {
        setPosts(existing);
        setText(readThreadDraft(sessionId));
        return;
      }
      const legacy = threadPostFromLegacy(sessionId, submissionRef.current);
      if (!legacy) {
        setPosts([]);
        setText(readThreadDraft(sessionId));
        return;
      }
      if (!writeSubmissionThread(sessionId, [legacy])) {
        setPosts([legacy]);
        setText("");
        setStorageError(true);
        return;
      }
      clearThreadDraft(sessionId);
      setPosts([legacy]);
      setText("");
    } catch {
      setStorageError(true);
    } finally {
      setReady(true);
    }
  }, [hydrated, sessionId]);

  useEffect(() => {
    const key = threadStorageKey(sessionId);
    function onStorage(event: StorageEvent) {
      if (event.key !== key) return;
      setPosts(readSubmissionThread(sessionId) ?? []);
    }
    window.addEventListener("storage", onStorage);
    return () => window.removeEventListener("storage", onStorage);
  }, [sessionId]);

  function clearNotices() {
    setFileError("");
    setStorageError(false);
  }

  function onIdea(value: string) {
    const next = value.slice(0, THREAD_IDEA_MAX);
    setText(next);
    writeThreadDraft(sessionId, next);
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
    if (postLock.current || !draftImage || reading) return;
    postLock.current = true;
    try {
      const createdAt = new Date().toISOString();
      const post: ThreadPost = {
        id: createThreadPostId(),
        imageDataUrl: draftImage.dataUrl,
        fileName: draftImage.fileName,
        text: text.trim(),
        createdAt,
      };
      const nextPosts = [...(readSubmissionThread(sessionId) ?? posts), post];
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
      if (!writeSubmissionThread(sessionId, nextPosts)) {
        writeProgressState(baseProgress);
        setFileError("");
        setStorageError(true);
        return;
      }
      clearThreadDraft(sessionId);
      setPosts(nextPosts);
      setText("");
      setDraftImage(null);
      commitProgressState(nextProgress);
      clearNotices();
    } finally {
      postLock.current = false;
    }
  }

  function onPostComment(postId: string) {
    const draft = (commentDrafts[postId] ?? "").trim();
    if (!draft) return;
    const base = readSubmissionThread(sessionId) ?? posts;
    const index = base.findIndex((item) => item.id === postId);
    if (index < 0) return;
    const now = new Date().toISOString();
    const nextPosts = base.map((item, itemIndex) =>
      itemIndex === index
        ? { ...item, teacherComment: draft, teacherCommentAt: now }
        : item,
    );
    const isLatest = index === base.length - 1;
    const baseProgress = readProgressState();
    const nextProgress = isLatest
      ? withThreadTeacherComment(baseProgress, sessionId, draft)
      : baseProgress;
    const wroteProgress = isLatest && nextProgress !== baseProgress;
    if (wroteProgress && !writeProgressState(nextProgress)) {
      setFileError("");
      setStorageError(true);
      return;
    }
    if (!writeSubmissionThread(sessionId, nextPosts)) {
      if (wroteProgress) writeProgressState(baseProgress);
      setFileError("");
      setStorageError(true);
      return;
    }
    setPosts(nextPosts);
    setEditingId((current) => (current === postId ? null : current));
    setCommentDrafts((current) => {
      const next = { ...current };
      delete next[postId];
      return next;
    });
    if (wroteProgress) commitProgressState(nextProgress);
    clearNotices();
  }

  const message = storageError ? t(uiCopy.session2StorageFull) : fileError;
  const ideaId = `${sessionId}-idea`;

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/80 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.upload)}
          </h2>
          <p className="mt-1 text-sm text-[var(--muted)]">{t(uiCopy.uploadHint)}</p>
        </div>
        {ready ? <ThreadStatusBadge posts={posts} /> : null}
      </div>

      {message ? <p className="mt-3 text-sm text-[var(--danger)]">{message}</p> : null}

      {ready && role === "learner" ? (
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
            className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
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

      {ready && posts.length > 0 ? (
        <div className="mt-5 space-y-4">
          {posts.map((post) => {
            const comment = postedComment(post);
            const isEditing = editingId === post.id;
            const draft = commentDrafts[post.id] ?? (isEditing ? comment : "");
            return (
              <ThreadPostCard
                key={post.id}
                sessionId={sessionId}
                post={post}
                isEditing={isEditing}
                draft={draft}
                onDraft={(value) =>
                  setCommentDrafts((current) => ({ ...current, [post.id]: value }))
                }
                onStartEdit={() => {
                  setEditingId(post.id);
                  setCommentDrafts((current) => ({
                    ...current,
                    [post.id]: post.teacherComment ?? "",
                  }));
                }}
                onCancelEdit={() => setEditingId((current) => (current === post.id ? null : current))}
                onSubmit={() => onPostComment(post.id)}
              />
            );
          })}
        </div>
      ) : null}

      {ready && role === "teacher" && posts.length === 0 ? (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherEmpty)}</p>
      ) : null}
    </section>
  );
}
