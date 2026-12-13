import type { LocalizedString } from "@/lib/types";

export type ResourceLink = {
  id: string;
  url: string;
  title: LocalizedString;
  note?: LocalizedString;
  /** Studio sessions that surface this link (1, 2, 4, 6). Empty = hub-only. */
  sessions: number[];
  group: "ecosystem" | "species" | "materials" | "contest" | "howto";
};

export const resourceHubCopy = {
  title: {
    vi: "Resource Hub",
    en: "Resource Hub",
  } satisfies LocalizedString,
  nav: {
    vi: "Resource Hub",
    en: "Resource Hub",
  } satisfies LocalizedString,
  subtitle: {
    vi: "64 đường dẫn nghiên cứu cho Global Canvas 2027 — Ecosystem Engineers. Đọc để hiểu loài và môi trường; không chép tranh mẫu.",
    en: "64 research links for Global Canvas 2027 — Ecosystem Engineers. Read to understand species and habitat; never copy sample artworks.",
  } satisfies LocalizedString,
  promptsTitle: {
    vi: "Câu hỏi gợi ý khi vẽ (Buổi 1)",
    en: "Drawing prompt questions (Session 1)",
  } satisfies LocalizedString,
  sectionEcosystem: {
    vi: "Buổi 1 · Ecosystem Engineers",
    en: "Session 1 · Ecosystem Engineers",
  } satisfies LocalizedString,
  sectionSpecies: {
    vi: "Buổi 2 · Loài & bảo tồn",
    en: "Session 2 · Species & conservation",
  } satisfies LocalizedString,
  sectionMaterials: {
    vi: "Buổi 4 · Chất liệu / 3D / collage / tái chế",
    en: "Session 4 · Media / 3D / collage / recycled",
  } satisfies LocalizedString,
  sectionContest: {
    vi: "Thể lệ & form DSWF",
    en: "Rules & DSWF forms",
  } satisfies LocalizedString,
  sectionHowto: {
    vi: "Kỹ thuật & cách làm",
    en: "Technique & how-to",
  } satisfies LocalizedString,
  openExternal: {
    vi: "Mở link",
    en: "Open link",
  } satisfies LocalizedString,
  countLabel: {
    vi: "đường dẫn",
    en: "links",
  } satisfies LocalizedString,
};

/** Drawing prompts shown with Session 1 resource bank. */
export const session1DrawingPrompts: LocalizedString[] = [
  {
    vi: "Loài kỹ sư của bạn đang làm gì ngay lúc này — xây, đào, đẩy, lăn, hay giữ chỗ ở?",
    en: "What is your engineer doing right now — building, digging, pushing, rolling, or holding habitat?",
  },
  {
    vi: "Môi trường đổi ra sao vì hành động đó? (đất, nước, cây, tổ, rạn…)",
    en: "How does the place change because of that action? (soil, water, trees, nest, reef…)",
  },
  {
    vi: "Nếu nhìn từ xa, người xem có nhận ra một ý Ecosystem Engineers trong 3 giây không?",
    en: "From afar, can a viewer read one Ecosystem Engineers idea in three seconds?",
  },
  {
    vi: "Bạn sẽ để trống phần nào của trang để ý chính đọc rõ hơn?",
    en: "Which part of the page will you leave empty so the main idea reads clearly?",
  },
];

/**
 * Curated Resource Hub (~64 external links).
 * Prefer official / educational sources; titles bilingual for LMS UI.
 */
export const resourceLinks: ResourceLink[] = [
  // ——— Session 1: Ecosystem Engineers (19) ———
  {
    id: "ee-dswf-theme",
    url: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    title: {
      vi: "DSWF · Global Canvas 2027 — Ecosystem Engineers",
      en: "DSWF · Global Canvas 2027 — Ecosystem Engineers",
    },
    note: {
      vi: "Đề chính thức: Build. Shape. Thrive.",
      en: "Official brief: Build. Shape. Thrive.",
    },
    sessions: [1, 6],
    group: "ecosystem",
  },
  {
    id: "ee-wiki",
    url: "https://en.wikipedia.org/wiki/Ecosystem_engineer",
    title: {
      vi: "Wikipedia · Ecosystem engineer",
      en: "Wikipedia · Ecosystem engineer",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-natgeo-engineers",
    url: "https://www.nationalgeographic.com/animals/article/ecosystem-engineers",
    title: {
      vi: "National Geographic · Ecosystem engineers",
      en: "National Geographic · Ecosystem engineers",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-elephant",
    url: "https://www.worldwildlife.org/species/african-elephant",
    title: {
      vi: "WWF · African elephant (đẩy cây, tạo khoảng trống)",
      en: "WWF · African elephant (pushes trees, opens space)",
    },
    sessions: [1, 2],
    group: "ecosystem",
  },
  {
    id: "ee-beaver",
    url: "https://www.nationalgeographic.com/animals/mammals/facts/beaver",
    title: {
      vi: "NatGeo · Beaver (đắp đập)",
      en: "NatGeo · Beaver (builds dams)",
    },
    sessions: [1, 2],
    group: "ecosystem",
  },
  {
    id: "ee-dung-beetle",
    url: "https://www.nationalgeographic.com/animals/invertebrates/facts/dung-beetle",
    title: {
      vi: "NatGeo · Dung beetle (lăn phân, giữ đất)",
      en: "NatGeo · Dung beetle (rolls dung, helps soil)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-termite",
    url: "https://animals.sandiegozoo.org/animals/termite",
    title: {
      vi: "San Diego Zoo · Termite (đắp tổ / đất)",
      en: "San Diego Zoo · Termite (mounds / soil)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-coral",
    url: "https://oceanservice.noaa.gov/facts/coralreef.html",
    title: {
      vi: "NOAA · Coral reefs (tạo rạn)",
      en: "NOAA · Coral reefs (build reefs)",
    },
    sessions: [1, 2],
    group: "ecosystem",
  },
  {
    id: "ee-prairie-dog",
    url: "https://www.nps.gov/wica/learn/nature/prairie-dogs.htm",
    title: {
      vi: "NPS · Prairie dogs (đào hang, đồng cỏ)",
      en: "NPS · Prairie dogs (burrows, grassland)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-woodpecker",
    url: "https://www.allaboutbirds.org/guide/browse/taxonomy/Picidae",
    title: {
      vi: "All About Birds · Woodpeckers (lỗ tổ trên cây)",
      en: "All About Birds · Woodpeckers (tree cavities)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-earthworm",
    url: "https://www.nhm.ac.uk/discover/earthworms.html",
    title: {
      vi: "NHM · Earthworms (đất và dinh dưỡng)",
      en: "NHM · Earthworms (soil and nutrients)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-porcupine",
    url: "https://www.nationalgeographic.com/animals/mammals/facts/crested-porcupine",
    title: {
      vi: "NatGeo · Porcupine (đào / thay đổi đất)",
      en: "NatGeo · Porcupine (digging / soil change)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-alligator",
    url: "https://www.nps.gov/ever/learn/nature/american-alligator.htm",
    title: {
      vi: "NPS · American alligator (hố nước mùa khô)",
      en: "NPS · American alligator (dry-season water holes)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-kelp",
    url: "https://oceanservice.noaa.gov/facts/kelp.html",
    title: {
      vi: "NOAA · Kelp forests (tạo “rừng” dưới biển)",
      en: "NOAA · Kelp forests (undersea “forests”)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-seagrass",
    url: "https://oceanservice.noaa.gov/facts/seagrass.html",
    title: {
      vi: "NOAA · Seagrass (ổn định đáy biển)",
      en: "NOAA · Seagrass (stabilizes seabeds)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-bee",
    url: "https://www.fws.gov/story/importance-pollinators",
    title: {
      vi: "USFWS · Pollinators / bees",
      en: "USFWS · Pollinators / bees",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-hippo",
    url: "https://www.awf.org/wildlife-conservation/hippopotamus",
    title: {
      vi: "AWF · Hippo (kênh nước, dinh dưỡng sông)",
      en: "AWF · Hippo (channels, river nutrients)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-rhino",
    url: "https://www.worldwildlife.org/species/black-rhino",
    title: {
      vi: "WWF · Black rhino (tạo đường mòn / đồng cỏ)",
      en: "WWF · Black rhino (trails / grassland)",
    },
    sessions: [1],
    group: "ecosystem",
  },
  {
    id: "ee-bbc-engineers",
    url: "https://www.bbc.com/news/science-environment-45838997",
    title: {
      vi: "BBC · Animals that engineer ecosystems",
      en: "BBC · Animals that engineer ecosystems",
    },
    sessions: [1],
    group: "ecosystem",
  },

  // ——— Session 2: species / conservation VN + world (~18) ———
  {
    id: "sp-svw",
    url: "https://www.savevietnamswildlife.org/",
    title: {
      vi: "Save Vietnam’s Wildlife (SVW)",
      en: "Save Vietnam’s Wildlife (SVW)",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-wwf-vn",
    url: "https://www.wwf.org.vn/",
    title: {
      vi: "WWF Việt Nam",
      en: "WWF Viet Nam",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-can-gio",
    url: "https://whc.unesco.org/en/list/1165/",
    title: {
      vi: "UNESCO · Cần Giờ Biosphere Reserve",
      en: "UNESCO · Can Gio Biosphere Reserve",
    },
    note: {
      vi: "Rừng ngập mặn — môi trường kỹ sư biển/cửa sông.",
      en: "Mangrove habitat — coastal engineer context.",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-vnforest",
    url: "https://vnforest.gov.vn/",
    title: {
      vi: "Cục Lâm nghiệp Việt Nam",
      en: "Viet Nam Forest Administration",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-env-vn",
    url: "https://monre.gov.vn/",
    title: {
      vi: "Bộ Tài nguyên và Môi trường (MONRE)",
      en: "Ministry of Natural Resources & Environment (MONRE)",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-cat-tien",
    url: "https://www.namcatien.vn/",
    title: {
      vi: "Vườn quốc gia Cát Tiên",
      en: "Cat Tien National Park",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-cuc-phuong",
    url: "https://www.cucphuong.info/",
    title: {
      vi: "Vườn quốc gia Cúc Phương",
      en: "Cuc Phuong National Park",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-iucn-red",
    url: "https://www.iucnredlist.org/",
    title: {
      vi: "IUCN Red List",
      en: "IUCN Red List",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-gbif",
    url: "https://www.gbif.org/",
    title: {
      vi: "GBIF · Dữ liệu đa dạng sinh học",
      en: "GBIF · Biodiversity data",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-arkive",
    url: "https://www.wildscreen.org/",
    title: {
      vi: "Wildscreen / wildlife imagery ethics",
      en: "Wildscreen / wildlife imagery ethics",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-mongabay",
    url: "https://news.mongabay.com/",
    title: {
      vi: "Mongabay · Conservation news",
      en: "Mongabay · Conservation news",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-animal-diversity",
    url: "https://animaldiversity.org/",
    title: {
      vi: "Animal Diversity Web (Michigan)",
      en: "Animal Diversity Web (Michigan)",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-eol",
    url: "https://eol.org/",
    title: {
      vi: "Encyclopedia of Life",
      en: "Encyclopedia of Life",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-ocean-wwf",
    url: "https://www.worldwildlife.org/initiatives/oceans",
    title: {
      vi: "WWF · Oceans",
      en: "WWF · Oceans",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-forest-wwf",
    url: "https://www.worldwildlife.org/initiatives/forests",
    title: {
      vi: "WWF · Forests",
      en: "WWF · Forests",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-freshwater",
    url: "https://www.worldwildlife.org/initiatives/fresh-water",
    title: {
      vi: "WWF · Fresh water",
      en: "WWF · Fresh water",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-saola",
    url: "https://www.savevietnamswildlife.org/saola",
    title: {
      vi: "SVW · Saola (tham khảo bảo tồn VN)",
      en: "SVW · Saola (VN conservation reference)",
    },
    sessions: [2],
    group: "species",
  },
  {
    id: "sp-pangolin",
    url: "https://www.savevietnamswildlife.org/pangolin",
    title: {
      vi: "SVW · Pangolin",
      en: "SVW · Pangolin",
    },
    sessions: [2],
    group: "species",
  },

  // ——— Session 4: media / 3D / collage / recycled (~15) ———
  {
    id: "mat-dswf-medium",
    url: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    title: {
      vi: "DSWF · Mọi chất liệu 2D/3D được khuyến khích",
      en: "DSWF · Any 2D/3D medium welcome",
    },
    note: {
      vi: "Ưu tiên vật liệu tái chế / tìm được.",
      en: "Recycled and found materials especially encouraged.",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-tate-collage",
    url: "https://www.tate.org.uk/art/art-terms/c/collage",
    title: {
      vi: "Tate · Collage",
      en: "Tate · Collage",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-moma-collage",
    url: "https://www.moma.org/collection/terms/collage",
    title: {
      vi: "MoMA · Collage",
      en: "MoMA · Collage",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-vam-paper",
    url: "https://www.vam.ac.uk/articles/paper",
    title: {
      vi: "V&A · Paper / craft materials",
      en: "V&A · Paper / craft materials",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-recycle-art",
    url: "https://www.tate.org.uk/kids/make/sculpture/make-recycled-robot",
    title: {
      vi: "Tate Kids · Recycled sculpture idea",
      en: "Tate Kids · Recycled sculpture idea",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-nga-kids",
    url: "https://www.nga.gov/education/kids.html",
    title: {
      vi: "National Gallery of Art · Kids",
      en: "National Gallery of Art · Kids",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-getty-sculpt",
    url: "https://www.getty.edu/education/kids_families/",
    title: {
      vi: "Getty · Kids & families (chất liệu)",
      en: "Getty · Kids & families (materials)",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-met-relief",
    url: "https://www.metmuseum.org/toah/hd/reli/hd_reli.htm",
    title: {
      vi: "Met · Relief sculpture",
      en: "Met · Relief sculpture",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-textile",
    url: "https://www.vam.ac.uk/collections/textiles",
    title: {
      vi: "V&A · Textiles",
      en: "V&A · Textiles",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-printmaking",
    url: "https://www.tate.org.uk/art/art-terms/p/printmaking",
    title: {
      vi: "Tate · Printmaking",
      en: "Tate · Printmaking",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-watercolor",
    url: "https://www.tate.org.uk/art/art-terms/w/watercolour",
    title: {
      vi: "Tate · Watercolour",
      en: "Tate · Watercolour",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-gouache",
    url: "https://www.tate.org.uk/art/art-terms/g/gouache",
    title: {
      vi: "Tate · Gouache",
      en: "Tate · Gouache",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-acrylic",
    url: "https://www.tate.org.uk/art/art-terms/a/acrylic-paint",
    title: {
      vi: "Tate · Acrylic paint",
      en: "Tate · Acrylic paint",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-pastel",
    url: "https://www.tate.org.uk/art/art-terms/p/pastel",
    title: {
      vi: "Tate · Pastel",
      en: "Tate · Pastel",
    },
    sessions: [4],
    group: "materials",
  },
  {
    id: "mat-found-objects",
    url: "https://www.moma.org/collection/terms/assemblage",
    title: {
      vi: "MoMA · Assemblage / found objects",
      en: "MoMA · Assemblage / found objects",
    },
    sessions: [4],
    group: "materials",
  },

  // ——— Contest / rules / forms ———
  {
    id: "ct-individual",
    url: "https://davidshepherd.org/individual-entry/",
    title: {
      vi: "Form nộp cá nhân (Individual entry)",
      en: "Individual entry form",
    },
    sessions: [6],
    group: "contest",
  },
  {
    id: "ct-terms",
    url: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    title: {
      vi: "Terms & conditions trên trang Global Canvas",
      en: "Terms & conditions on the Global Canvas page",
    },
    sessions: [0, 6],
    group: "contest",
  },
  {
    id: "ct-gallery-2026",
    url: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    title: {
      vi: "Gallery / finalists Global Canvas (năm trước)",
      en: "Global Canvas gallery / finalists (prior year)",
    },
    sessions: [3, 5],
    group: "contest",
  },
  {
    id: "ct-dswf-home",
    url: "https://davidshepherd.org/",
    title: {
      vi: "David Shepherd Wildlife Foundation",
      en: "David Shepherd Wildlife Foundation",
    },
    sessions: [6],
    group: "contest",
  },
  {
    id: "ct-charity",
    url: "https://register-of-charities.charitycommission.gov.uk/charity-details/?regid=1106893&subid=0",
    title: {
      vi: "UK Charity Commission · DSWF 1106893",
      en: "UK Charity Commission · DSWF 1106893",
    },
    sessions: [],
    group: "contest",
  },

  // ——— How-to / technique ———
  {
    id: "ht-emboss",
    url: "https://davidshepherd.org/wildlife-art/competitions/global-canvas/",
    title: {
      vi: "DSWF · How to Emboss (video James Hitchens)",
      en: "DSWF · How to Emboss (James Hitchens video)",
    },
    sessions: [4],
    group: "howto",
  },
  {
    id: "ht-photo-art",
    url: "https://www.tate.org.uk/art/art-terms/p/photography",
    title: {
      vi: "Tate · Photographing artwork clearly",
      en: "Tate · Photographing artwork clearly",
    },
    note: {
      vi: "Chụp/scan rõ trước khi nộp form.",
      en: "Clear photo/scan before the entry form.",
    },
    sessions: [6],
    group: "howto",
  },
  {
    id: "ht-composition",
    url: "https://www.nga.gov/education/teachers/lessons-activities/elements-of-art/composition.html",
    title: {
      vi: "NGA · Composition basics",
      en: "NGA · Composition basics",
    },
    sessions: [3],
    group: "howto",
  },
  {
    id: "ht-value",
    url: "https://www.nga.gov/education/teachers/lessons-activities/elements-of-art/value.html",
    title: {
      vi: "NGA · Value (sáng–tối)",
      en: "NGA · Value (light–dark)",
    },
    sessions: [3, 5],
    group: "howto",
  },
  {
    id: "ht-color",
    url: "https://www.nga.gov/education/teachers/lessons-activities/elements-of-art/color.html",
    title: {
      vi: "NGA · Color",
      en: "NGA · Color",
    },
    sessions: [4, 5],
    group: "howto",
  },
  {
    id: "ht-line",
    url: "https://www.nga.gov/education/teachers/lessons-activities/elements-of-art/line.html",
    title: {
      vi: "NGA · Line",
      en: "NGA · Line",
    },
    sessions: [3],
    group: "howto",
  },
  {
    id: "ht-shape",
    url: "https://www.nga.gov/education/teachers/lessons-activities/elements-of-art/shape.html",
    title: {
      vi: "NGA · Shape",
      en: "NGA · Shape",
    },
    sessions: [3],
    group: "howto",
  },
];

export function linksForSession(sessionNumber: number): ResourceLink[] {
  return resourceLinks.filter((l) => l.sessions.includes(sessionNumber));
}

export function linksByGroup(
  group: ResourceLink["group"],
): ResourceLink[] {
  return resourceLinks.filter((l) => l.group === group);
}

export const resourceLinkCount = resourceLinks.length;
