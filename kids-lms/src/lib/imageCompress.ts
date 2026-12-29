import {
  RAW_IMAGE_MAX_BYTES,
  THREAD_IMAGE_MAX_BYTES,
  type ThreadImage,
} from "./submissionThread";

export { RAW_IMAGE_MAX_BYTES };

const MAX_SIDE = 2000;
const JPEG_QUALITY = 0.85;
/** Compressed data URL limit (unchanged: matches the PHP ~9MB data URL cap). */
const COMPRESSED_MAX_CHARS = THREAD_IMAGE_MAX_BYTES * 1.4;
/** Smaller / lower-quality steps tried when the first JPEG is still too large. */
const FALLBACK_STEPS: ReadonlyArray<readonly [number, number]> = [
  [1600, 0.8],
  [1280, 0.75],
  [1024, 0.7],
  [800, 0.6],
];

const HEIC_TYPES = new Set([
  "image/heic",
  "image/heif",
  "image/heic-sequence",
  "image/heif-sequence",
]);

function hasUnknownType(file: File): boolean {
  const type = file.type.toLowerCase();
  return !type || type === "application/octet-stream";
}

/** Kept for existing callers: true for JPG/JPEG/PNG (by MIME, or extension when the MIME is unknown). */
export function isJpegOrPng(file: File): boolean {
  const type = file.type.toLowerCase();
  if (type === "image/jpeg" || type === "image/jpg" || type === "image/png") return true;
  if (type && type !== "application/octet-stream") return false;
  return /\.(jpe?g|png)$/i.test(file.name);
}

/** True for iPhone HEIC/HEIF photos (by MIME, or extension when the MIME is unknown). */
export function isHeicFile(file: File): boolean {
  const type = file.type.toLowerCase();
  if (HEIC_TYPES.has(type)) return true;
  return hasUnknownType(file) && /\.(heic|heif)$/i.test(file.name);
}

/**
 * True for JPG/JPEG, PNG, WebP and HEIC/HEIF (by MIME, or extension when the MIME is unknown),
 * plus GIF when `allowGif` is set (chat). Everything is converted to JPEG before upload.
 */
export function isSupportedUploadImage(file: File, opts?: { allowGif?: boolean }): boolean {
  if (isJpegOrPng(file) || isHeicFile(file)) return true;
  const type = file.type.toLowerCase();
  const allowGif = Boolean(opts?.allowGif);
  if (type === "image/webp" || (allowGif && type === "image/gif")) return true;
  if (!hasUnknownType(file)) return false;
  return allowGif ? /\.(webp|gif)$/i.test(file.name) : /\.webp$/i.test(file.name);
}

function loadImage(source: Blob): Promise<HTMLImageElement> {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(source);
    const image = new Image();
    image.onload = () => {
      URL.revokeObjectURL(url);
      resolve(image);
    };
    image.onerror = () => {
      URL.revokeObjectURL(url);
      reject(new Error("image"));
    };
    image.src = url;
  });
}

/** Decode the file; HEIC/HEIF falls back to the lazily loaded heic2any converter when the browser can't. */
async function decodeImage(file: File): Promise<HTMLImageElement> {
  try {
    return await loadImage(file);
  } catch (error) {
    if (!isHeicFile(file)) throw error;
  }
  // Only HEIC/HEIF files that the browser can't decode download the converter (~1.3MB).
  const { default: heic2any } = await import("heic2any");
  const converted = await heic2any({ blob: file, toType: "image/jpeg", quality: 0.9 });
  const jpeg = Array.isArray(converted) ? converted[0] : converted;
  if (!jpeg) throw new Error("heic");
  return loadImage(jpeg);
}

function drawJpeg(image: HTMLImageElement, maxSide: number, quality: number): string {
  const w = image.naturalWidth || image.width;
  const h = image.naturalHeight || image.height;
  const longest = Math.max(w, h);
  const scale = longest > maxSide ? maxSide / longest : 1;
  const width = Math.max(1, Math.round(w * scale));
  const height = Math.max(1, Math.round(h * scale));
  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext("2d");
  if (!ctx) throw new Error("canvas");
  ctx.fillStyle = "#ffffff";
  ctx.fillRect(0, 0, width, height);
  ctx.drawImage(image, 0, 0, width, height);
  const dataUrl = canvas.toDataURL("image/jpeg", quality);
  if (!dataUrl.startsWith("data:image/")) throw new Error("encode");
  return dataUrl;
}

/**
 * Downscale and JPEG-compress a homework/chat photo (JPG, PNG, WebP, GIF, HEIC/HEIF)
 * for upload and localStorage. Steps down size/quality until the result fits.
 */
export async function compressThreadImage(file: File): Promise<ThreadImage> {
  const image = await decodeImage(file);
  let dataUrl = drawJpeg(image, MAX_SIDE, JPEG_QUALITY);
  for (const [side, quality] of FALLBACK_STEPS) {
    if (dataUrl.length <= COMPRESSED_MAX_CHARS) break;
    dataUrl = drawJpeg(image, side, quality);
  }
  if (dataUrl.length > COMPRESSED_MAX_CHARS) throw new Error("size");
  const base = file.name.replace(/\.[^.]+$/, "") || "artwork";
  return { dataUrl, fileName: `${base}.jpg`.slice(0, 180) };
}
