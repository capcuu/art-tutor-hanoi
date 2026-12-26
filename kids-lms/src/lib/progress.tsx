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
const INTRO_SESSION_ID = "session-intro";

export function writeProgressState(state: ProgressState): boolean {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    return true;
  } catch {
    return false;
  }
}

/** Latest thread post becomes the pending submission and clears the previous comment. */
export function withThreadLatestPost(
  prev: ProgressState,
  sessionId: string,
  payload: { imageDataUrl: string; fileName: string; uploadedAt: string },
): ProgressState {
  return {
    ...prev,
    submissions: {
      ...prev.submissions,
      [sessionId]: {
        sessionId,
        imageDataUrl: payload.imageDataUrl,
        fileName: payload.fileName,
        uploadedAt: payload.uploadedAt,
        status: "pending",
        comment: "",
      },
    },
  };
}

/**
 * Pass/Fail for a thread session. Creates a stub submission when this browser
 * has no local row, keeps an existing image, and only raises unlockedThrough.
 */
export function withThreadGrade(
  prev: ProgressState,
  sessionId: string,
  status: Extract<GradeStatus, "pass" | "fail">,
  comment: string,
  fallback?: { uploadedAt: string; fileName?: string },
): ProgressState {
  const existing = prev.submissions[sessionId];
  const session = sessions.find((item) => item.id === sessionId);
  let unlockedThrough = prev.unlockedThrough;
  if (status === "pass" && session) {
    unlockedThrough = Math.max(
      unlockedThrough,
      Math.min(session.number + 1, maxSessionNumber),
    );
  }
  const gradedAt = new Date().toISOString();
  const nextSubmission: Submission = existing
    ? {
        ...existing,
        status,
        comment: comment.trim(),
        gradedAt,
      }
    : {
        sessionId,
        fileName: fallback?.fileName,
        uploadedAt: fallback?.uploadedAt ?? gradedAt,
        status,
        comment: comment.trim(),
        gradedAt,
      };
  return {
    unlockedThrough,
    submissions: {
      ...prev.submissions,
      [sessionId]: nextSubmission,
    },
  };
}

/** Store a teacher comment on a thread session without grading or changing unlockedThrough. */
export function withThreadTeacherComment(
  prev: ProgressState,
  sessionId: string,
  comment: string,
): ProgressState {
  const existing = prev.submissions[sessionId];
  if (!existing) return prev;
  return {
    ...prev,
    submissions: {
      ...prev.submissions,
      [sessionId]: {
        ...existing,
        comment,
      },
    },
  };
}

/**
 * Intro is passed by artwork-usage consent, not teacher grading.
 * Opens Session 1 immediately and never lowers unlockedThrough.
 */
export function withIntroPassed(prev: ProgressState): ProgressState {
  const existing = prev.submissions[INTRO_SESSION_ID];
  const alreadyPassed = existing?.status === "pass" && prev.unlockedThrough >= 1;
  if (alreadyPassed) return prev;
  const gradedAt = existing?.gradedAt ?? new Date().toISOString();
  return {
    unlockedThrough: Math.max(prev.unlockedThrough, 1),
    submissions: {
      ...prev.submissions,
      [INTRO_SESSION_ID]: existing
        ? {
            ...existing,
            status: "pass",
            gradedAt: existing.gradedAt ?? gradedAt,
          }
        : {
            sessionId: INTRO_SESSION_ID,
            uploadedAt: gradedAt,
            status: "pass",
            comment: "",
            gradedAt,
          },
    },
  };
}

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
  /** Replace progress after a submission thread has already written this snapshot to localStorage. */
  commitProgressState: (next: ProgressState) => void;
  /** Mark Intro passed and open Session 1 after artwork-usage consent. */
  confirmIntroPassed: () => void;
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

export function readProgressState(): ProgressState {
  return loadState();
}

export function ProgressProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<ProgressState>(defaultState);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    setState(loadState());
    setReady(true);
  }, []);

  useEffect(() => {
    function onStorage(event: StorageEvent) {
      if (event.key !== STORAGE_KEY) return;
      setState(loadState());
    }
    window.addEventListener("storage", onStorage);
    return () => window.removeEventListener("storage", onStorage);
  }, []);

  useEffect(() => {
    if (!ready) return;
    try {
      const next = JSON.stringify(state);
      if (localStorage.getItem(STORAGE_KEY) === next) return;
      localStorage.setItem(STORAGE_KEY, next);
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

  const commitProgressState = useCallback((next: ProgressState) => {
    setState(next);
  }, []);

  const confirmIntroPassed = useCallback(() => {
    setState((prev) => withIntroPassed(prev));
  }, []);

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
      commitProgressState,
      confirmIntroPassed,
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
      commitProgressState,
      confirmIntroPassed,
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
