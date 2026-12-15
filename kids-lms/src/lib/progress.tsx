"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import { maxSessionNumber, sessions, studioSessions } from "./content";
import type { GradeStatus, ProgressState, StoredSessionGuidance, Submission } from "./types";

const STORAGE_KEY = "kids-lms-progress-v1";

/**
 * UI review unlock for the kids subdomain static export.
 * Defaults ON so Intro + sessions 1–6 are clickable without a prior Pass.
 * Set NEXT_PUBLIC_UNLOCK_ALL=false (or 0) and rebuild to restore the gate.
 * Pass/Fail still writes unlockedThrough either way.
 */
export function isPreviewUnlockAll(): boolean {
  const flag = process.env.NEXT_PUBLIC_UNLOCK_ALL;
  return flag !== "false" && flag !== "0";
}

const defaultState: ProgressState = {
  unlockedThrough: 0,
  submissions: {},
};

type ProgressContextValue = {
  state: ProgressState;
  isUnlocked: (sessionNumber: number) => boolean;
  getSubmission: (sessionId: string) => Submission | undefined;
  uploadArtwork: (sessionId: string, imageDataUrl: string, fileName: string) => void;
  /** Session 1: submit quiz answers + description (no image). */
  submitSession1Text: (
    sessionId: string,
    payload: {
      description: string;
      quizAnswers: Record<string, string | number>;
      guidance: StoredSessionGuidance;
    },
  ) => void;
  gradeSubmission: (
    sessionId: string,
    status: Extract<GradeStatus, "pass" | "fail">,
    comment: string,
  ) => void;
  pendingCount: number;
  passedCount: number;
  studioPassedCount: number;
  resetDemo: () => void;
  /** False until localStorage progress has been read. */
  hydrated: boolean;
};

const ProgressContext = createContext<ProgressContextValue | null>(null);

function loadState(): ProgressState {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    if (!raw) return defaultState;
    const parsed = JSON.parse(raw) as ProgressState;
    if (
      typeof parsed.unlockedThrough !== "number" ||
      typeof parsed.submissions !== "object" ||
      !parsed.submissions
    ) {
      return defaultState;
    }
    return {
      unlockedThrough: Math.min(
        Math.max(0, parsed.unlockedThrough),
        maxSessionNumber,
      ),
      submissions: parsed.submissions,
    };
  } catch {
    return defaultState;
  }
}

export function ProgressProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<ProgressState>(defaultState);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    setState(loadState());
    setReady(true);
  }, []);

  useEffect(() => {
    if (!ready) return;
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch {
      /* ignore quota */
    }
  }, [state, ready]);

  const previewUnlockAll = isPreviewUnlockAll();

  const isUnlocked = useCallback(
    (sessionNumber: number) =>
      previewUnlockAll || sessionNumber <= state.unlockedThrough,
    [previewUnlockAll, state.unlockedThrough],
  );

  const getSubmission = useCallback(
    (sessionId: string) => state.submissions[sessionId],
    [state.submissions],
  );

  const uploadArtwork = useCallback(
    (sessionId: string, imageDataUrl: string, fileName: string) => {
      setState((prev) => ({
        ...prev,
        submissions: {
          ...prev.submissions,
          [sessionId]: {
            sessionId,
            imageDataUrl,
            fileName,
            uploadedAt: new Date().toISOString(),
            status: "pending",
            comment: "",
          },
        },
      }));
    },
    [],
  );

  const submitSession1Text = useCallback(
    (
      sessionId: string,
      payload: {
        description: string;
        quizAnswers: Record<string, string | number>;
        guidance: StoredSessionGuidance;
      },
    ) => {
      setState((prev) => ({
        ...prev,
        submissions: {
          ...prev.submissions,
          [sessionId]: {
            sessionId,
            description: payload.description.trim(),
            quizAnswers: payload.quizAnswers,
            guidance: payload.guidance,
            uploadedAt: new Date().toISOString(),
            status: "pending",
            comment: "",
          },
        },
      }));
    },
    [],
  );

  const gradeSubmission = useCallback(
    (
      sessionId: string,
      status: Extract<GradeStatus, "pass" | "fail">,
      comment: string,
    ) => {
      setState((prev) => {
        const existing = prev.submissions[sessionId];
        if (!existing) return prev;

        const session = sessions.find((s) => s.id === sessionId);
        let unlockedThrough = prev.unlockedThrough;
        if (status === "pass" && session) {
          unlockedThrough = Math.max(
            unlockedThrough,
            Math.min(session.number + 1, maxSessionNumber),
          );
        }

        return {
          unlockedThrough,
          submissions: {
            ...prev.submissions,
            [sessionId]: {
              ...existing,
              status,
              comment: comment.trim(),
              gradedAt: new Date().toISOString(),
            },
          },
        };
      });
    },
    [],
  );

  const resetDemo = useCallback(() => {
    setState(defaultState);
    try {
      localStorage.removeItem(STORAGE_KEY);
    } catch {
      /* ignore */
    }
  }, []);

  const pendingCount = useMemo(
    () =>
      Object.values(state.submissions).filter((s) => s.status === "pending")
        .length,
    [state.submissions],
  );

  const passedCount = useMemo(
    () =>
      Object.values(state.submissions).filter((s) => s.status === "pass")
        .length,
    [state.submissions],
  );

  const studioPassedCount = useMemo(
    () =>
      studioSessions.filter(
        (s) => state.submissions[s.id]?.status === "pass",
      ).length,
    [state.submissions],
  );

  const value = useMemo(
    () => ({
      state,
      isUnlocked,
      getSubmission,
      uploadArtwork,
      submitSession1Text,
      gradeSubmission,
      pendingCount,
      passedCount,
      studioPassedCount,
      resetDemo,
      hydrated: ready,
    }),
    [
      state,
      isUnlocked,
      getSubmission,
      uploadArtwork,
      submitSession1Text,
      gradeSubmission,
      pendingCount,
      passedCount,
      studioPassedCount,
      resetDemo,
      ready,
    ],
  );

  return (
    <ProgressContext.Provider value={value}>{children}</ProgressContext.Provider>
  );
}

export function useProgress() {
  const ctx = useContext(ProgressContext);
  if (!ctx) throw new Error("useProgress must be used within ProgressProvider");
  return ctx;
}
