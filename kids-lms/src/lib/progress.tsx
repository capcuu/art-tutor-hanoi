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
import type { GradeStatus, ProgressState, Submission } from "./types";

const STORAGE_KEY = "kids-lms-progress-v1";

const defaultState: ProgressState = {
  unlockedThrough: 0,
  submissions: {},
};

type ProgressContextValue = {
  state: ProgressState;
  isUnlocked: (sessionNumber: number) => boolean;
  getSubmission: (sessionId: string) => Submission | undefined;
  uploadArtwork: (sessionId: string, imageDataUrl: string, fileName: string) => void;
  gradeSubmission: (
    sessionId: string,
    status: Extract<GradeStatus, "pass" | "fail">,
    comment: string,
  ) => void;
  pendingCount: number;
  passedCount: number;
  studioPassedCount: number;
  resetDemo: () => void;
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

  const isUnlocked = useCallback(
    (sessionNumber: number) => sessionNumber <= state.unlockedThrough,
    [state.unlockedThrough],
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
      gradeSubmission,
      pendingCount,
      passedCount,
      studioPassedCount,
      resetDemo,
    }),
    [
      state,
      isUnlocked,
      getSubmission,
      uploadArtwork,
      gradeSubmission,
      pendingCount,
      passedCount,
      studioPassedCount,
      resetDemo,
    ],
  );

  // Always render; progress hydrates from localStorage after mount.
  void ready;

  return (
    <ProgressContext.Provider value={value}>{children}</ProgressContext.Provider>
  );
}

export function useProgress() {
  const ctx = useContext(ProgressContext);
  if (!ctx) throw new Error("useProgress must be used within ProgressProvider");
  return ctx;
}
