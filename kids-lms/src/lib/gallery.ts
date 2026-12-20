import resources from "@/data/global-canvas-resources.json";
import type { ContestAgeGroup, LocalizedString } from "./types";

export type { ContestAgeGroup };
export type StudioAgeBand = "6-9" | "10-14" | "15-18";
export type GalleryFilter = "all" | ContestAgeGroup;

export type GalleryItem = {
  id: string;
  src: string;
  ageGroup: ContestAgeGroup;
  awardVi: string;
  awardEn: string;
  year?: number;
  credit: string;
  studyTipVi: string;
  studyTipEn: string;
};

const season2027 = resources.seasons["2027"];

export const winningGallery: GalleryItem[] = season2027.gallery.map((item) => ({
  ...item,
  ageGroup: item.ageGroup as ContestAgeGroup,
}));

export const contestAgeFilters: GalleryFilter[] = [
  "all",
  "4–7",
  "8–11",
  "12–16",
];

/** Map studio LMS age band → closest Global Canvas individual age group. */
export function studioBandToContestAge(
  band: StudioAgeBand | null | undefined,
): ContestAgeGroup | "all" {
  if (!band) return "all";
  if (band === "6-9") return "4–7";
  if (band === "10-14") return "8–11";
  return "12–16";
}

export function filterGallery(
  items: GalleryItem[],
  filter: GalleryFilter,
): GalleryItem[] {
  if (filter === "all") return items;
  return items.filter((item) => item.ageGroup === filter);
}

export function awardLabel(item: GalleryItem, locale: "vi" | "en"): string {
  return locale === "vi" ? item.awardVi : item.awardEn;
}

export function studyTip(item: GalleryItem, locale: "vi" | "en"): string {
  return locale === "vi" ? item.studyTipVi : item.studyTipEn;
}

export const galleryCopy = {
  title: {
    vi: "Phòng tranh đoạt giải",
    en: "Winning artworks gallery",
  } satisfies LocalizedString,
  nav: {
    vi: "Phòng tranh đoạt giải",
    en: "Winning gallery",
  } satisfies LocalizedString,
  kicker: {
    vi: "Phòng tranh",
    en: "Gallery",
  } satisfies LocalizedString,
  resources: {
    vi: "Tài liệu",
    en: "Resources",
  } satisfies LocalizedString,
  subtitle: {
    vi: "Tranh cá nhân thắng cuộc Global Canvas — học bố cục, màu và cách kể chuyện. Không chép lại.",
    en: "Global Canvas individual winners — study composition, color, and storytelling. Never copy.",
  } satisfies LocalizedString,
  tipBar: {
    vi: "Xem để học bố cục, màu sắc và cách kể chuyện — tuyệt đối không chép lại tranh",
    en: "Study composition, color and storytelling — never copy.",
  } satisfies LocalizedString,
  stripTitle: {
    vi: "Tranh đoạt giải tham khảo",
    en: "Winning artwork references",
  } satisfies LocalizedString,
  stripEmpty: {
    vi: "Chưa có tranh cho bảng tuổi này.",
    en: "No artworks for this age band yet.",
  } satisfies LocalizedString,
  openGallery: {
    vi: "Xem cả phòng tranh",
    en: "Open full gallery",
  } satisfies LocalizedString,
  filterAll: { vi: "Tất cả", en: "All" } satisfies LocalizedString,
  filters: {
    "4–7": { vi: "4–7", en: "4–7" },
    "8–11": { vi: "8–11", en: "8–11" },
    "12–16": { vi: "12–16", en: "12–16" },
  } as Record<ContestAgeGroup, LocalizedString>,
  close: { vi: "Đóng", en: "Close" } satisfies LocalizedString,
  prev: { vi: "Trước", en: "Previous" } satisfies LocalizedString,
  next: { vi: "Sau", en: "Next" } satisfies LocalizedString,
  yourAge: {
    vi: "Bảng tuổi thi",
    en: "Contest age band",
  } satisfies LocalizedString,
} as const;
