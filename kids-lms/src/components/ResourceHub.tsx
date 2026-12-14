"use client";

import { useEffect, useMemo, useState } from "react";
import {
  allPrimaryItems,
  contestPageUrl,
  groupSeasonByEngineer,
  hubSectionKeys,
  hubUiCopy,
  itemDesc,
  itemHref,
  itemMatchesAge,
  itemPrompts,
  itemTitle,
  primaryLinkCount,
  resolveHubItems,
  resourceSeason2027,
  rulesItems,
  rulesSourceNote,
  rulesTitle,
  seasonLinks,
  sectionItems,
  sectionTitle,
  sessionResourceIds,
  studioBandToFilter,
  templatesForAge,
  type HubItem,
} from "@/lib/resources";
import { contestAgeFilters, type ContestAgeGroup } from "@/lib/gallery";
import { useAppUi } from "@/lib/i18n";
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
          <span>{item.format}</span>
          <span>{item.ages?.join(" · ")}</span>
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

export function ResourceHub() {
  const { t, locale, ageBand } = useAppUi();
  const defaultFilter = studioBandToFilter(ageBand);
  const [filter, setFilter] = useState<ContestAgeGroup | "all">(defaultFilter);

  useEffect(() => {
    setFilter(studioBandToFilter(ageBand));
  }, [ageBand]);

  const filteredCount = useMemo(
    () => allPrimaryItems().filter((i) => itemMatchesAge(i, filter)).length,
    [filter],
  );

  const seasonGrouped = useMemo(() => {
    const filtered = seasonLinks().filter((i) => itemMatchesAge(i, filter));
    return groupSeasonByEngineer(filtered);
  }, [filter]);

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
          {primaryLinkCount} {t(hubUiCopy.countLabel)}
          {filter !== "all" ? ` · ${filteredCount} @ ${filter}` : null}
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

      <section className="animate-rise space-y-8">
        <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
          {t(hubUiCopy.evergreen)}
        </h2>
        {hubSectionKeys.map((key) => {
          const items = sectionItems(key).filter((i) =>
            itemMatchesAge(i, filter),
          );
          return (
            <div key={key}>
              <h3 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
                {sectionTitle(key, locale)}
                <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
                  ({items.length})
                </span>
              </h3>
              <LinkList items={items} />
            </div>
          );
        })}
      </section>

      <section className="animate-rise space-y-8">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
            {t(hubUiCopy.season)}
          </h2>
          <p className="mt-2 text-sm text-[var(--muted)]">
            {locale === "vi"
              ? resourceSeason2027.taglineVi
              : resourceSeason2027.tagline}
          </p>
        </div>
        {seasonGrouped.map((group) => (
          <div key={group.engineer}>
            <h3 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
              {group.engineer}
              <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
                ({group.items.length})
              </span>
            </h3>
            <LinkList items={group.items} />
          </div>
        ))}
      </section>

      <TemplatesBlock filter={filter} />
    </div>
  );
}

function TemplatesBlock({
  filter,
}: {
  filter: ContestAgeGroup | "all";
}) {
  const { t, locale, ageBand } = useAppUi();
  const age =
    filter === "all" ? studioBandToFilter(ageBand) : filter;
  const templates = templatesForAge(age === "all" ? "4–7" : age);
  if (!templates.length) return null;
  const tpl = templates[0];
  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-[var(--mint)]/70 px-5 py-5">
      <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
        {t(hubUiCopy.templates)}
        <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
          ({tpl.age})
        </span>
      </h2>
      <div className="mt-4 grid gap-3 sm:grid-cols-2">
        <div className="rounded-xl bg-white/80 px-4 py-3">
          <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            About the Artist · {locale === "vi" ? tpl.nameVi : tpl.nameEn}
          </p>
          <p className="mt-2 text-sm leading-relaxed text-[var(--ink)]">
            {locale === "vi" ? tpl.artistVi : tpl.artistEn}
          </p>
        </div>
        <div className="rounded-xl bg-white/80 px-4 py-3">
          <p className="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--teal-dark)]">
            About the Artwork
          </p>
          <p className="mt-2 text-sm leading-relaxed text-[var(--ink)]">
            {locale === "vi" ? tpl.artworkVi : tpl.artworkEn}
          </p>
        </div>
      </div>
    </section>
  );
}

/** Compact bank embedded in a lesson — resolves JSON ids only. */
export function SessionResourceBank({ sessionNumber }: { sessionNumber: number }) {
  const { t, locale, ageBand } = useAppUi();
  const ids = sessionResourceIds[sessionNumber] ?? [];
  const contestAge = studioBandToFilter(ageBand);
  const items = resolveHubItems(ids).filter((i) =>
    itemMatchesAge(i, contestAge),
  );
  if (items.length === 0) return null;

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/75 px-4 py-5">
      <div className="flex flex-wrap items-end justify-between gap-2">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            {t(hubUiCopy.sessionBank)}
          </h2>
          <p className="mt-1 text-xs text-[var(--muted)]">
            {items.length} {t(hubUiCopy.countLabel)}
          </p>
        </div>
        <StaticLink
          href="/resources/"
          className="text-xs font-semibold text-[var(--teal-dark)] hover:underline"
        >
          {t(hubUiCopy.title)} →
        </StaticLink>
      </div>
      <LinkList items={items} />
    </section>
  );
}
