"use client";

import { useCallback, useEffect, useRef, useState, type FormEvent } from "react";
import {
  session6TeacherReviewCopy,
  session6TeacherScale,
  sessionListLabel,
  sessions,
  uiCopy,
} from "@/lib/content";
import { formatSession1AnswerRows } from "@/data/session1Quiz";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { hubUiCopy, judgingCriteriaFromHub } from "@/lib/resources";
import { compressThreadImage, isSupportedUploadImage, RAW_IMAGE_MAX_BYTES } from "@/lib/imageCompress";
import {
  THREAD_IMAGE_MAX_COUNT,
  formatThreadStamp,
  threadPostHasFeedback,
  threadPostImages,
  threadTeacherImages,
  usesSubmissionThread,
  type ThreadImage,
  type ThreadPost,
} from "@/lib/submissionThread";
import {
  THREAD_USERNAME_PATTERN,
  addThreadStudent,
  gradeSubmissionThread,
  loadTeacherThread,
  setThreadStudentAgeGroup,
  threadPasswordOk,
  type ThreadAgeGroup,
  type ThreadGradeRecord,
  type ThreadStudent,
  type ThreadStudentBundle,
} from "@/lib/threadServer";
import type { SessionContent } from "@/lib/types";
import { StaticLink } from "./StaticLink";
import { TeacherBookings } from "./TeacherBookings";
import { TeacherChat } from "./TeacherChat";
import { TeacherGradePanel } from "./TeacherGradePanel";
import { ThreadImageGallery, ThreadImageThumbs } from "./ThreadImageGallery";

function threadByline(name: string, iso: string | undefined): string {
  const stamp = iso ? formatThreadStamp(iso) : "";
  return stamp ? `${name} · ${stamp}` : name;
}

function seedThreadComments(
  current: Record<string, string>,
  posts: ThreadPost[],
  dirty: Set<string>,
): Record<string, string> {
  const next = { ...current };
  for (const post of posts) {
    if (!dirty.has(post.id)) next[post.id] = post.teacherComment ?? "";
  }
  return next;
}

function gradeLabel(
  grade: ThreadGradeRecord | null,
  t: (copy: { vi: string; en: string }) => string,
): string {
  if (grade?.status === "pass") return t(uiCopy.statusLabels.pass);
  if (grade?.status === "fail") return t(uiCopy.statusLabels.fail);
  return t(uiCopy.threadNotGraded);
}

function MediaConsentBadge({ student }: { student: ThreadStudent }) {
  const { t } = useAppUi();
  const consent = student.mediaConsent;
  const className =
    consent === "agree"
      ? "bg-[var(--teal)]/15 text-[var(--teal-dark)]"
      : consent === "disagree"
        ? "bg-[var(--accent)]/15 text-[var(--accent-ink)]"
        : "bg-[var(--mint)] text-[var(--muted)]";
  const label =
    consent === "agree"
      ? t(uiCopy.mediaConsentAgree)
      : consent === "disagree"
        ? t(uiCopy.mediaConsentDisagree)
        : t(uiCopy.mediaConsentUnset);
  return (
    <span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${className}`}>
      {label}
    </span>
  );
}

const AGE_GROUP_OPTIONS: { value: ThreadAgeGroup; label: string }[] = [
  { value: "4-7", label: "4–7" },
  { value: "8-11", label: "8–11" },
  { value: "12-16", label: "12–16" },
];

function AddStudentForm({
  accounts,
  onAdded,
  onAgeSaved,
}: {
  accounts: ThreadStudent[];
  onAdded: (student: ThreadStudent) => void;
  onAgeSaved: (student: ThreadStudent) => void;
}) {
  const { t } = useAppUi();
  const [username, setUsername] = useState("");
  const [displayName, setDisplayName] = useState("");
  const [password, setPassword] = useState("");
  const [ageGroup, setAgeGroup] = useState<ThreadAgeGroup>("4-7");
  const [message, setMessage] = useState<{ kind: "ok" | "error"; text: string } | null>(null);
  const [busy, setBusy] = useState(false);
  const [ageBusyId, setAgeBusyId] = useState<string | null>(null);
  const [ageError, setAgeError] = useState<string | null>(null);

  async function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (busy) return;
    const name = username.trim();
    if (!THREAD_USERNAME_PATTERN.test(name)) {
      setMessage({ kind: "error", text: t(uiCopy.threadUsernameInvalid) });
      return;
    }
    if (!threadPasswordOk(password)) {
      setMessage({ kind: "error", text: t(uiCopy.threadPasswordMissing) });
      return;
    }
    setBusy(true);
    setMessage(null);
    const result = await addThreadStudent({ username: name, password, ageGroup, displayName: displayName.trim() });
    setBusy(false);
    if (!result.ok) {
      const text =
        result.reason === "taken"
          ? t(uiCopy.threadUsernameTaken)
          : result.reason === "username"
            ? t(uiCopy.threadUsernameInvalid)
            : result.reason === "password"
              ? t(uiCopy.threadPasswordMissing)
              : result.reason === "age"
                ? t(uiCopy.threadAgeFailed)
                : t(uiCopy.threadGradeServerFailed);
      setMessage({ kind: "error", text });
      return;
    }
    setUsername("");
    setDisplayName("");
    setPassword("");
    setAgeGroup("4-7");
    setMessage({
      kind: "ok",
      text:
        result.data.displayName !== result.data.username
          ? `${t(uiCopy.threadAdded)} (${result.data.displayName} · ${result.data.username})`
          : `${t(uiCopy.threadAdded)} (${result.data.username})`,
    });
    onAdded(result.data);
  }

  async function onAgeChange(account: ThreadStudent, next: ThreadAgeGroup) {
    const previous = account.ageGroup ?? "4-7";
    if (next === previous || ageBusyId) return;
    setAgeError(null);
    setAgeBusyId(account.id);
    onAgeSaved({ ...account, ageGroup: next });
    const result = await setThreadStudentAgeGroup({ studentId: account.id, ageGroup: next });
    setAgeBusyId(null);
    if (!result.ok) {
      onAgeSaved({ ...account, ageGroup: previous });
      setAgeError(t(uiCopy.threadAgeFailed));
      return;
    }
    onAgeSaved(result.data);
  }

  return (
    <details className="group rounded-2xl border border-[var(--line)] bg-white/80 p-5">
      <summary className="cursor-pointer list-none marker:content-none [&::-webkit-details-marker]:hidden">
        <span className="flex flex-wrap items-center justify-between gap-2">
          <span className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            {t(uiCopy.threadAddStudent)}
          </span>
          <span
            aria-hidden
            className="text-sm font-semibold text-[var(--teal-dark)] transition group-open:rotate-180"
          >
            ▾
          </span>
        </span>
      </summary>
      <form className="mt-4 grid gap-3 sm:max-w-sm" onSubmit={(event) => void onSubmit(event)}>
        <label className="block text-xs font-semibold text-[var(--navy)]">
          {t(uiCopy.threadStudentName)}{" "}
          <span className="font-normal text-[var(--muted)]">{t(uiCopy.threadStudentNameOptional)}</span>
          <input
            name="displayName"
            autoComplete="off"
            maxLength={80}
            placeholder={t(uiCopy.threadStudentNameHint)}
            value={displayName}
            onChange={(event) => setDisplayName(event.target.value)}
            className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 placeholder:text-[var(--muted)] focus:ring-2"
          />
        </label>
        <label className="block text-xs font-semibold text-[var(--navy)]">
          {t(uiCopy.threadUsername)}
          <input
            name="username"
            autoComplete="off"
            value={username}
            onChange={(event) => setUsername(event.target.value)}
            className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
          />
        </label>
        <label className="block text-xs font-semibold text-[var(--navy)]">
          {t(uiCopy.threadPassword)}
          <input
            name="new-password"
            type="password"
            autoComplete="new-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
          />
        </label>
        <label className="block text-xs font-semibold text-[var(--navy)]">
          {t(uiCopy.threadAgeGroup)}
          <select
            value={ageGroup}
            onChange={(event) => setAgeGroup(event.target.value as ThreadAgeGroup)}
            className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
          >
            {AGE_GROUP_OPTIONS.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        </label>
        {message ? (
          <p
            className={`text-sm ${message.kind === "ok" ? "text-[var(--teal-dark)]" : "text-[var(--danger)]"}`}
          >
            {message.text}
          </p>
        ) : null}
        <button
          type="submit"
          disabled={busy}
          className="w-fit rounded-full bg-[var(--teal)] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)]"
        >
          {t(uiCopy.threadAdd)}
        </button>
      </form>
      {accounts.length > 0 ? (
        <div className="mt-4">
          <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
            {t(uiCopy.threadStudentList)}
          </p>
          <ul className="mt-2 space-y-2 text-sm text-[var(--navy)]">
            {accounts.map((account) => (
              <li key={account.id} className="flex flex-wrap items-center gap-2">
                <span>
                  {account.displayName}
                  {account.displayName !== account.username ? ` · ${account.username}` : ""}
                </span>
                <MediaConsentBadge student={account} />
                <label className="inline-flex items-center gap-1.5 text-xs text-[var(--muted)]">
                  <span className="sr-only">
                    {t(uiCopy.threadAgeGroup)} · {account.username}
                  </span>
                  <select
                    value={account.ageGroup ?? "4-7"}
                    disabled={ageBusyId === account.id}
                    aria-label={`${t(uiCopy.threadAgeGroup)} · ${account.username}`}
                    onChange={(event) =>
                      void onAgeChange(account, event.target.value as ThreadAgeGroup)
                    }
                    className="rounded-full border border-[var(--line)] bg-white px-2 py-1 text-xs font-medium text-[var(--navy)] disabled:opacity-60"
                  >
                    {AGE_GROUP_OPTIONS.map((option) => (
                      <option key={option.value} value={option.value}>
                        {option.label}
                      </option>
                    ))}
                  </select>
                </label>
              </li>
            ))}
          </ul>
          {ageError ? <p className="mt-2 text-sm text-[var(--danger)]">{ageError}</p> : null}
        </div>
      ) : null}
    </details>
  );
}

function ThreadTeacherCard({
  session,
  reloadKey,
  onAccounts,
}: {
  session: SessionContent;
  reloadKey: number;
  onAccounts: (students: ThreadStudent[]) => void;
}) {
  const { t } = useAppUi();
  const [bundles, setBundles] = useState<ThreadStudentBundle[]>([]);
  const [comments, setComments] = useState<Record<string, string>>({});
  const [ready, setReady] = useState(false);
  const [loadError, setLoadError] = useState(false);
  const [savedId, setSavedId] = useState<string | null>(null);
  const [errorId, setErrorId] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<string | null>(null);
  const [attachments, setAttachments] = useState<Record<string, ThreadImage[]>>({});
  const [attachError, setAttachError] = useState<Record<string, string>>({});
  const [readingId, setReadingId] = useState<string | null>(null);
  const dirty = useRef<Set<string>>(new Set());
  const savedTimer = useRef<number | null>(null);
  const attachInputs = useRef<Record<string, HTMLInputElement | null>>({});

  useEffect(() => {
    return () => {
      if (savedTimer.current) window.clearTimeout(savedTimer.current);
    };
  }, []);

  useEffect(() => {
    let cancel = false;
    setLoadError(false);
    void (async () => {
      const loaded = await loadTeacherThread(session.id);
      if (cancel) return;
      if (!loaded.ok) {
        setLoadError(true);
        setReady(true);
        return;
      }
      const posts = loaded.data.flatMap((item) => item.posts);
      setBundles(loaded.data);
      setComments((current) => seedThreadComments(current, posts, dirty.current));
      onAccounts(loaded.data.map((item) => item.student));
      setReady(true);
    })();
    return () => {
      cancel = true;
    };
  }, [onAccounts, reloadKey, session.id]);

  async function onAttachFiles(postId: string, fileList: FileList | null) {
    const input = attachInputs.current[postId];
    if (input) input.value = "";
    const files = fileList ? Array.from(fileList) : [];
    if (files.length === 0) return;
    const current = attachments[postId] ?? [];
    const room = THREAD_IMAGE_MAX_COUNT - current.length;
    if (room <= 0) {
      setAttachError((prev) => ({ ...prev, [postId]: t(uiCopy.threadImageMax) }));
      return;
    }
    const chosen = files.slice(0, room);
    for (const file of chosen) {
      if (!isSupportedUploadImage(file)) {
        setAttachError((prev) => ({ ...prev, [postId]: t(uiCopy.threadImageType) }));
        return;
      }
      if (file.size > RAW_IMAGE_MAX_BYTES) {
        setAttachError((prev) => ({ ...prev, [postId]: t(uiCopy.threadImageSize) }));
        return;
      }
    }
    setReadingId(postId);
    try {
      const next: ThreadImage[] = [];
      for (const file of chosen) {
        next.push(await compressThreadImage(file));
      }
      setAttachments((prev) => ({
        ...prev,
        [postId]: [...(prev[postId] ?? []), ...next].slice(0, THREAD_IMAGE_MAX_COUNT),
      }));
      setAttachError((prev) => {
        const copy = { ...prev };
        if (files.length > room) copy[postId] = t(uiCopy.threadImageMax);
        else delete copy[postId];
        return copy;
      });
    } catch {
      setAttachError((prev) => ({ ...prev, [postId]: t(uiCopy.threadImageRead) }));
    } finally {
      setReadingId(null);
    }
  }

  async function onGrade(studentId: string, post: ThreadPost, status: "pass" | "fail") {
    if (busyId || readingId) return;
    const typed = (comments[post.id] ?? "").trim();
    const teacherImages = attachments[post.id] ?? [];
    setBusyId(post.id);
    setErrorId(null);
    const saved = await gradeSubmissionThread({
      sessionId: session.id,
      studentId,
      status,
      comment: typed,
      postId: post.id,
      ...(teacherImages.length > 0 ? { teacherImages } : {}),
    });
    setBusyId(null);
    if (!saved.ok) {
      setErrorId(post.id);
      return;
    }
    setBundles((current) =>
      current.map((item) =>
        item.student.id === studentId
          ? {
              student: saved.data.student,
              posts: saved.data.posts,
              grade: saved.data.grade,
            }
          : item,
      ),
    );
    dirty.current.delete(post.id);
    setComments((current) => seedThreadComments(current, saved.data.posts, dirty.current));
    setAttachments((current) => {
      const next = { ...current };
      delete next[post.id];
      return next;
    });
    setSavedId(post.id);
    if (savedTimer.current) window.clearTimeout(savedTimer.current);
    savedTimer.current = window.setTimeout(() => {
      setSavedId((current) => (current === post.id ? null : current));
    }, 1800);
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
            {sessionListLabel(session, t)}
          </p>
          <h2 className="font-medium text-[var(--navy)]">{t(session.title)}</h2>
        </div>
        <StaticLink
          href={`/sessions/${session.id}`}
          className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
        >
          {t(uiCopy.openAction)} →
        </StaticLink>
      </div>
      {!ready ? <p className="text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p> : null}
      {loadError ? (
        <p className="text-sm text-[var(--accent-ink)]">{t(uiCopy.threadLoadFailed)}</p>
      ) : null}
      {bundles.map((bundle) => (
        <section
          key={bundle.student.id}
          className="space-y-3 rounded-2xl border border-[var(--line)] bg-white/70 p-4"
        >
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="flex flex-wrap items-center gap-2 font-medium text-[var(--navy)]">
              <span>
                {bundle.student.displayName}
                {bundle.student.displayName !== bundle.student.username
                  ? ` · ${bundle.student.username}`
                  : ""}
              </span>
              <MediaConsentBadge student={bundle.student} />
            </h3>
            <span
              className={
                bundle.grade?.status === "pass"
                  ? "text-sm font-semibold text-[var(--teal-dark)]"
                  : bundle.grade?.status === "fail"
                    ? "text-sm font-semibold text-[var(--danger)]"
                    : "text-sm text-[var(--muted)]"
              }
            >
              {gradeLabel(bundle.grade, t)}
            </span>
          </div>
          {bundle.posts.length === 0 ? (
            <p className="text-sm text-[var(--muted)]">{t(uiCopy.threadNoPosts)}</p>
          ) : (
            bundle.posts.map((post) => (
              <article key={post.id} className="space-y-3">
                <p className="text-xs font-semibold text-[var(--navy)]">
                  {threadByline(bundle.student.displayName, post.createdAt)}
                </p>
                <ThreadImageGallery
                  images={threadPostImages(post)}
                  altFallback={t(uiCopy.yourWork)}
                  maxHeightClass="max-h-64"
                />
                {post.text.trim() ? (
                  <p className="whitespace-pre-wrap break-words text-sm leading-relaxed text-[var(--navy)]">
                    {post.text}
                  </p>
                ) : null}
                {threadPostHasFeedback(post) ? (
                  <div className="rounded-xl bg-[var(--sky)]/70 px-4 py-3">
                    <p className="text-xs font-semibold text-[var(--teal-dark)]">
                      {threadByline(t(uiCopy.roleTeacher), post.teacherCommentAt)}
                    </p>
                    {post.teacherComment?.trim() ? (
                      <p className="mt-1 whitespace-pre-wrap break-words text-sm text-[var(--navy)]">
                        {post.teacherComment}
                      </p>
                    ) : null}
                    {threadTeacherImages(post).length > 0 ? (
                      <div className="mt-2">
                        <p className="text-xs font-semibold text-[var(--muted)]">
                          {t(uiCopy.threadTeacherImages)}
                        </p>
                        <ThreadImageGallery
                          images={threadTeacherImages(post)}
                          altFallback={t(uiCopy.threadTeacherImages)}
                          maxHeightClass="max-h-56"
                        />
                      </div>
                    ) : null}
                  </div>
                ) : null}
                <div className="rounded-2xl border border-dashed border-[var(--teal)]/50 bg-[var(--mint)]/80 p-5">
                  <label className="block">
                    <span className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
                      {t(uiCopy.teacherComment)}
                    </span>
                    <textarea
                      value={comments[post.id] ?? ""}
                      onChange={(event) => {
                        dirty.current.add(post.id);
                        setComments((current) => ({ ...current, [post.id]: event.target.value }));
                      }}
                      rows={3}
                      maxLength={2000}
                      placeholder={t(uiCopy.commentPlaceholder)}
                      className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
                    />
                  </label>
                  <div className="mt-3">
                    <input
                      ref={(node) => {
                        attachInputs.current[post.id] = node;
                      }}
                      type="file"
                      accept="image/*,.heic,.heif"
                      multiple
                      className="hidden"
                      onChange={(event) => void onAttachFiles(post.id, event.target.files)}
                    />
                    <button
                      type="button"
                      disabled={busyId !== null || readingId !== null}
                      onClick={() => attachInputs.current[post.id]?.click()}
                      className="rounded-full border border-[var(--teal)]/50 bg-white px-4 py-2 text-sm font-semibold text-[var(--teal-dark)] disabled:opacity-60"
                    >
                      {t(uiCopy.threadAttachFeedback)}
                    </button>
                    <ThreadImageThumbs
                      images={attachments[post.id] ?? []}
                      onRemove={(index) =>
                        setAttachments((current) => ({
                          ...current,
                          [post.id]: (current[post.id] ?? []).filter((_, i) => i !== index),
                        }))
                      }
                    />
                    {attachError[post.id] ? (
                      <p className="mt-2 text-sm text-[var(--danger)]">{attachError[post.id]}</p>
                    ) : null}
                  </div>
                  <div className="mt-3 flex flex-wrap gap-2">
                    <button
                      type="button"
                      disabled={busyId !== null}
                      onClick={() => void onGrade(bundle.student.id, post, "pass")}
                      className="rounded-full bg-[var(--teal)] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)]"
                    >
                      {t(uiCopy.pass)}
                    </button>
                    <button
                      type="button"
                      disabled={busyId !== null}
                      onClick={() => void onGrade(bundle.student.id, post, "fail")}
                      className="rounded-full border border-[var(--danger)]/40 bg-white px-5 py-2 text-sm font-semibold text-[var(--danger)] transition hover:bg-[var(--danger)]/5 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                      {t(uiCopy.fail)}
                    </button>
                    {savedId === post.id ? (
                      <span className="self-center text-sm text-[var(--teal-dark)]">
                        {t(uiCopy.saveGrade)} ✓
                      </span>
                    ) : null}
                  </div>
                  {errorId === post.id ? (
                    <p className="mt-3 text-sm text-[var(--accent-ink)]">
                      {t(uiCopy.threadGradeServerFailed)}
                    </p>
                  ) : null}
                </div>
              </article>
            ))
          )}
        </section>
      ))}
    </div>
  );
}


/**
 * Session 1 grading per student (server thread_grades, session-1).
 * Session 1 is a text submission, so there is no post thread; the teacher
 * marks Pass / Fail here, and a Pass unlocks Session 2 for that student.
 */
function Session1TeacherGradeCard({
  reloadKey,
  onAccounts,
}: {
  reloadKey: number;
  onAccounts: (students: ThreadStudent[]) => void;
}) {
  const { t, locale } = useAppUi();
  const session = sessions.find((item) => item.id === "session-1");
  const [bundles, setBundles] = useState<ThreadStudentBundle[]>([]);
  const [comments, setComments] = useState<Record<string, string>>({});
  const [ready, setReady] = useState(false);
  const [loadError, setLoadError] = useState(false);
  const [busyId, setBusyId] = useState<string | null>(null);
  const [savedId, setSavedId] = useState<string | null>(null);
  const [errorId, setErrorId] = useState<string | null>(null);

  useEffect(() => {
    let cancel = false;
    void (async () => {
      const loaded = await loadTeacherThread("session-1");
      if (cancel) return;
      if (!loaded.ok) {
        setLoadError(true);
        setReady(true);
        return;
      }
      setBundles(loaded.data);
      setComments((current) => {
        const next = { ...current };
        for (const item of loaded.data) {
          if (item.grade?.comment && !next[item.student.id]) {
            next[item.student.id] = item.grade.comment;
          }
        }
        return next;
      });
      onAccounts(loaded.data.map((item) => item.student));
      setReady(true);
    })();
    return () => {
      cancel = true;
    };
  }, [onAccounts, reloadKey]);

  async function onGrade(studentId: string, status: "pass" | "fail") {
    if (busyId) return;
    setBusyId(studentId);
    setErrorId(null);
    const saved = await gradeSubmissionThread({
      sessionId: "session-1",
      studentId,
      status,
      comment: (comments[studentId] ?? "").trim(),
    });
    setBusyId(null);
    if (!saved.ok) {
      setErrorId(studentId);
      return;
    }
    setBundles((current) =>
      current.map((item) =>
        item.student.id === studentId ? { ...item, grade: saved.data.grade } : item,
      ),
    );
    setSavedId(studentId);
    window.setTimeout(() => setSavedId((current) => (current === studentId ? null : current)), 1800);
  }

  if (!session) return null;

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
            {sessionListLabel(session, t)}
          </p>
          <h2 className="font-medium text-[var(--navy)]">{t(session.title)}</h2>
          <p className="mt-1 text-xs text-[var(--muted)]">
            {t({
              vi: "Chấm Đạt Buổi 1 để mở khóa Buổi 2 cho học sinh.",
              en: "Mark Session 1 as Pass to unlock Session 2 for the student.",
            })}
          </p>
        </div>
        <StaticLink
          href="/sessions/session-1"
          className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
        >
          {t(uiCopy.openAction)} →
        </StaticLink>
      </div>
      {!ready ? <p className="text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p> : null}
      {loadError ? (
        <p className="text-sm text-[var(--accent-ink)]">{t(uiCopy.threadLoadFailed)}</p>
      ) : null}
      {bundles.map((bundle) => {
        const s1Answers = bundle.session1?.answers ?? null;
        const hasS1Answers = Boolean(s1Answers && Object.keys(s1Answers).length > 0);
        const answerRows = hasS1Answers && s1Answers ? formatSession1AnswerRows(s1Answers, locale) : [];
        const savedStamp = bundle.session1?.updatedAt ? formatThreadStamp(bundle.session1.updatedAt) : "";
        return (
        <section
          key={bundle.student.id}
          className="space-y-3 rounded-2xl border border-[var(--line)] bg-white/70 p-4"
        >
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="flex flex-wrap items-center gap-2 font-medium text-[var(--navy)]">
              <span>
                {bundle.student.displayName}
                {bundle.student.displayName !== bundle.student.username
                  ? ` · ${bundle.student.username}`
                  : ""}
              </span>
              <MediaConsentBadge student={bundle.student} />
            </h3>
            <span
              className={
                bundle.grade?.status === "pass"
                  ? "text-sm font-semibold text-[var(--teal-dark)]"
                  : bundle.grade?.status === "fail"
                    ? "text-sm font-semibold text-[var(--danger)]"
                    : "text-sm text-[var(--muted)]"
              }
            >
              {gradeLabel(bundle.grade, t)}
            </span>
          </div>
          {hasS1Answers ? (
            <div className="rounded-xl border border-[var(--line)] bg-[var(--sky)]/35 px-4 py-3">
              <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                {t({ vi: "Bài Buổi 1 của học viên", en: "Student’s Session 1 answers" })}
                {savedStamp ? " · " + savedStamp : ""}
              </p>
              <ul className="mt-2 space-y-2 text-sm text-[var(--navy)]">
                {answerRows.map((row) => (
                  <li key={row.id}>
                    <p className="font-semibold">{row.label}</p>
                    <p className="mt-0.5 whitespace-pre-wrap break-words text-[var(--ink)]">{row.value}</p>
                  </li>
                ))}
              </ul>
            </div>
          ) : (
            <p className="rounded-xl border border-[var(--line)] bg-white/60 px-4 py-2.5 text-sm text-[var(--muted)]">
              {t({ vi: "Chưa làm bài Buổi 1", en: "Not submitted yet" })}
            </p>
          )}
          <div className="rounded-2xl border border-dashed border-[var(--teal)]/50 bg-[var(--mint)]/80 p-5">
            <label className="block">
              <span className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
                {t(uiCopy.teacherComment)}
              </span>
              <textarea
                value={comments[bundle.student.id] ?? ""}
                onChange={(event) =>
                  setComments((current) => ({ ...current, [bundle.student.id]: event.target.value }))
                }
                rows={2}
                maxLength={2000}
                placeholder={t(uiCopy.commentPlaceholder)}
                className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              />
            </label>
            <div className="mt-3 flex flex-wrap gap-2">
              <button
                type="button"
                disabled={busyId !== null}
                onClick={() => void onGrade(bundle.student.id, "pass")}
                className="rounded-full bg-[var(--teal)] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)]"
              >
                {t(uiCopy.pass)}
              </button>
              <button
                type="button"
                disabled={busyId !== null}
                onClick={() => void onGrade(bundle.student.id, "fail")}
                className="rounded-full border border-[var(--danger)]/40 bg-white px-5 py-2 text-sm font-semibold text-[var(--danger)] transition hover:bg-[var(--danger)]/5 disabled:cursor-not-allowed disabled:opacity-60"
              >
                {t(uiCopy.fail)}
              </button>
              {savedId === bundle.student.id ? (
                <span className="self-center text-sm text-[var(--teal-dark)]">
                  {t(uiCopy.saveGrade)} ✓
                </span>
              ) : null}
            </div>
            {errorId === bundle.student.id ? (
              <p className="mt-3 text-sm text-[var(--accent-ink)]">{t(uiCopy.threadGradeServerFailed)}</p>
            ) : null}
          </div>
        </section>
        );
      })}
    </div>
  );
}

export function TeacherQueue() {
  const { t } = useAppUi();
  const { state } = useProgress();
  const [accounts, setAccounts] = useState<ThreadStudent[]>([]);
  const [reloadKey, setReloadKey] = useState(0);
  const savedAges = useRef<Map<string, ThreadAgeGroup>>(new Map());
  const onAccounts = useCallback((students: ThreadStudent[]) => {
    setAccounts(
      students.map((student) => {
        const saved = savedAges.current.get(student.id);
        return saved ? { ...student, ageGroup: saved } : student;
      }),
    );
  }, []);
  const onStudentAdded = useCallback((student: ThreadStudent) => {
    setAccounts((current) => {
      if (current.some((item) => item.id === student.id)) return current;
      return [...current, student].sort((a, b) => a.username.localeCompare(b.username));
    });
    setReloadKey((key) => key + 1);
  }, []);
  const onAgeSaved = useCallback((student: ThreadStudent) => {
    if (student.ageGroup) savedAges.current.set(student.id, student.ageGroup);
    setAccounts((current) =>
      current.map((item) => (item.id === student.id ? { ...item, ...student } : item)),
    );
  }, []);

  const threadSessions = sessions.filter((session) => usesSubmissionThread(session.id));

  const pending = sessions.filter((session) => {
    if (usesSubmissionThread(session.id)) return false;
    return state.submissions[session.id]?.status === "pending";
  });
  const reviewed = sessions.filter((session) => {
    if (usesSubmissionThread(session.id)) return false;
    const status = state.submissions[session.id]?.status;
    return status === "pass" || status === "fail";
  });

  // Access is gated by the /teacher page, which requires a server-verified admin session.

  return (
    <div className="mx-auto max-w-3xl space-y-8">
      <header>
        <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[var(--teal-dark)]">
          {t(uiCopy.roleTeacher)}
        </p>
        <h1 className="mt-1 font-[family-name:var(--font-display)] text-3xl text-[var(--navy)]">
          {t(uiCopy.teacherQueue)}
        </h1>
        <p className="mt-2 text-sm text-[var(--muted)]">{t(uiCopy.demoNote)}</p>
      </header>

      <TeacherChat />

      <TeacherBookings />

      <section className="rounded-2xl border border-dashed border-[var(--line)] bg-[var(--sky)]/40 px-5 py-5">
        <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
          {t(session6TeacherReviewCopy.title)}
        </h2>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
              {t(session6TeacherReviewCopy.officialHeading)}
            </h3>
            <ol className="mt-2 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-[var(--ink)]">
              {judgingCriteriaFromHub.map((c, i) => (
                <li key={i}>{t(c)}</li>
              ))}
            </ol>
          </div>
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
              {t(session6TeacherReviewCopy.scaleHeading)}
            </h3>
            <ol className="mt-2 list-decimal space-y-1.5 pl-5 text-sm leading-6 text-[var(--ink)]">
              {session6TeacherScale.map((c, i) => (
                <li key={i}>{t(c)}</li>
              ))}
            </ol>
            <p className="mt-2 text-xs text-[var(--muted)]">
              {t(session6TeacherReviewCopy.scaleNote)}
            </p>
          </div>
        </div>
        <p className="mt-4 text-xs text-[var(--muted)]">
          <StaticLink
            href="/resources/"
            className="font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(hubUiCopy.title)} →
          </StaticLink>{" "}
          {t(session6TeacherReviewCopy.hubHint)}
        </p>
      </section>

      <Session1TeacherGradeCard reloadKey={reloadKey} onAccounts={onAccounts} />

      {threadSessions.map((session) => (
        <ThreadTeacherCard
          key={session.id}
          session={session}
          reloadKey={reloadKey}
          onAccounts={onAccounts}
        />
      ))}

      {threadSessions.length === 0 && pending.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-[var(--line)] bg-white/60 px-5 py-8 text-center text-sm text-[var(--muted)]">
          {t(uiCopy.teacherEmpty)}
        </p>
      ) : pending.length > 0 ? (
        <div className="space-y-6">
          {pending.map((session) => {
            const sub = state.submissions[session.id];
            return (
              <div key={session.id} className="space-y-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
                      {sessionListLabel(session, t)}
                    </p>
                    <h2 className="font-medium text-[var(--navy)]">
                      {t(session.title)}
                    </h2>
                  </div>
                  <StaticLink
                    href={`/sessions/${session.id}`}
                    className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
                  >
                    {t(uiCopy.openAction)} →
                  </StaticLink>
                </div>
                {sub?.imageDataUrl ? (
                  <div className="overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img
                      src={sub.imageDataUrl}
                      alt={t(uiCopy.yourWork)}
                      className="max-h-64 w-full object-contain"
                    />
                  </div>
                ) : null}
                {!sub?.imageDataUrl &&
                (sub?.description || sub?.quizAnswers) ? (
                  <div className="rounded-xl border border-[var(--line)] bg-[var(--mint)]/70 px-4 py-3">
                    <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                      {t(uiCopy.yourWork)}
                    </p>
                    {sub.description ? (
                      <p className="mt-2 whitespace-pre-wrap text-sm text-[var(--navy)]">
                        {sub.description}
                      </p>
                    ) : null}
                    {sub.quizAnswers ? (
                      <p className="mt-2 text-xs text-[var(--muted)]">
                        {t({
                          vi: "Có bản lưu quiz trong bài nộp (mở buổi để xem đầy đủ).",
                          en: "Quiz snapshot is stored with this submission (open the session for the full view).",
                        })}
                      </p>
                    ) : null}
                  </div>
                ) : null}
                <TeacherGradePanel sessionId={session.id} />
              </div>
            );
          })}
        </div>
      ) : null}

      {reviewed.length > 0 && (
        <section>
          <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            {t(uiCopy.reviewed)}
          </h2>
          <ul className="mt-3 space-y-2">
            {reviewed.map((session) => {
              const sub = state.submissions[session.id];
              return (
                <li
                  key={session.id}
                  className="flex items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-white/70 px-4 py-3 text-sm"
                >
                  <span className="text-[var(--navy)]">
                    {sessionListLabel(session, t)}: {t(session.title)}
                  </span>
                  <span
                    className={
                      sub?.status === "pass"
                        ? "font-semibold text-[var(--teal-dark)]"
                        : "font-semibold text-[var(--danger)]"
                    }
                  >
                    {sub?.status === "pass"
                      ? t(uiCopy.statusLabels.pass)
                      : t(uiCopy.statusLabels.fail)}
                  </span>
                </li>
              );
            })}
          </ul>
        </section>
      )}

      <AddStudentForm accounts={accounts} onAdded={onStudentAdded} onAgeSaved={onAgeSaved} />
    </div>
  );
}
