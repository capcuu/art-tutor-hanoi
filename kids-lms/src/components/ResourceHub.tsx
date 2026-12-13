"use client";

import {
  linksByGroup,
  resourceHubCopy,
  resourceLinkCount,
  resourceLinks,
  session1DrawingPrompts,
  type ResourceLink,
} from "@/data/resource-hub";
import { useAppUi } from "@/lib/i18n";

function LinkList({ items }: { items: ResourceLink[] }) {
  const { t } = useAppUi();
  if (items.length === 0) return null;
  return (
    <ul className="mt-4 space-y-2.5">
      {items.map((item) => (
        <li key={item.id}>
          <a
            href={item.url}
            target="_blank"
            rel="noreferrer"
            className="block rounded-xl border border-[var(--line)] bg-white/80 px-4 py-3 transition hover:border-[var(--teal)] hover:bg-[var(--mint)]"
          >
            <span className="text-sm font-semibold text-[var(--navy)]">
              {t(item.title)}
            </span>
            {item.note ? (
              <span className="mt-1 block text-xs leading-relaxed text-[var(--muted)]">
                {t(item.note)}
              </span>
            ) : null}
            <span className="mt-1.5 block text-[11px] font-medium text-[var(--teal-dark)]">
              {t(resourceHubCopy.openExternal)} →
            </span>
          </a>
        </li>
      ))}
    </ul>
  );
}

function Section({
  title,
  items,
}: {
  title: string;
  items: ResourceLink[];
}) {
  if (items.length === 0) return null;
  return (
    <section className="animate-rise">
      <h2 className="font-[family-name:var(--font-display)] text-2xl text-[var(--navy)]">
        {title}
        <span className="ml-2 text-sm font-sans font-medium text-[var(--muted)]">
          ({items.length})
        </span>
      </h2>
      <LinkList items={items} />
    </section>
  );
}

export function ResourceHub() {
  const { t } = useAppUi();
  return (
    <div className="mx-auto max-w-3xl space-y-12">
      <header className="animate-rise">
        <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[var(--teal-dark)]">
          {t(resourceHubCopy.nav)}
        </p>
        <h1 className="mt-2 font-[family-name:var(--font-display)] text-3xl text-[var(--navy)] sm:text-4xl">
          {t(resourceHubCopy.title)}
        </h1>
        <p className="mt-3 max-w-2xl text-sm leading-relaxed text-[var(--muted)] sm:text-base">
          {t(resourceHubCopy.subtitle)}
        </p>
        <p className="mt-4 text-sm font-semibold text-[var(--navy)]">
          {resourceLinkCount} {t(resourceHubCopy.countLabel)}
        </p>
      </header>

      <section className="animate-rise rounded-2xl border border-[var(--line)] bg-[var(--sky)]/50 px-5 py-5">
        <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
          {t(resourceHubCopy.promptsTitle)}
        </h2>
        <ol className="mt-4 list-decimal space-y-3 pl-5 text-sm leading-7 text-[var(--ink)]">
          {session1DrawingPrompts.map((p, i) => (
            <li key={i}>{t(p)}</li>
          ))}
        </ol>
      </section>

      <Section
        title={t(resourceHubCopy.sectionEcosystem)}
        items={linksByGroup("ecosystem")}
      />
      <Section
        title={t(resourceHubCopy.sectionSpecies)}
        items={linksByGroup("species")}
      />
      <Section
        title={t(resourceHubCopy.sectionMaterials)}
        items={linksByGroup("materials")}
      />
      <Section
        title={t(resourceHubCopy.sectionContest)}
        items={linksByGroup("contest")}
      />
      <Section
        title={t(resourceHubCopy.sectionHowto)}
        items={linksByGroup("howto")}
      />

      <p className="text-xs text-[var(--muted)]">
        Total indexed: {resourceLinks.length}
      </p>
    </div>
  );
}

/** Compact bank embedded in a lesson page. */
export function SessionResourceBank({ sessionNumber }: { sessionNumber: number }) {
  const { t } = useAppUi();
  const items = resourceLinks.filter((l) => l.sessions.includes(sessionNumber));
  if (items.length === 0) return null;

  return (
    <section className="animate-rise rounded-2xl border border-[var(--line)] bg-white/75 px-4 py-5">
      <div className="flex flex-wrap items-end justify-between gap-2">
        <div>
          <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
            {t(resourceHubCopy.nav)}
          </h2>
          <p className="mt-1 text-xs text-[var(--muted)]">
            {items.length} {t(resourceHubCopy.countLabel)}
          </p>
        </div>
        <a
          href="/resources/"
          className="text-xs font-semibold text-[var(--teal-dark)] hover:underline"
        >
          {t(resourceHubCopy.title)} →
        </a>
      </div>
      {sessionNumber === 1 ? (
        <ol className="mt-4 list-decimal space-y-2 pl-5 text-sm leading-6 text-[var(--ink)]">
          {session1DrawingPrompts.map((p, i) => (
            <li key={i}>{t(p)}</li>
          ))}
        </ol>
      ) : null}
      <LinkList items={items.slice(0, sessionNumber === 1 ? 19 : items.length)} />
    </section>
  );
}
