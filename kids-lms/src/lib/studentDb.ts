import type { Session1QuizSnapshot } from "@/data/session1Quiz";
import type { StoredSessionGuidance } from "@/lib/types";

/** The only account for now. The server signs this student in on every call. */
export const SAMPLE_STUDENT_ID = "sample";

export type SampleStudentRecord = {
  student: { id: string; nameVi: string; nameEn: string };
  submission: {
    sessionId: string;
    description: string;
    quizAnswers: Session1QuizSnapshot;
    guidance: StoredSessionGuidance;
    updatedAt: string;
  } | null;
};

const URL = "/api/student-progress.php";

/**
 * Load the sample student's Session 1 row. Null when the database is down.
 * Does not call Gemini.
 */
export async function loadSampleStudent(): Promise<SampleStudentRecord | null> {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 8000);
  try {
    const res = await fetch(URL, {
      method: "GET",
      headers: { Accept: "application/json" },
      signal: ctrl.signal,
    });
    if (!res.ok) return null;
    const data: unknown = await res.json();
    if (!data || typeof data !== "object") return null;
    const record = data as SampleStudentRecord;
    if (record.student?.id !== SAMPLE_STUDENT_ID) return null;
    return record;
  } catch {
    return null;
  } finally {
    clearTimeout(timer);
  }
}

/** Store Session 1 after guidance already exists. False when the database is down. */
export async function saveSampleStudent(body: {
  description: string;
  quizAnswers: Session1QuizSnapshot;
  guidance: StoredSessionGuidance;
}): Promise<boolean> {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 8000);
  try {
    const res = await fetch(URL, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify(body),
      signal: ctrl.signal,
    });
    return res.ok;
  } catch {
    return false;
  } finally {
    clearTimeout(timer);
  }
}
