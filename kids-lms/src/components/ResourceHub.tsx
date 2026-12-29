"use client";

import { useMemo, useState } from "react";
import {
  hubUiCopy,
  itemDesc,
  itemHref,
  itemMatchesAge,
  itemPrompts,
  itemTitle,
  moreCount,
  moreItems,
  mustSeeCount,
  mustSeeItems,
  resolveHubItems,
  rulesItems,
  rulesSourceNote,
  rulesTitle,
  contestPageUrl,
  sessionResourceIds,
  teacherOnlyCount,
  teacherOnlyItems,
  templatesForAge,
  type HubItem,
} from "@/lib/resources";
import { contestAgeFilters, type ContestAgeGroup } from "@/lib/gallery";
import { useAppUi } from "@/lib/i18n";
import { useStudentAuth } from "@/lib/studentAuth";
import { StaticLink } from "./StaticLink";

function ExternalLink({
  href,
  children,
  className,
}: {
  href: string;
  children: React.ReactNode;
  className?: string;
}) {
  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      className={className}
    >
      {children}
    </a>
  );
}

function formatLabel(format: string, locale: "vi" | "en"): string {
  if (locale !== "vi") return format;
  const map: Record<string, string> = {
    Article: "Bài viết",
    Video: "Video",
    Interactive: "Tương tác",
    Gallery: "Phòng tranh",
    Database: "Cơ sở dữ liệu",
  };
  return map[format] ?? format;
}

function agesLabel(ages: string[] | undefined, locale: "vi" | "en"): string {
  return (ages ?? [])
    .map((age) => (locale === "vi" && age === "All" ? "Mọi lứa tuổi" : age))
    .join(" · ");
}

function ResourceCard({ item }: { item: HubItem }) {
  const { t, locale } = useAppUi();
  const prompts = itemPrompts(item, locale);
  return (
    <li>
      <ExternalLink
        href={itemHref(item, locale)}
        className="block rounded-xl border border-[var(--line)] bg-white/80 px-4 py-3 transition hover:border-[var(--teal)] hover:bg-[var(--mint)]"
      >
        <span className="text-sm font-semibold text-[var(--navy)]">
          {itemTitle(item, locale)}
        </span>
        <span className="mt-1 block text-xs leading-relaxed text-[var(--muted)]">
          {itemDesc(item, locale)}
        </span>
        <span className="mt-1.5 flex flex-wrap gap-2 text-[10px] font-medium uppercase tracking-wide text-[var(--teal-dark)]">
          <span>{formatLabel(item.format, locale)}</span>
          <span>{agesLabel(item.ages, locale)}</span>
        </span>
        <span className="mt-1.5 block text-[11px] font-medium text-[var(--teal-dark)]">
          {t(hubUiCopy.openExternal)} →
        </span>
      </ExternalLink>
      {prompts.length > 0 ? (
        <div className="mt-2 rounded-xl bg-[var(--sky)]/50 px-3 py-2">
          <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            {t(hubUiCopy.prompts)}
          </p>
          <ul className="mt-1 list-disc space-y-1 pl-4 text-xs leading-5 text-[var(--ink)]">
            {prompts.map((p, i) => (
              <li key={i}>{p}</li>
            ))}
          </ul>
        </div>
      ) : null}
    </li>
  );
}

function LinkList({ items }: { items: HubItem[] }) {
  if (items.length === 0) {
    return (
      <p className="mt-3 text-sm text-[var(--muted)]">—</p>
    );
  }
  return (
    <ul className="mt-4 space-y-3">
      {items.map((item) => (
        <ResourceCard key={item.id} item={item} />
      ))}
    </ul>
  );
}

function filterByAge(
  items: HubItem[],
  filter: ContestAgeGroup | "all",
): HubItem[] {
  return items.filter((i) => itemMatchesAge(i, filter));
}

export function ResourceHub() {
  const { t, locale } = useAppUi();
  const { isAdmin } = useStudentAuth();
  const [filter, setFilter] = useState<ContestAgeGroup | "all">("all");

  const mustSeeFiltered = useMemo(
    () => filterByAge(mustSeeItems, filter),
    [filter],
  );
  const moreFiltered = useMemo(() => filterByAge(moreItems, filter), [filter]);
  const teacherFiltered = useMemo(
    () => filterByAge(teacherOnlyItems, filter),
    [filter],
  );

  return (
    <div className="mx-auto max-w-3xl space-y-12">
      <header className="animate-rise">
        <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[var(--teal-dark)]">
          {t(hubUiCopy.nav)}
        </p>
        <h1 className="mt-2 font-[family-name:var(--font-display)] text-3xl text-[var(--navy)] sm:text-4xl">
          {t(hubUiCopy.title)}
        </h1>
        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[var(--muted)] sm:text-base">
          {t(hubUiCopy.subtitle)}
        </p>
        <p className="mt-4 text-sm font-semibold text-[var(--navy)]">
          {filter === "all" ? mustSeeCount : mustSeeFiltered.length}{" "}
          {t(hubUiCopy.countLabel)}
          {" · "}
          {filter === "all" ? moreCount : moreFiltered.length}{" "}
          {t(hubUiCopy.moreCountLabel)}
          {isAdmin
            ? ` · ${filter === "all" ? teacherOnlyCount : teacherFiltered.length} ${t(hubUiCopy.teacherOnly)}`
            : null}
        </p>

        <div
          className="mt-5 flex flex-wrap gap-2"
          role="group"
          aria-label={t(hubUiCopy.title)}
        >
          {contestAgeFilters.map((key) => {
            const label =
              key === "all" ? t(hubUiCopy.filterAll) : key;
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
      </header>

      <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/85 px-5 py-5">
        <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
          {rulesTitle(locale)}
        </h2>
        <ol className="mt-4 list-decimal space-y-2 pl-5 text-sm leading-7 text-[var(--ink)]">
          {rulesItems(locale).map((rule, i) => (
            <li key={i}>{rule}</li>
          ))}
        </ol>
        <p className="mt-3 text-[11px] leading-relaxed text-[var(--muted)]">
          {rulesSourceNote(locale)}
        </p>
        <ExternalLink
          href={contestPageUrl}
          className="mt-3 inline-block text-sm font-semibold text-[var(--teal-dark)] hover:underline"
        >
          Global Canvas →
        </ExternalLink>
      </section>

      <section className="animate-rise">
        <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
          {t(hubUiCopy.mustSee)}
          <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
            ({mustSeeFiltered.length})
          </span>
        </h2>
        <p className="mt-2 text-sm text-[var(--muted)]">
          {t(hubUiCopy.mustSeeHint)}
        </p>
        <LinkList items={mustSeeFiltered} />
      </section>

      <details className="animate-rise group rounded-2xl border border-[var(--line)] bg-white/70 px-5 py-4">
        <summary className="cursor-pointer list-none font-[family-name:var(--font-display)] text-xl text-[var(--navy)] marker:content-none [&::-webkit-details-marker]:hidden">
          <span className="flex flex-wrap items-baseline justify-between gap-2">
            <span>
              {t(hubUiCopy.more)}
              <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
                ({moreFiltered.length})
              </span>
            </span>
            <span className="text-xs font-sans font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)] group-open:hidden">
              {locale === "vi" ? "Mở" : "Open"} →
            </span>
            <span className="hidden text-xs font-sans font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)] group-open:inline">
              {locale === "vi" ? "Thu gọn" : "Close"}
            </span>
          </span>
        </summary>
        <p className="mt-2 text-sm text-[var(--muted)]">
          {t(hubUiCopy.moreHint)}
        </p>
        <LinkList items={moreFiltered} />
      </details>

      {isAdmin ? (
        <section className="animate-rise rounded-2xl border border-dashed border-[var(--line)] bg-[var(--sky)]/40 px-5 py-5">
          <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            {t(hubUiCopy.teacherOnly)}
            <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
              ({teacherFiltered.length})
            </span>
          </h2>
          <p className="mt-2 text-sm text-[var(--muted)]">
            {t(hubUiCopy.teacherOnlyHint)}
          </p>
          <LinkList items={teacherFiltered} />
        </section>
      ) : null}

      <TemplatesBlock filter={filter} />
    </div>
  );
}

function TemplatesBlock({
  filter,
}: {
  filter: ContestAgeGroup | "all";
}) {
  const { t, locale } = useAppUi();
  const templates = templatesForAge(filter);
  if (!templates.length) return null;
  const single = templates.length === 1;
  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-5 py-5">
      <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
        {t(hubUiCopy.templates)}
        {single ? (
          <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
            ({templates[0].age})
          </span>
        ) : null}
      </h2>
      <div className="mt-4 space-y-5">
        {templates.map((tpl) => (
          <div key={tpl.age}>
            {single ? null : (
              <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                {tpl.age}
              </p>
            )}
            <div className={`grid gap-3 sm:grid-cols-2 ${single ? "" : "mt-2"}`}>
              <div className="rounded-xl bg-white/80 px-4 py-3">
                <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                  {locale === "vi" ? "Giới thiệu tác giả" : "About the Artist"} · {locale === "vi" ? tpl.nameVi : tpl.nameEn}
                </p>
                <p className="mt-2 text-sm leading-relaxed text-[var(--ink)]">
                  {locale === "vi" ? tpl.artistVi : tpl.artistEn}
                </p>
              </div>
              <div className="rounded-xl bg-white/80 px-4 py-3">
                <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
                  {locale === "vi" ? "Giới thiệu tác phẩm" : "About the Artwork"}
                </p>
                <p className="mt-2 text-sm leading-relaxed text-[var(--ink)]">
                  {locale === "vi" ? tpl.artworkVi : tpl.artworkEn}
                </p>
              </div>
            </div>
          </div>
        ))}
      </div>
    </section>
  );
}

/** Compact bank embedded in a lesson — full shortlist order, no age filter. */
export function SessionResourceBank({ sessionNumber }: { sessionNumber: number }) {
  const { t, locale } = useAppUi();
  const ids = sessionResourceIds[sessionNumber] ?? [];
  const items = resolveHubItems(ids);
  if (items.length === 0) return null;

  const linkWord =
    locale === "en"
      ? items.length === 1
        ? "link"
        : "links"
      : t(hubUiCopy.linkCountLabel);
  const summaryLabel = `${t(hubUiCopy.sessionBank)} · ${items.length} ${linkWord}`;

  return (
    <details className="animate-rise group rounded-2xl border border-[var(--line)] bg-white/75 px-4 py-4">
      <summary className="cursor-pointer list-none marker:content-none [&::-webkit-details-marker]:hidden">
        <span className="flex flex-wrap items-center justify-between gap-2">
          <span className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            {summaryLabel}
          </span>
          <span
            aria-hidden
            className="text-sm font-semibold text-[var(--teal-dark)] transition group-open:rotate-180"
          >
            ▾
          </span>
        </span>
      </summary>
      <div className="mt-3 flex justify-end">
        <StaticLink
          href="/resources/"
          className="text-xs font-semibold text-[var(--teal-dark)] hover:underline"
        >
          {t(hubUiCopy.title)} →
        </StaticLink>
      </div>
      <LinkList items={items} />
    </details>
  );
}
