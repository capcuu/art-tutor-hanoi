"use client";

import { useEffect } from "react";
import { createPortal } from "react-dom";

export type LightboxSlide = {
  id: string;
  src: string;
  title: string;
  credit?: string;
  caption?: string;
  tip?: string;
};

type Props = {
  items: LightboxSlide[];
  index: number;
  onClose: () => void;
  onIndex: (next: number) => void;
  closeLabel?: string;
  prevLabel?: string;
  nextLabel?: string;
};

/**
 * Shared opaque fullscreen lightbox (solid navy overlay + body scroll lock).
 * Portaled to document.body so parent transforms (animate-rise) cannot clip it.
 * Used by Winning Gallery and session artwork grids.
 */
export function ArtworkLightbox({
  items,
  index,
  onClose,
  onIndex,
  closeLabel = "Close · Esc",
  prevLabel = "Previous",
  nextLabel = "Next",
}: Props) {
  const item = items[index];

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      if (e.key === "ArrowLeft") {
        onIndex((index - 1 + items.length) % items.length);
      }
      if (e.key === "ArrowRight") {
        onIndex((index + 1) % items.length);
      }
    };
    window.addEventListener("keydown", onKey);
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = prevOverflow;
    };
  }, [index, items.length, onClose, onIndex]);

  if (!item || typeof document === "undefined") return null;

  return createPortal(
    <div
      className="fixed inset-0 z-[80] flex items-center justify-center bg-[#1a3a5c] p-3 sm:p-6"
      style={{ backgroundColor: "#1a3a5c" }}
      role="dialog"
      aria-modal="true"
      aria-label={item.title}
      onClick={onClose}
    >
      <div
        className="relative flex max-h-[96vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-[#eef4f0] shadow-[0_32px_64px_-24px_rgba(0,0,0,0.55)]"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-center justify-between gap-3 border-b border-[var(--line)] bg-white px-4 py-3">
          <div className="min-w-0">
            <p className="truncate text-sm font-semibold text-[#1a3a5c]">
              {item.title}
            </p>
            {item.credit ? (
              <p className="truncate text-xs text-[var(--muted)]">{item.credit}</p>
            ) : null}
          </div>
          <button
            type="button"
            onClick={onClose}
            className="rounded-full border border-[var(--line)] bg-white px-3 py-1.5 text-xs font-semibold text-[#1a3a5c]"
          >
            {closeLabel}
          </button>
        </div>

        <div className="relative flex min-h-0 flex-1 items-center justify-center bg-[#e8f0ef] px-2 py-4 sm:px-8">
          {items.length > 1 ? (
            <button
              type="button"
              aria-label={prevLabel}
              onClick={() =>
                onIndex((index - 1 + items.length) % items.length)
              }
              className="absolute left-2 z-10 rounded-full bg-white/90 px-3 py-2 text-sm font-bold text-[#1a3a5c] shadow sm:left-4"
            >
              ←
            </button>
          ) : null}
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src={item.src}
            alt={item.title}
            className="max-h-[68vh] w-auto max-w-full object-contain"
          />
          {items.length > 1 ? (
            <button
              type="button"
              aria-label={nextLabel}
              onClick={() => onIndex((index + 1) % items.length)}
              className="absolute right-2 z-10 rounded-full bg-white/90 px-3 py-2 text-sm font-bold text-[#1a3a5c] shadow sm:right-4"
            >
              →
            </button>
          ) : null}
        </div>

        {(item.caption || item.tip) && (
          <div className="space-y-2 border-t border-[var(--line)] bg-white px-4 py-3">
            {item.caption ? (
              <p className="text-sm leading-relaxed text-[var(--ink)]">
                {item.caption}
              </p>
            ) : null}
            {item.tip ? (
              <p className="rounded-lg bg-[var(--sky)] px-3 py-2 text-xs leading-relaxed text-[#1a3a5c]">
                {item.tip}
              </p>
            ) : null}
          </div>
        )}
      </div>
    </div>,
    document.body,
  );
}
