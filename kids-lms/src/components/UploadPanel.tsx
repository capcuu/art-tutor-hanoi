"use client";

import { useRef, useState } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import { useProgress } from "@/lib/progress";

type Props = {
  sessionId: string;
};

export function UploadPanel({ sessionId }: Props) {
  const { t, role } = useAppUi();
  const { getSubmission, uploadArtwork } = useProgress();
  const submission = getSubmission(sessionId);
  const inputRef = useRef<HTMLInputElement>(null);
  const [error, setError] = useState("");

  function onFile(file: File | undefined) {
    setError("");
    if (!file) return;
    if (!file.type.startsWith("image/")) {
      setError(t({ vi: "Chỉ nhận ảnh JPG/PNG.", en: "Images only (JPG/PNG)." }));
      return;
    }
    if (file.size > 6 * 1024 * 1024) {
      setError(t({ vi: "Tối đa 6MB cho bản demo.", en: "Max 6MB for this demo." }));
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      const result = reader.result;
      if (typeof result === "string") {
        uploadArtwork(sessionId, result, file.name);
      }
    };
    reader.readAsDataURL(file);
  }

  const status = submission?.status ?? "none";

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/80 p-5 shadow-[0_18px_40px_-28px_rgba(26,58,92,0.35)]">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(uiCopy.upload)}
          </h2>
          <p className="mt-1 text-sm text-[var(--muted)]">{t(uiCopy.uploadHint)}</p>
        </div>
        <StatusBadge status={status} />
      </div>

      {submission?.imageDataUrl && (
        <div className="mt-4 overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src={submission.imageDataUrl}
            alt={t(uiCopy.yourWork)}
            className="max-h-80 w-full object-contain"
          />
          <p className="border-t border-[var(--line)] px-3 py-2 text-xs text-[var(--muted)]">
            {submission.fileName} · {new Date(submission.uploadedAt).toLocaleString()}
          </p>
        </div>
      )}

      {submission?.comment && status !== "pending" && (
        <div className="mt-4 rounded-xl bg-[var(--sky)]/70 px-4 py-3">
          <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            {t(uiCopy.teacherComment)}
          </p>
          <p className="mt-1 text-sm text-[var(--navy)]">{submission.comment}</p>
        </div>
      )}

      {role === "learner" && (
        <div className="mt-4 flex flex-wrap items-center gap-3">
          <input
            ref={inputRef}
            type="file"
            accept="image/*"
            className="hidden"
            onChange={(e) => onFile(e.target.files?.[0])}
          />
          <button
            type="button"
            onClick={() => inputRef.current?.click()}
            className="rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white shadow-[0_12px_24px_-14px_rgba(61,184,176,0.9)] transition hover:bg-[var(--teal-dark)] hover:shadow-[0_14px_28px_-12px_rgba(47,163,156,0.95)]"
          >
            {submission ? t(uiCopy.replaceFile) : t(uiCopy.chooseFile)}
          </button>
          {error && <p className="text-sm text-[var(--danger)]">{error}</p>}
        </div>
      )}

      {role === "teacher" && !submission && (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherEmpty)}</p>
      )}
    </section>
  );
}

function StatusBadge({
  status,
}: {
  status: "none" | "pending" | "pass" | "fail";
}) {
  const { t } = useAppUi();
  const map = {
    none: "bg-[var(--mint)] text-[var(--muted)]",
    pending: "bg-[var(--accent)]/15 text-[var(--accent-ink)]",
    pass: "bg-[var(--teal)]/15 text-[var(--teal-dark)]",
    fail: "bg-[var(--danger)]/10 text-[var(--danger)]",
  } as const;
  const label =
    status === "none"
      ? t(uiCopy.statusLabels.none)
      : status === "pending"
        ? t(uiCopy.waitingReview)
        : status === "pass"
          ? t(uiCopy.passed)
          : t(uiCopy.failed);

  return (
    <span className={`rounded-full px-3 py-1 text-xs font-semibold ${map[status]}`}>
      {label}
    </span>
  );
}
