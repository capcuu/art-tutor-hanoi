"use client";

import { useCallback, useEffect, useRef } from "react";
import { sessions } from "@/lib/content";
import { useStudentAuth } from "@/lib/studentAuth";
import type { SessionContent } from "@/lib/types";

/** Why a session is locked for the current viewer. */
export type SessionLockReason = "signin" | "previous" | null;

export type SessionAccessInput = {
  /** Auth check finished (or failed). */
  authReady: boolean;
  signedIn: boolean;
  username: string | null | undefined;
  isAdmin: boolean;
  /** Sessions the teacher graded Pass on the server. */
  passedSessions: readonly string[];
};

/** Full access: the review account `test` and the admin (teacher) account. */
export function hasFullSessionAccess(input: Pick<SessionAccessInput, "signedIn" | "username" | "isAdmin">): boolean {
  if (!input.signedIn) return false;
  if (input.isAdmin) return true;
  return (input.username ?? "").trim().toLowerCase() === "test";
}

function studioNumber(sessionId: string): number | null {
  const match = /^session-(\d+)$/.exec(sessionId);
  return match ? Number(match[1]) : null;
}

/**
 * Single source of truth for session unlocking.
 * - Intro: always open.
 * - Not signed in: Session 1–6 locked.
 * - `test` / admin: every session open.
 * - Signed-in student: Session 1 open; Session N (2–6) open only when the
 *   teacher graded Session N-1 as Pass on the server.
 */
export function sessionLockReason(
  session: Pick<SessionContent, "id" | "isIntro">,
  input: SessionAccessInput,
): SessionLockReason {
  const number = studioNumber(session.id);
  if (session.isIntro || number === null || number < 1) return null;
  if (!input.authReady) return null;
  if (hasFullSessionAccess(input)) return null;
  if (!input.signedIn) return "signin";
  if (number === 1) return null;
  const previousId = `session-${number - 1}`;
  return input.passedSessions.includes(previousId) ? null : "previous";
}

export function isSessionUnlocked(
  session: Pick<SessionContent, "id" | "isIntro">,
  input: SessionAccessInput,
): boolean {
  return sessionLockReason(session, input) === null;
}

/** Highest studio session the viewer can open (falls back to Intro). */
export function highestUnlockedSession(input: SessionAccessInput): SessionContent {
  const intro = sessions.find((s) => s.isIntro) ?? sessions[0];
  let best = intro;
  for (const session of sessions) {
    if (session.isIntro) continue;
    if (isSessionUnlocked(session, input)) best = session;
  }
  return best;
}

const REFRESH_MIN_GAP_MS = 15000;

/**
 * Shared hook for Sidebar, CourseHome and LessonView.
 * Re-reads server grades when the tab becomes visible again (throttled),
 * so a teacher Pass unlocks the next session without signing in again.
 */
export function useSessionAccess() {
  const auth = useStudentAuth();
  const { status, student, isAdmin, sessionStatuses, passedSessions, refresh } = auth;
  const input: SessionAccessInput = {
    authReady: status !== "loading",
    signedIn: status === "in" && student !== null,
    username: student?.username,
    isAdmin,
    passedSessions,
  };
  const lastRefresh = useRef(0);
  useEffect(() => {
    lastRefresh.current = Date.now();
    function onVisible() {
      if (document.visibilityState !== "visible") return;
      if (Date.now() - lastRefresh.current < REFRESH_MIN_GAP_MS) return;
      lastRefresh.current = Date.now();
      void refresh();
    }
    document.addEventListener("visibilitychange", onVisible);
    window.addEventListener("focus", onVisible);
    return () => {
      document.removeEventListener("visibilitychange", onVisible);
      window.removeEventListener("focus", onVisible);
    };
  }, [refresh]);

  const lockReason = useCallback(
    (session: Pick<SessionContent, "id" | "isIntro">) => sessionLockReason(session, input),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [input.authReady, input.signedIn, input.username, input.isAdmin, passedSessions],
  );
  const isUnlocked = useCallback(
    (session: Pick<SessionContent, "id" | "isIntro">) => lockReason(session) === null,
    [lockReason],
  );

  return {
    authReady: input.authReady,
    signedIn: input.signedIn,
    fullAccess: hasFullSessionAccess(input),
    sessionStatuses,
    passedSessions,
    lockReason,
    isUnlocked,
    highestUnlocked: highestUnlockedSession(input),
    refresh,
  };
}
