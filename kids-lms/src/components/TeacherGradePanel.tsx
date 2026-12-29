"use client";

import { useState } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";
import { useStudentAuth } from "@/lib/studentAuth";

type Props = {
  sessionId: string;
};

export function TeacherGradePanel({ sessionId }: Props) {
  const { t } = useAppUi();
  const { isAdmin } = useStudentAuth();
  const { getSubmission, gradeSubmission } = useProgress();
  const submission = getSubmission(sessionId);
  const [comment, setComment] = useState(submission?.comment ?? "");
  const [saved, setSaved] = useState(false);

  if (!isAdmin || !submission) return null;

  function grade(status: "pass" | "fail") {
    gradeSubmission(sessionId, status, comment);
    setSaved(true);
    window.setTimeout(() => setSaved(false), 1800);
  }

  return (
    <section className="animate-rise rounded-2xl border border-dashed border-[var(--teal)]/50 bg-[var(--mint)]/80 p-5">
      <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
        {t(uiCopy.roleTeacher)} · {t(uiCopy.teacherQueue)}
      </h2>
      <label className="mt-3 block">
        <span className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--muted)]">
          {t(uiCopy.teacherComment)}
        </span>
        <textarea
          value={comment}
          onChange={(e) => setComment(e.target.value)}
          rows={3}
          placeholder={t(uiCopy.commentPlaceholder)}
          className="mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
        />
      </label>
      <div className="mt-3 flex flex-wrap gap-2">
        <button
          type="button"
          onClick={() => grade("pass")}
          className="rounded-full bg-[var(--teal)] px-5 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)]"
        >
          {t(uiCopy.pass)}
        </button>
        <button
          type="button"
          onClick={() => grade("fail")}
          className="rounded-full border border-[var(--danger)]/40 bg-white px-5 py-2 text-sm font-semibold text-[var(--danger)] transition hover:bg-[var(--danger)]/5"
        >
          {t(uiCopy.fail)}
        </button>
        {saved && (
          <span className="self-center text-sm text-[var(--teal-dark)]">
            {t(uiCopy.saveGrade)} ✓
          </span>
        )}
      </div>
    </section>
  );
}
