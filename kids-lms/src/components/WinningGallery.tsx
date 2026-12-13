"use client";

import { useCallback, useEffect, useMemo, useState } from "react";
import { uiCopy } from "@/lib/content";
import {
  awardLabel,
  contestAgeFilters,
  filterGallery,
  galleryCopy,
  studyTip,
  studioBandToContestAge,
  type ContestAgeGroup,
  type GalleryFilter,
  type GalleryItem,
  type StudioAgeBand,
  winningGallery,
} from "@/lib/gallery";
import { useAppUi } from "@/lib/i18n";
import { StaticLink } from "./StaticLink";

const STUDIO_BANDS: StudioAgeBand[] = ["6-9", "10-14", "15-18"];

type Props = {
  /** Compact horizontal strip for session pages */
  mode?: "full" | "strip";
  /** Force filter; strip defaults to mapped studio age band */
  forceFilter?: GalleryFilter;
  className?: string;
};

function Lightbox({
  items,
  index,
  onClose,
  onIndex,
}: {
  items: GalleryItem[];
  index: number;
  onClose: () => void;
  onIndex: (next: number) => void;
}) {
  const { t, locale } = useAppUi();
  const item = items[index];

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      if (e.key === "ArrowLeft") onIndex((index - 1 + items.length) % items.length);
      if (e.key === "ArrowRight") onIndex((index + 1) % items.length);
    };
    window.addEventListener("keydown", onKey);
    const prevOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = prevOverflow;
    };
  }, [index, items.length, onClose, onIndex]);

  if (!item) return null;

  return (
    <div
      className="fixed inset-0 z-[80] flex items-center justify-center bg-[rgba(26,58,92,0.88)] p-3 sm:p-6"
      role="dialog"
      aria-modal="true"
      aria-label={awardLabel(item, locale)}
      onClick={onClose}
    >
      <div
        className="relative flex max-h-[96vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-[var(--mint)] shadow-[0_32px_64px_-24px_rgba(0,0,0,0.55)]"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-center justify-between gap-3 border-b border-[var(--line)] px-4 py-3">
          <div className="min-w-0">
            <p className="truncate text-sm font-semibold text-[var(--navy)]">
              {awardLabel(item, locale)}
            </p>
            <p className="truncate text-xs text-[var(--muted)]">{item.credit}</p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="rounded-full border border-[var(--line)] bg-white px-3 py-1.5 text-xs font-semibold text-[var(--navy)]"
          >
            {t(galleryCopy.close)} · Esc
          </button>
        </div>

        <div className="relative flex min-h-0 flex-1 items-center justify-center bg-[#e8f0ef] px-2 py-4 sm:px-8">
          <button
            type="button"
            aria-label={t(galleryCopy.prev)}
            onClick={() => onIndex((index - 1 + items.length) % items.length)}
            className="absolute left-2 z-10 rounded-full bg-white/90 px-3 py-2 text-sm font-bold text-[var(--navy)] shadow sm:left-4"
          >
            ←
          </button>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img
            src={item.src}
            alt={awardLabel(item, locale)}
            className="max-h-[68vh] w-auto max-w-full object-contain"
          />
          <button
            type="button"
            aria-label={t(galleryCopy.next)}
            onClick={() => onIndex((index + 1) % items.length)}
            className="absolute right-2 z-10 rounded-full bg-white/90 px-3 py-2 text-sm font-bold text-[var(--navy)] shadow sm:right-4"
          >
            →
          </button>
        </div>

        <div className="space-y-2 border-t border-[var(--line)] bg-white/80 px-4 py-3">
          <p className="text-sm leading-relaxed text-[var(--ink)]">
            {studyTip(item, locale)}
          </p>
          <p className="rounded-lg bg-[var(--sky)]/70 px-3 py-2 text-xs leading-relaxed text-[var(--navy)]">
            {t(galleryCopy.tipBar)}
          </p>
        </div>
      </div>
    </div>
  );
}

function GalleryCard({
  item,
  onOpen,
}: {
  item: GalleryItem;
  onOpen: () => void;
}) {
  const { t, locale } = useAppUi();
  return (
    <button
      type="button"
      onClick={onOpen}
      className="group overflow-hidden rounded-2xl border border-[var(--line)] bg-white/85 text-left shadow-[0_12px_28px_-22px_rgba(26,58,92,0.45)] transition hover:-translate-y-0.5 hover:border-[var(--teal)]"
    >
      <div className="flex aspect-[4/3] items-center justify-center bg-[#eef4f3] p-3">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img
          src={item.src}
          alt={awardLabel(item, locale)}
          className="max-h-full max-w-full object-contain transition duration-500 group-hover:scale-[1.02]"
          loading="lazy"
        />
      </div>
      <div className="space-y-1.5 px-3 py-3">
        <p className="text-sm font-semibold text-[var(--navy)]">
          {awardLabel(item, locale)}
        </p>
        <p className="text-[11px] font-medium uppercase tracking-[0.12em] text-[var(--teal-dark)]">
          {item.ageGroup}
        </p>
        <p className="text-[11px] leading-relaxed text-[var(--muted)]">
          {item.credit}
        </p>
        <p className="text-xs leading-relaxed text-[var(--ink)]">
          {studyTip(item, locale)}
        </p>
        <p className="sr-only">{t(galleryCopy.tipBar)}</p>
      </div>
    </button>
  );
}

export function WinningGallery({
  mode = "full",
  forceFilter,
  className = "",
}: Props) {
  const { t, locale, ageBand, setAgeBand } = useAppUi();
  const defaultFilter: GalleryFilter =
    forceFilter ?? studioBandToContestAge(ageBand);

  const [filter, setFilter] = useState<GalleryFilter>(defaultFilter);
  const [lightboxIndex, setLightboxIndex] = useState<number | null>(null);

  useEffect(() => {
    if (forceFilter) {
      setFilter(forceFilter);
      return;
    }
    setFilter(studioBandToContestAge(ageBand));
  }, [ageBand, forceFilter]);

  const items = useMemo(
    () => filterGallery(winningGallery, filter),
    [filter],
  );

  const openAt = useCallback((id: string) => {
    const idx = items.findIndex((item) => item.id === id);
    if (idx >= 0) setLightboxIndex(idx);
  }, [items]);

  if (mode === "strip") {
    return (
      <section
        className={`animate-rise rounded-2xl border border-[var(--line)] bg-white/75 px-4 py-4 ${className}`}
        aria-label={t(galleryCopy.stripTitle)}
      >
        <div className="mb-3 flex flex-wrap items-end justify-between gap-2">
          <div>
            <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
              {t(galleryCopy.stripTitle)}
            </h2>
            <p className="mt-1 text-xs text-[var(--muted)]">
              {t(galleryCopy.tipBar)}
            </p>
          </div>
          <StaticLink
            href="/gallery/"
            className="text-xs font-semibold text-[var(--teal-dark)] hover:underline"
          >
            {t(galleryCopy.openGallery)} →
          </StaticLink>
        </div>

        {items.length === 0 ? (
          <p className="text-sm text-[var(--muted)]">{t(galleryCopy.stripEmpty)}</p>
        ) : (
          <div className="flex gap-3 overflow-x-auto pb-1">
            {items.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => openAt(item.id)}
                className="w-[148px] shrink-0 overflow-hidden rounded-xl border border-[var(--line)] bg-[#eef4f3] text-left transition hover:border-[var(--teal)]"
              >
                <div className="flex h-28 items-center justify-center p-2">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img
                    src={item.src}
                    alt={awardLabel(item, locale)}
                    className="max-h-full max-w-full object-contain"
                    loading="lazy"
                  />
                </div>
                <p className="truncate px-2 pb-2 text-[11px] font-medium text-[var(--navy)]">
                  {awardLabel(item, locale)}
                </p>
              </button>
            ))}
          </div>
        )}

        {lightboxIndex !== null && (
          <Lightbox
            items={items}
            index={lightboxIndex}
            onClose={() => setLightboxIndex(null)}
            onIndex={setLightboxIndex}
          />
        )}
      </section>
    );
  }

  return (
    <div className={`mx-auto max-w-5xl space-y-8 ${className}`}>
      <header className="animate-rise">
        <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[var(--teal-dark)]">
          {t(galleryCopy.resources)}
        </p>
        <h1 className="mt-2 font-[family-name:var(--font-display)] text-3xl text-[var(--navy)] sm:text-4xl">
          {t(galleryCopy.title)}
        </h1>
        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[var(--muted)] sm:text-base">
          {t(galleryCopy.subtitle)}
        </p>
        <p className="mt-4 rounded-xl bg-[var(--sky)]/80 px-4 py-3 text-sm leading-relaxed text-[var(--navy)]">
          {t(galleryCopy.tipBar)}
        </p>
        <label className="mt-4 flex flex-wrap items-center gap-2 text-sm text-[var(--muted)] md:hidden">
          <span>{t(galleryCopy.yourAge)}</span>
          <select
            value={ageBand}
            onChange={(e) => setAgeBand(e.target.value as StudioAgeBand)}
            className="rounded-full border border-[var(--line)] bg-white px-3 py-1.5 text-sm font-medium text-[var(--navy)]"
          >
            {STUDIO_BANDS.map((band) => (
              <option key={band} value={band}>
                {t(uiCopy.ageBands[band])}
              </option>
            ))}
          </select>
        </label>
      </header>

      <div
        className="animate-rise delay-1 flex flex-wrap gap-2"
        role="group"
        aria-label={t(galleryCopy.title)}
      >
        {contestAgeFilters.map((key) => {
          const label =
            key === "all"
              ? t(galleryCopy.filterAll)
              : t(galleryCopy.filters[key as ContestAgeGroup]);
          const active = filter === key;
          return (
            <button
              key={key}
              type="button"
              onClick={() => setFilter(key)}
              className={`rounded-full px-3.5 py-1.5 text-sm font-semibold transition ${
                active
                  ? "bg-[var(--navy)] text-white"
                  : "border border-[var(--line)] bg-white/80 text-[var(--muted)] hover:text-[var(--navy)]"
              }`}
            >
              {label}
            </button>
          );
        })}
      </div>

      <div className="animate-rise delay-2 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {items.map((item) => (
          <GalleryCard
            key={item.id}
            item={item}
            onOpen={() => openAt(item.id)}
          />
        ))}
      </div>

      {lightboxIndex !== null && (
        <Lightbox
          items={items}
          index={lightboxIndex}
          onClose={() => setLightboxIndex(null)}
          onIndex={setLightboxIndex}
        />
      )}
    </div>
  );
}
