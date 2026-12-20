/**
 * Kids LMS media on the ATH Course Cloudinary cloud (duljd9uqm).
 * Unsigned preset "ATH Course" locks the dynamic asset folder to "ATH Course".
 * Delivery public IDs use the kid-contest prefix.
 * Paths not in the map still fall back to the original DSWF upload URL.
 */

const CLD = "https://res.cloudinary.com/duljd9uqm";
const DSWF = "https://davidshepherd.org/wp-content/uploads";

export const introVideoUrl = {
  vi: `${CLD}/video/upload/v1797158585/kid-contest/kids-lms-intro-vi-1080p-r2.mp4`,
  en: `${CLD}/video/upload/v1797158597/kid-contest/kids-lms-intro-en-1080p-r2.mp4`,
};

/** Session 2 sample pencil sketches. Shown for every contest age. */
export const session2SampleUrls = {
  buffalo: `${CLD}/image/upload/v1797406068/kid-contest/s2-sample-1-buffalo.jpg`,
  buffaloDragonfly: `${CLD}/image/upload/v1797406072/kid-contest/s2-sample-2-buffalo-dragonfly.jpg`,
  horses: `${CLD}/image/upload/v1797406075/kid-contest/s2-sample-3-horses.jpg`,
  beaver: `${CLD}/image/upload/v1797406078/kid-contest/s2-sample-4-beaver.jpg`,
} as const;

/** Session 3 sample line drawings and composition sketches. Shown for every contest age. */
export const session3SampleUrls = {
  lineDrawing: `${CLD}/image/upload/v1797501582/kid-contest/s3-sample-1-line-drawing.jpg`,
  compositionCloseup: `${CLD}/image/upload/v1797501585/kid-contest/s3-sample-2-composition-closeup.jpg`,
  compositionStream: `${CLD}/image/upload/v1797501588/kid-contest/s3-sample-3-composition-stream.jpg`,
  compositionValues: `${CLD}/image/upload/v1797501590/kid-contest/s3-sample-4-composition-values.jpg`,
} as const;

/** Session 4 sample colored-pencil blocking. Shown for every contest age. */
export const session4SampleUrls = {
  colorBlocking: `${CLD}/image/upload/v1797504479/kid-contest/s4-sample-1-color-blocking.jpg`,
} as const;

/** Session 2 exercise demo: teacher sketches a beaver (portrait 9:16). */
export const beaverDemoVideo = {
  url: {
    vi: `${CLD}/video/upload/w_720,q_auto,vc_auto/hai-ly-bai1-vi.mp4`,
    en: `${CLD}/video/upload/w_720,q_auto,vc_auto/hai-ly-bai1-en.mp4`,
  },
  poster: {
    vi: `${CLD}/video/upload/so_102,w_720,q_auto,f_jpg/hai-ly-bai1-vi.jpg`,
    en: `${CLD}/video/upload/so_102,w_720,q_auto,f_jpg/hai-ly-bai1-en.jpg`,
  },
  label: {
    vi: "Video mẫu (Buổi 2): Cô giáo ký họa con hải ly",
    en: "Demo video (Session 2): Sketching a beaver",
  },
};

/** Session 3 exercise demo: teacher draws the beaver composition line drawing (portrait 9:16). */
export const SESSION3_DEMO_VIDEO_VI = `${CLD}/video/upload/w_720,q_auto,vc_auto/kid-contest/hai-ly-bai3-vi.mp4`;
/** English cut of the Session 3 demo. */
export const SESSION3_DEMO_VIDEO_EN = `${CLD}/video/upload/w_720,q_auto,vc_auto/kid-contest/hai-ly-bai3-en.mp4`;
export const SESSION3_DEMO_POSTER_VI = `${CLD}/video/upload/so_102,w_720,q_auto,f_jpg/kid-contest/hai-ly-bai3-vi.jpg`;
export const SESSION3_DEMO_POSTER_EN = `${CLD}/video/upload/so_102,w_720,q_auto,f_jpg/kid-contest/hai-ly-bai3-en.jpg`;
export const session3DemoVideo = {
  url: {
    vi: SESSION3_DEMO_VIDEO_VI,
    en: SESSION3_DEMO_VIDEO_EN,
  },
  poster: {
    vi: SESSION3_DEMO_POSTER_VI,
    en: SESSION3_DEMO_POSTER_EN,
  },
  label: {
    vi: "Video mẫu (Buổi 3): Cô giáo vẽ bố cục và bản nét hai chú hải ly",
    en: "Demo video (Session 3): Drawing the beaver composition and line work",
  },
};

/** Session 4 exercise demo: teacher lays the beaver picture base color (portrait 9:16). */
export const SESSION4_DEMO_VIDEO_VI = `${CLD}/video/upload/w_720,q_auto,vc_auto/kid-contest/hai-ly-bai4-vi.mp4`;
/** English cut of the Session 4 demo. */
export const SESSION4_DEMO_VIDEO_EN = `${CLD}/video/upload/w_720,q_auto,vc_auto/kid-contest/hai-ly-bai4-en.mp4`;
export const SESSION4_DEMO_POSTER_VI = `${CLD}/video/upload/so_102,w_720,q_auto,f_jpg/kid-contest/hai-ly-bai4-vi.jpg`;
export const SESSION4_DEMO_POSTER_EN = `${CLD}/video/upload/so_102,w_720,q_auto,f_jpg/kid-contest/hai-ly-bai4-en.jpg`;
export const session4DemoVideo = {
  url: {
    vi: SESSION4_DEMO_VIDEO_VI,
    en: SESSION4_DEMO_VIDEO_EN,
  },
  poster: {
    vi: SESSION4_DEMO_POSTER_VI,
    en: SESSION4_DEMO_POSTER_EN,
  },
  label: {
    vi: "Video mẫu (Buổi 4): Cô giáo lên màu cơ bản hai chú hải ly",
    en: "Demo video (Session 4): Laying the base color on the beaver picture",
  },
};

const artworkCdn: Record<string, string> = {
  "2026/04/1st-place-1728.Dylan-Zhang.jpeg":
    `${CLD}/image/upload/v1797148445/kid-contest/1st-place-1728-dylan-zhang.jpg`,
  "2026/04/1st-place-2428.Carson-Xu.jpeg":
    `${CLD}/image/upload/v1797148445/kid-contest/1st-place-2428-carson-xu.jpg`,
  "2026/04/1st-place-97.ding-creative-workshops.jpg":
    `${CLD}/image/upload/v1797148446/kid-contest/1st-place-97-ding-creative-workshops.jpg`,
  "2026/04/1st-place-99a.Creative_Hearts_G01.jpg":
    `${CLD}/image/upload/v1797148447/kid-contest/1st-place-99a-creative-hearts-g01.jpg`,
  "2026/04/2nd-place-76.Stephenian-Art-Team.jpg":
    `${CLD}/image/upload/v1797148448/kid-contest/2nd-place-76-stephenian-art-team.jpg`,
  "2026/04/3rd-PLace-155.Elaine-Fan.jpeg":
    `${CLD}/image/upload/v1797148448/kid-contest/3rd-place-155-elaine-fan.jpg`,
  "2026/04/3rd-place-1988.-Run-Xiong.jpg":
    `${CLD}/image/upload/v1797148449/kid-contest/3rd-place-1988-run-xiong.jpg`,
  "2026/04/Josue-1st-place-4-7-individual.jpg":
    `${CLD}/image/upload/v1797148449/kid-contest/josue-1st-place-4-7-individual.jpg`,
  "2026/04/oli-and-bella.jpg":
    `${CLD}/image/upload/v1797148450/kid-contest/oli-and-bella.jpg`,
  "2026/05/Caroline-12-17-2nd-place-520.jpg":
    `${CLD}/image/upload/v1797148450/kid-contest/caroline-12-17-2nd-place-520.jpg`,
};

export function artworkUrl(path: string): string {
  return artworkCdn[path] ?? `${DSWF}/${path}`;
}
