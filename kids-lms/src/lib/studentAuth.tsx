"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from "react";
import { useAppUi } from "@/lib/i18n";
import {
  loadThreadSession,
  loginThreadStudent,
  logoutThreadStudent,
  threadAgeToStudioBand,
  type ThreadSessionStatuses,
  type ThreadStudent,
} from "@/lib/threadServer";

type AuthStatus = "loading" | "out" | "in";
type LoginResult = "ok" | "invalid" | "unavailable";

type StudentAuthValue = {
  status: AuthStatus;
  student: ThreadStudent | null;
  unavailable: boolean;
  login: (username: string, password: string) => Promise<LoginResult>;
  logout: () => Promise<boolean>;
  markSignedOut: () => void;
  replaceStudent: (student: ThreadStudent) => void;
  /** True only when the server session belongs to the admin (teacher) account. */
  isAdmin: boolean;
  /** Teacher grades per session from the server (thread_grades). */
  sessionStatuses: ThreadSessionStatuses;
  /** Sessions graded Pass by the teacher on the server. */
  passedSessions: string[];
  /** Re-read the server session and grades (e.g. after the teacher grades). */
  refresh: () => Promise<void>;
};

const StudentAuthContext = createContext<StudentAuthValue | null>(null);

export function StudentAuthProvider({ children }: { children: ReactNode }) {
  const { role, setAgeBand } = useAppUi();
  const [status, setStatus] = useState<AuthStatus>("loading");
  const [student, setStudent] = useState<ThreadStudent | null>(null);
  const [unavailable, setUnavailable] = useState(false);
  const [sessionStatuses, setSessionStatuses] = useState<ThreadSessionStatuses>({});
  const [passedSessions, setPassedSessions] = useState<string[]>([]);
  const seq = useRef(0);

  const apply = useCallback(
    (
      next: ThreadStudent | null,
      grades?: { sessionStatuses: ThreadSessionStatuses; passedSessions: string[] },
    ) => {
      setStudent(next);
      setStatus(next ? "in" : "out");
      setUnavailable(false);
      setSessionStatuses(next && grades ? grades.sessionStatuses : {});
      setPassedSessions(next && grades ? grades.passedSessions : []);
    },
    [],
  );

  const refresh = useCallback(async () => {
    const token = ++seq.current;
    const result = await loadThreadSession();
    if (token !== seq.current || !result.ok) return;
    apply(result.student, result);
  }, [apply]);

  useEffect(() => {
    const token = ++seq.current;
    let cancel = false;
    void loadThreadSession().then((result) => {
      if (cancel || token !== seq.current) return;
      if (!result.ok) {
        setStudent(null);
        setStatus("out");
        setUnavailable(true);
        return;
      }
      apply(result.student, result);
    });
    return () => {
      cancel = true;
    };
  }, [apply]);

  useEffect(() => {
    if (role === "teacher" || status === "loading") return;
    if (status === "in") {
      setAgeBand(threadAgeToStudioBand(student?.ageGroup));
      return;
    }
    setAgeBand("6-9");
  }, [role, setAgeBand, status, student?.ageGroup]);

  const login = useCallback(
    async (username: string, password: string): Promise<LoginResult> => {
      const token = ++seq.current;
      const result = await loginThreadStudent(username, password);
      if (token !== seq.current) return result.ok ? "ok" : result.reason;
      if (!result.ok) {
        setStudent(null);
        setStatus("out");
        setUnavailable(result.reason === "unavailable");
        return result.reason;
      }
      apply(result.student, result);
      return "ok";
    },
    [apply],
  );

  const logout = useCallback(async () => {
    const token = ++seq.current;
    const ok = await logoutThreadStudent();
    if (token !== seq.current) return ok;
    if (!ok) {
      setUnavailable(true);
      return false;
    }
    apply(null);
    return true;
  }, [apply]);

  const markSignedOut = useCallback(() => {
    seq.current += 1;
    apply(null);
  }, [apply]);

  const replaceStudent = useCallback((next: ThreadStudent) => {
    setStudent((current) => (current && current.id === next.id ? next : current));
  }, []);

  const isAdmin = status === "in" && student?.role === "admin";

  const value = useMemo(
    () => ({
      status,
      student,
      unavailable,
      login,
      logout,
      markSignedOut,
      replaceStudent,
      isAdmin,
      sessionStatuses,
      passedSessions,
      refresh,
    }),
    [
      status,
      student,
      unavailable,
      login,
      logout,
      markSignedOut,
      replaceStudent,
      isAdmin,
      sessionStatuses,
      passedSessions,
      refresh,
    ],
  );

  return <StudentAuthContext.Provider value={value}>{children}</StudentAuthContext.Provider>;
}

export function useStudentAuth() {
  const ctx = useContext(StudentAuthContext);
  if (!ctx) throw new Error("useStudentAuth must be used within StudentAuthProvider");
  return ctx;
}
