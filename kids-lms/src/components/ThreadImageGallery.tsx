"use client";

import { useState } from "react";
import { uiCopy } from "@/lib/content";
import { useAppUi } from "@/lib/i18n";
import type { ThreadImage } from "@/lib/submissionThread";
import { ArtworkLightbox, type LightboxSlide } from "./ArtworkLightbox";

export function ThreadImageGallery({
  images,
  altFallback,
  maxHeightClass = "max-h-80",
}: {
  images: ThreadImage[];
  altFallback: string;
  maxHeightClass?: string;
}) {
  const { t } = useAppUi();
  const [index, setIndex] = useState<number | null>(null);
  if (images.length === 0) return null;

  const slides: LightboxSlide[] = images.map((image, i) => ({
    id: `${image.fileName}-${i}`,
    src: image.dataUrl,
    title: image.fileName || altFallback,
  }));

  return (
    <>
      {images.length === 1 ? (
        <button
          type="button"
          onClick={() => setIndex(0)}
          className="mt-2 block w-full overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]"
        >
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src={images[0].dataUrl}
            alt={images[0].fileName || altFallback}
            className={`${maxHeightClass} w-full object-contain`}
          />
        </button>
      ) : (
        <div className="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
          {images.map((image, i) => (
            <button
              key={`${image.fileName}-${i}`}
              type="button"
              onClick={() => setIndex(i)}
              className="overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]"
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={image.dataUrl}
                alt={image.fileName || altFallback}
                className="h-28 w-full object-cover sm:h-32"
              />
            </button>
          ))}
        </div>
      )}
      {index !== null ? (
        <ArtworkLightbox
          items={slides}
          index={index}
          onClose={() => setIndex(null)}
          onIndex={setIndex}
          closeLabel={`${t(uiCopy.lightboxClose)} · Esc`}
          prevLabel={t(uiCopy.lightboxPrev)}
          nextLabel={t(uiCopy.lightboxNext)}
        />
      ) : null}
    </>
  );
}

export function ThreadImageThumbs({
  images,
  onRemove,
}: {
  images: ThreadImage[];
  onRemove: (index: number) => void;
}) {
  const { t } = useAppUi();
  if (images.length === 0) return null;
  return (
    <div className="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
      {images.map((image, i) => (
        <div
          key={`${image.fileName}-${i}`}
          className="overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--mint)]"
        >
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src={image.dataUrl}
            alt={image.fileName || t(uiCopy.yourWork)}
            className="h-28 w-full object-cover"
          />
          <div className="flex items-center justify-between gap-2 border-t border-[var(--line)] px-2 py-1.5">
            <p className="min-w-0 truncate text-[11px] text-[var(--muted)]">{image.fileName}</p>
            <button
              type="button"
              onClick={() => onRemove(i)}
              className="shrink-0 text-xs font-semibold text-[var(--danger)] hover:underline"
            >
              {t(uiCopy.threadRemoveImage)}
            </button>
          </div>
        </div>
      ))}
    </div>
  );
}
