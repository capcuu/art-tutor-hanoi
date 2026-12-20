import { THREAD_IMAGE_MAX_BYTES, type ThreadImage } from "./submissionThread";

const MAX_SIDE = 2000;
const JPEG_QUALITY = 0.85;

export function isJpegOrPng(file: File): boolean {
  const type = file.type.toLowerCase();
  if (type === "image/jpeg" || type === "image/jpg" || type === "image/png") return true;
  if (type && type !== "application/octet-stream") return false;
  return /\.(jpe?g|png)$/i.test(file.name);
}

function loadImage(file: File): Promise<HTMLImageElement> {
  return new Promise((resolve, reject) => {
    const url = URL.createObjectURL(file);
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

/** Downscale and JPEG-compress a homework photo for upload and localStorage. */
export async function compressThreadImage(file: File): Promise<ThreadImage> {
  const image = await loadImage(file);
  const longest = Math.max(image.naturalWidth || image.width, image.naturalHeight || image.height);
  const scale = longest > MAX_SIDE ? MAX_SIDE / longest : 1;
  const width = Math.max(1, Math.round((image.naturalWidth || image.width) * scale));
  const height = Math.max(1, Math.round((image.naturalHeight || image.height) * scale));
  const canvas = document.createElement("canvas");
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext("2d");
  if (!ctx) throw new Error("canvas");
  ctx.fillStyle = "#ffffff";
  ctx.fillRect(0, 0, width, height);
  ctx.drawImage(image, 0, 0, width, height);
  const dataUrl = canvas.toDataURL("image/jpeg", JPEG_QUALITY);
  if (!dataUrl.startsWith("data:image/")) throw new Error("encode");
  if (dataUrl.length > THREAD_IMAGE_MAX_BYTES * 1.4) throw new Error("size");
  const base = file.name.replace(/\.[^.]+$/, "") || "artwork";
  return { dataUrl, fileName: `${base}.jpg`.slice(0, 180) };
}
