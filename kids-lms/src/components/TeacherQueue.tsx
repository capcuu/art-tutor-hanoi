"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import {
  session6TeacherReviewCopy,
  session6TeacherScale,
  sessionListLabel,
  sessions,
  uiCopy,
} from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import {
  readProgressState,
  useProgress,
  withThreadGrade,
  writeProgressState,
} from "@/lib/progress";
import { judgingCriteriaFromHub } from "@/lib/resources";
import {
  formatThreadStamp,
  mergeServerThread,
  readSubmissionThread,
  usesSubmissionThread,
  writeSubmissionThread,
  type ThreadPost,
} from "@/lib/submissionThread";
import { gradeSubmissionThread, pullSubmissionThread } from "@/lib/threadServer";
import type { SessionContent } from "@/lib/types";
import { StaticLink } from "./StaticLink";
import { TeacherBookings } from "./TeacherBookings";
import { TeacherGradePanel } from "./TeacherGradePanel";

type ThreadMeta = { ready: boolean; count: number };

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

function commentForGrade(posts: ThreadPost[]): string {
  let best = "";
  let bestAt = "";
  for (const post of posts) {
    const comment = post.teacherComment?.trim() ?? "";
    if (!comment) continue;
    const at = post.teacherCommentAt ?? "";
    if (at >= bestAt) {
      best = comment;
      bestAt = at;
    }
  }
  return best;
}

function ThreadTeacherCard({
  session,
  onMeta,
}: {
  session: SessionContent;
  onMeta: (sessionId: string, meta: ThreadMeta) => void;
}) {
  const { t } = useAppUi();
  const { hydrated, commitProgressState } = useProgress();
  const [posts, setPosts] = useState<ThreadPost[]>([]);
  const [comments, setComments] = useState<Record<string, string>>({});
  const [ready, setReady] = useState(false);
  const [savedId, setSavedId] = useState<string | null>(null);
  const [errorId, setErrorId] = useState<string | null>(null);
  const [busyId, setBusyId] = useState<string | null>(null);
  const dirty = useRef<Set<string>>(new Set());
  const savedTimer = useRef<number | null>(null);

  useEffect(() => {
    onMeta(session.id, { ready, count: posts.length });
  }, [onMeta, session.id, ready, posts.length]);

  useEffect(() => {
    return () => {
      if (savedTimer.current) window.clearTimeout(savedTimer.current);
    };
  }, []);

  useEffect(() => {
    if (!hydrated) return;
    let cancel = false;
    const cached = readSubmissionThread(session.id);
    const hadStored = cached !== null;
    const localPosts = cached ?? [];
    setPosts(localPosts);
    setComments((current) => seedThreadComments(current, localPosts, dirty.current));

    void (async () => {
      const pulled = await pullSubmissionThread(session.id, localPosts, hadStored);
      if (cancel) return;
      if (pulled) {
        const merged = mergeServerThread(pulled.posts, readSubmissionThread(session.id) ?? localPosts);
        writeSubmissionThread(session.id, merged);
        setPosts(merged);
        setComments((current) => seedThreadComments(current, merged, dirty.current));
        if (pulled.grade) {
          const localStatus = readProgressState().submissions[session.id]?.status;
          if (localStatus !== pulled.grade.status) {
            const latest = merged[merged.length - 1];
            const next = withThreadGrade(
              readProgressState(),
              session.id,
              pulled.grade.status,
              commentForGrade(merged),
              {
                uploadedAt: latest?.createdAt ?? pulled.grade.gradedAt,
                fileName: latest?.fileName,
              },
            );
            writeProgressState(next);
            commitProgressState(next);
          }
        }
      }
      if (!cancel) setReady(true);
    })();

    return () => {
      cancel = true;
    };
  }, [hydrated, session.id, commitProgressState]);

  async function onGrade(post: ThreadPost, status: "pass" | "fail") {
    if (busyId) return;
    const typed = (comments[post.id] ?? "").trim();
    setBusyId(post.id);
    setErrorId(null);
    const saved = await gradeSubmissionThread({
      sessionId: session.id,
      status,
      comment: typed,
      postId: post.id,
    });
    setBusyId(null);
    if (!saved) {
      setErrorId(post.id);
      return;
    }
    const merged = mergeServerThread(saved.posts, readSubmissionThread(session.id) ?? posts);
    writeSubmissionThread(session.id, merged);
    setPosts(merged);
    dirty.current.delete(post.id);
    setComments((current) => seedThreadComments(current, merged, dirty.current));
    const updated = merged.find((item) => item.id === post.id);
    const storedComment = updated?.teacherComment?.trim() || typed;
    const next = withThreadGrade(readProgressState(), session.id, status, storedComment, {
      uploadedAt: post.createdAt,
      fileName: post.fileName,
    });
    writeProgressState(next);
    commitProgressState(next);
    setSavedId(post.id);
    if (savedTimer.current) window.clearTimeout(savedTimer.current);
    savedTimer.current = window.setTimeout(() => {
      setSavedId((current) => (current === post.id ? null : current));
    }, 1800);
  }

  if (posts.length === 0) return null;

  return (
    <div className="space-y-3">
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
          Open →
        </StaticLink>
      </div>
      {posts.map((post) => (
        <article key={post.id} className="space-y-3">
          <p className="text-xs font-semibold text-[var(--navy)]">
            {threadByline(t(uiCopy.session2Student), post.createdAt)}
          </p>
          <div className="overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={post.imageDataUrl}
              alt={post.fileName || t(uiCopy.yourWork)}
              className="max-h-64 w-full object-contain"
            />
          </div>
          {post.text.trim() ? (
            <p className="whitespace-pre-wrap break-words text-sm leading-relaxed text-[var(--navy)]">
              {post.text}
            </p>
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
            <div className="mt-3 flex flex-wrap gap-2">
              <button
                type="button"
                disabled={busyId !== null}
                onClick={() => void onGrade(post, "pass")}
                className="rounded-full bg-[var(--teal)] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:bg-[var(--muted)]"
              >
                {t(uiCopy.pass)}
              </button>
              <button
                type="button"
                disabled={busyId !== null}
                onClick={() => void onGrade(post, "fail")}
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
              <p className="mt-3 text-sm text-[var(--accent-ink)]">{t(uiCopy.threadGradeServerFailed)}</p>
            ) : null}
          </div>
        </article>
      ))}
    </div>
  );
}

export function TeacherQueue() {
  const { t, role, setRole } = useAppUi();
  const { state } = useProgress();
  const [threadMeta, setThreadMeta] = useState<Record<string, ThreadMeta>>({});
  const onThreadMeta = useCallback((sessionId: string, meta: ThreadMeta) => {
    setThreadMeta((prev) => {
      const current = prev[sessionId];
      if (current?.ready === meta.ready && current.count === meta.count) return prev;
      return { ...prev, [sessionId]: meta };
    });
  }, []);

  const threadSessions = sessions.filter((session) => usesSubmissionThread(session.id));
  const threadReady = threadSessions.every((session) => threadMeta[session.id]?.ready);
  const threadActive = threadSessions.some((session) => (threadMeta[session.id]?.count ?? 0) > 0);

  const pending = sessions.filter((session) => {
    if (usesSubmissionThread(session.id)) {
      const meta = threadMeta[session.id];
      if (!meta?.ready || meta.count > 0) return false;
    }
    return state.submissions[session.id]?.status === "pending";
  });
  const reviewed = sessions.filter((s) => {
    const status = state.submissions[s.id]?.status;
    return status === "pass" || status === "fail";
  });

  if (role !== "teacher") {
    return (
      <div className="mx-auto max-w-lg rounded-2xl border border-[var(--line)] bg-white/80 p-8 text-center">
        <h1 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
          {t(uiCopy.teacherQueue)}
        </h1>
        <p className="mt-2 text-sm text-[var(--muted)]">{t(uiCopy.demoNote)}</p>
        <button
          type="button"
          onClick={() => setRole("teacher")}
          className="mt-5 rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white"
        >
          {t(uiCopy.roleTeacher)}
        </button>
      </div>
    );
  }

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
            Resource Hub →
          </StaticLink>{" "}
          {t(session6TeacherReviewCopy.hubHint)}
        </p>
      </section>

      {threadSessions.map((session) => (
        <ThreadTeacherCard key={session.id} session={session} onMeta={onThreadMeta} />
      ))}

      {!threadReady && !threadActive ? (
        <p className="text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p>
      ) : null}

      {threadReady && !threadActive && pending.length === 0 ? (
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
                    Open →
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
                          vi: "Có snapshot quiz trong bài nộp (mở buổi để xem đầy đủ).",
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
            Reviewed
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
    </div>
  );
}
