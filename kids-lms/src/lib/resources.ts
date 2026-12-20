import hub from "../../data/global-canvas-resources.json";
import shortlist from "../../data/nen-xem-shortlist.json";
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
export const resourceShortlist = shortlist;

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

/** Full catalog (evergreen + season) — kept for id lookup; hub UI uses shortlist. */
export function allPrimaryItems(): HubItem[] {
  return [...allEvergreenItems(), ...seasonLinks()];
}

export const catalogLinkCount = allPrimaryItems().length;

export function getHubItemById(id: string): HubItem | undefined {
  return allPrimaryItems().find((item) => item.id === id);
}

export function resolveHubItems(ids: string[]): HubItem[] {
  return ids
    .map((id) => getHubItemById(id))
    .filter((item): item is HubItem => Boolean(item));
}

/** Teacher-curated shortlist — student hub + per-session banks. */
export const mustSeeIds = shortlist.mustSee as string[];
export const moreIds = shortlist.more as string[];
export const teacherOnlyIds = shortlist.teacherOnly as string[];

export const mustSeeItems = resolveHubItems(mustSeeIds);
export const moreItems = resolveHubItems(moreIds);
export const teacherOnlyItems = resolveHubItems(teacherOnlyIds);

export const mustSeeCount = mustSeeItems.length;
export const moreCount = moreItems.length;
export const teacherOnlyCount = teacherOnlyItems.length;

/** @deprecated Prefer mustSeeCount; kept for older call sites. */
export const primaryLinkCount = mustSeeCount;

const sessionKeyByNumber: Record<number, keyof typeof shortlist.sessions> = {
  0: "session-intro",
  1: "session-1",
  2: "session-2",
  3: "session-3",
  4: "session-4",
  5: "session-5",
  6: "session-6",
};

/** Session banks cite shortlist ids only — never hardcoded URLs. */
export const sessionResourceIds: Record<number, string[]> = Object.fromEntries(
  Object.entries(sessionKeyByNumber).map(([num, key]) => [
    Number(num),
    shortlist.sessions[key] as string[],
  ]),
) as Record<number, string[]>;

export const sessionsWithResourceBank = new Set(
  Object.keys(sessionResourceIds).map(Number),
);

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
    vi: "Thư viện tài liệu",
    en: "Resource Hub",
  } satisfies LocalizedString,
  nav: {
    vi: "Thư viện tài liệu",
    en: "Resource Hub",
  } satisfies LocalizedString,
  kicker: {
    vi: "Tài liệu",
    en: "Hub",
  } satisfies LocalizedString,
  subtitle: {
    vi: "Danh sách cô giáo chọn cho một bài dự thi Global Canvas. Đọc để hiểu; không chép tranh.",
    en: "Teacher-curated links for one Global Canvas entry. Read to learn; never copy artworks.",
  } satisfies LocalizedString,
  mustSee: {
    vi: "Nên xem",
    en: "Must see",
  } satisfies LocalizedString,
  mustSeeHint: {
    vi: "Ưu tiên xem các link này trước khi chọn chủ đề và vẽ.",
    en: "Start here before picking a theme and drawing.",
  } satisfies LocalizedString,
  more: {
    vi: "Xem thêm",
    en: "More resources",
  } satisfies LocalizedString,
  moreHint: {
    vi: "Tuỳ chọn nếu cần thêm ý tưởng hoặc kỹ thuật — không bắt buộc.",
    en: "Optional extras for ideas or technique — not required.",
  } satisfies LocalizedString,
  teacherOnly: {
    vi: "Chỉ giáo viên",
    en: "Teacher only",
  } satisfies LocalizedString,
  teacherOnlyHint: {
    vi: "Tài liệu tham chiếu cho giáo viên / phụ huynh — học sinh không cần mở.",
    en: "Reference links for teachers/parents — students can skip these.",
  } satisfies LocalizedString,
  evergreen: {
    vi: "Tài liệu dùng chung",
    en: "Evergreen layer",
  } satisfies LocalizedString,
  season: {
    vi: "Mùa 2027 · Loài kỹ sư hệ sinh thái",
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
    vi: "Mẫu Giới thiệu tác giả / tác phẩm",
    en: "About the Artist / Artwork templates",
  } satisfies LocalizedString,
  countLabel: {
    vi: "nên xem",
    en: "must-see",
  } satisfies LocalizedString,
  moreCountLabel: {
    vi: "xem thêm",
    en: "more",
  } satisfies LocalizedString,
  linkCountLabel: {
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
  return "Nguồn: điều khoản cuộc thi Global Canvas 2027 (https://davidshepherd.org/wildlife-art/competitions/global-canvas/terms-and-conditions/). Các mục có dấu * là quy tắc của lớp học (dựa trên điều 4–5) chứ không phải câu chữ nguyên văn của BTC.";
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

export const briefPageUrl =
  season2027.officialPages?.brief ??
  "https://davidshepherd.org/wildlife-art/competitions/global-canvas/#competitiontheme";
