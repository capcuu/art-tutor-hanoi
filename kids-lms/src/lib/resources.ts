import hub from "../../data/global-canvas-resources.json";
import type { ContestAgeGroup, LocalizedString } from "./types";
import type { StudioAgeBand } from "./gallery";

export type ResourceLang = "VI" | "EN" | "Both";
export type ResourceFormat = string;

export type HubItem = {
  id: string;
  titleVi: string;
  titleEn: string;
  url: string;
  urlEn?: string;
  lang: string;
  format: string;
  ages: string[];
  descVi: string;
  descEn: string;
  promptsVi?: string[];
  promptsEn?: string[];
  engineer?: string;
};

export type HubSectionKey = keyof typeof hub.evergreen.sections;

const season2027 = hub.seasons["2027"];

export const resourceHubMeta = hub.meta;
export const resourceEvergreen = hub.evergreen;
export const resourceSeason2027 = season2027;

export const hubSectionKeys = Object.keys(
  hub.evergreen.sections,
) as HubSectionKey[];

export function sectionTitle(
  key: HubSectionKey,
  locale: "vi" | "en",
): string {
  const section = hub.evergreen.sections[key];
  return locale === "vi" ? section.titleVi : section.titleEn;
}

export function sectionItems(key: HubSectionKey): HubItem[] {
  return hub.evergreen.sections[key].items as HubItem[];
}

export function allEvergreenItems(): HubItem[] {
  return hubSectionKeys.flatMap((key) => sectionItems(key));
}

export function seasonLinks(): HubItem[] {
  return season2027.links as HubItem[];
}

/** All primary hub link slots (evergreen items + season links) = 59. */
export function allPrimaryItems(): HubItem[] {
  return [...allEvergreenItems(), ...seasonLinks()];
}

export const primaryLinkCount = allPrimaryItems().length;

export function getHubItemById(id: string): HubItem | undefined {
  return allPrimaryItems().find((item) => item.id === id);
}

export function resolveHubItems(ids: string[]): HubItem[] {
  return ids
    .map((id) => getHubItemById(id))
    .filter((item): item is HubItem => Boolean(item));
}

/** Session banks cite JSON ids only — never hardcoded URLs. */
export const sessionResourceIds: Record<number, string[]> = {
  1: seasonLinks().map((l) => l.id),
  2: sectionItems("dswfWildlife").map((i) => i.id),
  4: sectionItems("media").map((i) => i.id),
};

export function itemMatchesAge(
  item: HubItem,
  contestAge: ContestAgeGroup | "all",
): boolean {
  if (contestAge === "all") return true;
  if (!item.ages?.length) return true;
  if (item.ages.includes("All")) return true;
  return item.ages.includes(contestAge);
}

export function studioBandToFilter(
  band: StudioAgeBand | null | undefined,
): ContestAgeGroup | "all" {
  if (!band) return "all";
  if (band === "6-9") return "4–7";
  if (band === "10-14") return "8–11";
  return "12–16";
}

export function itemHref(item: HubItem, locale: "vi" | "en"): string {
  if (locale === "en" && item.urlEn) return item.urlEn;
  return item.url;
}

export function itemTitle(item: HubItem, locale: "vi" | "en"): string {
  return locale === "vi" ? item.titleVi : item.titleEn;
}

export function itemDesc(item: HubItem, locale: "vi" | "en"): string {
  return locale === "vi" ? item.descVi : item.descEn;
}

export function itemPrompts(
  item: HubItem,
  locale: "vi" | "en",
): string[] {
  const list = locale === "vi" ? item.promptsVi : item.promptsEn;
  return list ?? [];
}

export function groupSeasonByEngineer(
  items: HubItem[],
): { engineer: string; items: HubItem[] }[] {
  const order: string[] = [];
  const map = new Map<string, HubItem[]>();
  for (const item of items) {
    const key = item.engineer || "Other";
    if (!map.has(key)) {
      map.set(key, []);
      order.push(key);
    }
    map.get(key)!.push(item);
  }
  return order.map((engineer) => ({
    engineer,
    items: map.get(engineer)!,
  }));
}

export const hubUiCopy = {
  title: {
    vi: "Resource Hub",
    en: "Resource Hub",
  } satisfies LocalizedString,
  nav: {
    vi: "Resource Hub",
    en: "Resource Hub",
  } satisfies LocalizedString,
  subtitle: {
    vi: "Tài liệu Global Canvas — lớp Evergreen dùng lại hằng năm và mùa 2027 Ecosystem Engineers. Đọc để hiểu; không chép tranh.",
    en: "Global Canvas resources — evergreen layer plus 2027 Ecosystem Engineers. Read to learn; never copy artworks.",
  } satisfies LocalizedString,
  evergreen: {
    vi: "Lớp Evergreen",
    en: "Evergreen layer",
  } satisfies LocalizedString,
  season: {
    vi: "Mùa 2027 · Ecosystem Engineers",
    en: "Season 2027 · Ecosystem Engineers",
  } satisfies LocalizedString,
  filterAll: { vi: "Tất cả", en: "All" } satisfies LocalizedString,
  openExternal: {
    vi: "Mở link",
    en: "Open link",
  } satisfies LocalizedString,
  prompts: {
    vi: "Gợi ý vẽ",
    en: "Drawing prompts",
  } satisfies LocalizedString,
  templates: {
    vi: "Mẫu About the Artist / Artwork",
    en: "About the Artist / Artwork templates",
  } satisfies LocalizedString,
  countLabel: {
    vi: "đường dẫn",
    en: "links",
  } satisfies LocalizedString,
  sessionBank: {
    vi: "Tài liệu buổi này",
    en: "Session resources",
  } satisfies LocalizedString,
};

/** Official judging criteria (Individual) — T&C 11. */
export const judgingCriteriaFromHub: LocalizedString[] = [
  {
    vi: "Chất lượng kỹ thuật",
    en: "Technical quality",
  },
  {
    vi: "Bố cục",
    en: "Composition",
  },
  {
    vi: "Diễn giải thông minh chủ đề",
    en: "Intelligent theme interpretation",
  },
  {
    vi: "Sáng tạo",
    en: "Creativity",
  },
];

export function rulesTitle(locale: "vi" | "en"): string {
  const rules = hub.evergreen.rules;
  return locale === "vi" ? rules.titleVi : rules.titleEn;
}

export function rulesItems(locale: "vi" | "en"): string[] {
  const rules = hub.evergreen.rules;
  return locale === "vi" ? rules.itemsVi : rules.itemsEn;
}

export function rulesSourceNote(locale: "vi" | "en"): string {
  if (locale === "en") {
    return "Source: Global Canvas 2027 Terms & Conditions";
  }
  return hub.evergreen.rules.sourceNote;
}

export function templatesForAge(age: ContestAgeGroup | "all") {
  if (age === "all") return hub.evergreen.templates;
  return hub.evergreen.templates.filter((t) => t.age === age);
}

export const individualEntryUrl =
  "https://davidshepherd.org/individual-entry/";

export const contestPageUrl =
  season2027.officialPages?.main ??
  "https://davidshepherd.org/wildlife-art/competitions/global-canvas/";

export const termsPageUrl =
  season2027.officialPages?.terms ??
  "https://davidshepherd.org/wildlife-art/competitions/global-canvas/terms-and-conditions/";
