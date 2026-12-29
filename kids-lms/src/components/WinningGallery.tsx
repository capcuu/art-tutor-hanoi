"use client";

import { useCallback, useMemo, useState } from "react";
import {
  awardLabel,
  contestAgeFilters,
  filterGallery,
  galleryCopy,
  studyTip,
  type ContestAgeGroup,
  type GalleryFilter,
  type GalleryItem,
  winningGallery,
} from "@/lib/gallery";
import { useAppUi } from "@/lib/i18n";
import { ArtworkLightbox, type LightboxSlide } from "./ArtworkLightbox";
import { StaticLink } from "./StaticLink";

type Props = {
  /** Compact horizontal strip for session pages */
  mode?: "full" | "strip";
  /** When set, both modes stay on this filter. Otherwise the default is "all". */
  forceFilter?: GalleryFilter;
  className?: string;
};

function AgeFilterRow({
  filter,
  onChange,
  compact = false,
}: {
  filter: GalleryFilter;
  onChange: (key: GalleryFilter) => void;
  compact?: boolean;
}) {
  const { t } = useAppUi();
  return (
    <div
      className={
        compact
          ? "mb-3 flex flex-wrap gap-1.5"
          : "animate-rise delay-1 flex flex-wrap gap-2"
      }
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
            onClick={() => onChange(key)}
            className={`rounded-full font-semibold transition ${
              compact ? "px-2.5 py-1 text-xs" : "px-3.5 py-1.5 text-sm"
            } ${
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
  const { t, locale } = useAppUi();
  const [picked, setPicked] = useState<GalleryFilter>("all");
  const filter = forceFilter ?? picked;
  const [lightboxIndex, setLightboxIndex] = useState<number | null>(null);

  const pickFilter = (key: GalleryFilter) => {
    if (forceFilter) return;
    setPicked(key);
  };

  const items = useMemo(
    () => filterGallery(winningGallery, filter),
    [filter],
  );

  const slides: LightboxSlide[] = useMemo(
    () =>
      items.map((item) => ({
        id: item.id,
        src: item.src,
        title: awardLabel(item, locale),
        credit: item.credit,
        caption: studyTip(item, locale),
        tip: t(galleryCopy.tipBar),
      })),
    [items, locale, t],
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

        <AgeFilterRow filter={filter} onChange={pickFilter} compact />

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
          <ArtworkLightbox
            items={slides}
            index={lightboxIndex}
            onClose={() => setLightboxIndex(null)}
            onIndex={setLightboxIndex}
            closeLabel={`${t(galleryCopy.close)} · Esc`}
            prevLabel={t(galleryCopy.prev)}
            nextLabel={t(galleryCopy.next)}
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
      </header>

      <AgeFilterRow filter={filter} onChange={pickFilter} />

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
        <ArtworkLightbox
          items={slides}
          index={lightboxIndex}
          onClose={() => setLightboxIndex(null)}
          onIndex={setLightboxIndex}
          closeLabel={`${t(galleryCopy.close)} · Esc`}
          prevLabel={t(galleryCopy.prev)}
          nextLabel={t(galleryCopy.next)}
        />
      )}
    </div>
  );
}
