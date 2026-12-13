/**
 * Kids LMS media on the drawing-guide Cloudinary cloud.
 * Folder: kid-contest. Unsigned preset ArtTutor_web (same account as lesson images).
 * Paths not in the map still fall back to the original DSWF upload URL.
 */

const CLD = "https://res.cloudinary.com/dmmlu0ebu";
const DSWF = "https://davidshepherd.org/wp-content/uploads";

export const introVideoUrl =
  `${CLD}/video/upload/v1797146789/kid-contest/kids-lms-intro-1080p.mp4`;

const artworkCdn: Record<string, string> = {
  "2026/04/1st-place-1728.Dylan-Zhang.jpeg":
    `${CLD}/image/upload/v1797146783/kid-contest/1st-place-1728-dylan-zhang.jpg`,
  "2026/04/1st-place-2428.Carson-Xu.jpeg":
    `${CLD}/image/upload/v1797146784/kid-contest/1st-place-2428-carson-xu.jpg`,
  "2026/04/1st-place-97.ding-creative-workshops.jpg":
    `${CLD}/image/upload/v1797146784/kid-contest/1st-place-97-ding-creative-workshops.jpg`,
  "2026/04/1st-place-99a.Creative_Hearts_G01.jpg":
    `${CLD}/image/upload/v1797146785/kid-contest/1st-place-99a-creative-hearts-g01.jpg`,
  "2026/04/2nd-place-76.Stephenian-Art-Team.jpg":
    `${CLD}/image/upload/v1797146786/kid-contest/2nd-place-76-stephenian-art-team.jpg`,
  "2026/04/3rd-PLace-155.Elaine-Fan.jpeg":
    `${CLD}/image/upload/v1797146786/kid-contest/3rd-place-155-elaine-fan.jpg`,
  "2026/04/3rd-place-1988.-Run-Xiong.jpg":
    `${CLD}/image/upload/v1797146787/kid-contest/3rd-place-1988-run-xiong.jpg`,
  "2026/04/Josue-1st-place-4-7-individual.jpg":
    `${CLD}/image/upload/v1797146787/kid-contest/josue-1st-place-4-7-individual.jpg`,
  "2026/04/oli-and-bella.jpg":
    `${CLD}/image/upload/v1797146788/kid-contest/oli-and-bella.jpg`,
  "2026/05/Caroline-12-17-2nd-place-520.jpg":
    `${CLD}/image/upload/v1797146789/kid-contest/caroline-12-17-2nd-place-520.jpg`,
};

export function artworkUrl(path: string): string {
  return artworkCdn[path] ?? `${DSWF}/${path}`;
}
