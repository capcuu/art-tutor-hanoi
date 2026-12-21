"use client";

import { useEffect, useState, type ChangeEvent } from "react";
import { uiCopy } from "@/lib/content";
import { CHAT_IMAGE_MAX_CHARS, CHAT_IMAGE_MAX_COUNT } from "@/lib/chatServer";
import { useAppUi } from "@/lib/i18n";
import { compressThreadImage, isJpegOrPng } from "@/lib/imageCompress";
import { THREAD_IMAGE_MAX_BYTES } from "@/lib/submissionThread";
import { ArtworkLightbox, type LightboxSlide } from "./ArtworkLightbox";

/** VI/EN copy for chat image attachments (kept local so content.ts stays untouched). */
export const chatImageCopy = {
  attach: { vi: "Gửi ảnh", en: "Send image" },
  type: { vi: "Chỉ nhận ảnh JPG, PNG, WebP hoặc GIF.", en: "Images only (JPG, PNG, WebP or GIF)." },
  remove: { vi: "Bỏ ảnh", en: "Remove image" },
  preparing: { vi: "Đang xử lý ảnh…", en: "Preparing images…" },
  max: { vi: "Tối đa 4 ảnh mỗi tin nhắn.", en: "Max 4 images per message." },
  tooLarge: {
    vi: "Ảnh quá lớn, hãy chọn ảnh nhỏ hơn hoặc gửi ít ảnh hơn.",
    en: "Image too large. Choose a smaller image or send fewer images.",
  },
  rejected: {
    vi: "Không gửi được ảnh. Hãy thử ảnh JPG/PNG khác.",
    en: "Couldn't send the image. Try another JPG/PNG image.",
  },
  alt: { vi: "Ảnh trong tin nhắn", en: "Image in message" },
  open: { vi: "Xem ảnh lớn", en: "View full image" },
} as const;

type Pending = { id: string; dataUrl: string };

let pendingSeq = 0;

/** True while a chat image is open in the lightbox (so Escape doesn't also close the chat drawer). */
let chatLightboxOpen = false;
export function isChatLightboxOpen(): boolean {
  return chatLightboxOpen;
}

/** JPG/PNG like homework uploads, plus WebP/GIF which the chat API also accepts. */
function isChatImageFile(file: File): boolean {
  if (isJpegOrPng(file)) return true;
  const type = file.type.toLowerCase();
  if (type === "image/webp" || type === "image/gif") return true;
  return !type && /\.(webp|gif)$/i.test(file.name);
}

function loadDataUrl(dataUrl: string): Promise<HTMLImageElement> {
  return new Promise((resolve, reject) => {
    const image = new Image();
    image.onload = () => resolve(image);
    image.onerror = () => reject(new Error("image"));
    image.src = dataUrl;
  });
}

/** Re-encode smaller/lower quality until the data URL fits the chat limit. */
async function fitChatImage(dataUrl: string): Promise<string> {
  if (dataUrl.length <= CHAT_IMAGE_MAX_CHARS) return dataUrl;
  const image = await loadDataUrl(dataUrl);
  const w = image.naturalWidth || image.width;
  const h = image.naturalHeight || image.height;
  for (const [side, quality] of [
    [1600, 0.8],
    [1280, 0.75],
    [1024, 0.7],
    [800, 0.6],
  ] as const) {
    const longest = Math.max(w, h);
    const scale = longest > side ? side / longest : 1;
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(w * scale));
    canvas.height = Math.max(1, Math.round(h * scale));
    const ctx = canvas.getContext("2d");
    if (!ctx) throw new Error("canvas");
    ctx.fillStyle = "#ffffff";
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
    const next = canvas.toDataURL("image/jpeg", quality);
    if (next.startsWith("data:image/") && next.length <= CHAT_IMAGE_MAX_CHARS) return next;
  }
  throw new Error("size");
}

/** Pending image attachments for one chat composer (student or teacher). */
export function useChatImages() {
  const { t } = useAppUi();
  const [images, setImages] = useState<Pending[]>([]);
  const [preparing, setPreparing] = useState(false);
  const [error, setError] = useState("");

  async function onPick(event: ChangeEvent<HTMLInputElement>) {
    const files = Array.from(event.target.files ?? []);
    event.target.value = "";
    if (files.length === 0) return;
    setError("");
    const room = CHAT_IMAGE_MAX_COUNT - images.length;
    if (room <= 0) {
      setError(t(chatImageCopy.max));
      return;
    }
    const chosen = files.slice(0, room);
    for (const file of chosen) {
      if (!isChatImageFile(file)) {
        setError(t(chatImageCopy.type));
        return;
      }
      if (file.size > THREAD_IMAGE_MAX_BYTES) {
        setError(t(uiCopy.threadImageSize));
        return;
      }
    }
    setPreparing(true);
    try {
      const next: Pending[] = [];
      for (const file of chosen) {
        const compressed = await compressThreadImage(file);
        const dataUrl = await fitChatImage(compressed.dataUrl);
        pendingSeq += 1;
        next.push({ id: "chat-img-" + pendingSeq, dataUrl });
      }
      setImages((current) => [...current, ...next].slice(0, CHAT_IMAGE_MAX_COUNT));
      if (files.length > room) setError(t(chatImageCopy.max));
    } catch (err) {
      setError(err instanceof Error && err.message === "size" ? t(chatImageCopy.tooLarge) : t(uiCopy.threadImageRead));
    } finally {
      setPreparing(false);
    }
  }

  function remove(id: string) {
    setImages((current) => current.filter((image) => image.id !== id));
    setError("");
  }

  function clear() {
    setImages([]);
    setError("");
  }

  return {
    images,
    dataUrls: images.map((image) => image.dataUrl),
    preparing,
    error,
    setError,
    onPick,
    remove,
    clear,
    full: images.length >= CHAT_IMAGE_MAX_COUNT,
  };
}

export type ChatImagesState = ReturnType<typeof useChatImages>;

/** File input styled as a round image button, placed next to the composer. */
export function ChatImageButton({ state, disabled }: { state: ChatImagesState; disabled?: boolean }) {
  const { t } = useAppUi();
  const label = t(chatImageCopy.attach);
  const off = Boolean(disabled) || state.preparing || state.full;
  return (
    <label
      aria-label={label}
      title={label}
      aria-disabled={off}
      className={`relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[var(--line)] bg-white text-[var(--navy)] transition focus-within:ring-2 focus-within:ring-[var(--teal)]/40 ${
        off ? "cursor-not-allowed opacity-45" : "cursor-pointer hover:bg-[var(--mint)]"
      }`}
    >
      <input
        type="file"
        accept="image/*"
        multiple
        disabled={off}
        aria-label={label}
        className="absolute inset-0 h-full w-full cursor-pointer opacity-0 disabled:cursor-not-allowed"
        onChange={(event) => void state.onPick(event)}
      />
      <svg aria-hidden viewBox="0 0 24 24" className="h-5 w-5" fill="none" stroke="currentColor" strokeWidth="1.8">
        <rect x="3" y="5" width="18" height="14" rx="2.5" />
        <circle cx="8.5" cy="10" r="1.6" />
        <path d="m4 17 5-5 4 4 3-3 4 4" />
      </svg>
    </label>
  );
}

/** Thumbnails of images waiting to be sent, each with an × to remove it. */
export function ChatPendingImages({ state }: { state: ChatImagesState }) {
  const { t } = useAppUi();
  if (state.images.length === 0 && !state.preparing && !state.error) return null;
  return (
    <div className="mt-2">
      {state.images.length > 0 ? (
        <ul className="flex flex-wrap gap-2">
          {state.images.map((image) => (
            <li key={image.id} className="relative">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src={image.dataUrl}
                alt={t(chatImageCopy.alt)}
                className="h-16 w-16 rounded-lg border border-[var(--line)] object-cover"
              />
              <button
                type="button"
                aria-label={t(chatImageCopy.remove)}
                title={t(chatImageCopy.remove)}
                onClick={() => state.remove(image.id)}
                className="absolute -right-1.5 -top-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-[var(--navy)] text-xs font-bold leading-none text-white shadow"
              >
                ×
              </button>
            </li>
          ))}
        </ul>
      ) : null}
      {state.preparing ? (
        <p className="mt-1 text-xs text-[var(--muted)]" role="status">
          {t(chatImageCopy.preparing)}
        </p>
      ) : null}
      {state.error ? <p className="mt-1 text-sm text-[var(--danger)]">{state.error}</p> : null}
    </div>
  );
}

/** Images inside a chat bubble. Clicking one opens the shared ArtworkLightbox. */
export function ChatBubbleImages({ images, messageId }: { images: readonly string[] | undefined; messageId: number }) {
  const { t } = useAppUi();
  const [index, setIndex] = useState<number | null>(null);
  useEffect(() => {
    if (index === null) return;
    chatLightboxOpen = true;
    return () => {
      chatLightboxOpen = false;
    };
  }, [index]);
  if (!images || images.length === 0) return null;
  const slides: LightboxSlide[] = images.map((src, i) => ({
    id: "chat-" + messageId + "-" + i,
    src,
    title: t(chatImageCopy.alt) + (images.length > 1 ? " " + (i + 1) + "/" + images.length : ""),
  }));
  return (
    <>
      <div className={"mt-1.5 grid gap-1.5 " + (images.length === 1 ? "grid-cols-1" : "grid-cols-2")}>
        {images.map((src, i) => (
          <button
            key={slides[i].id}
            type="button"
            aria-label={t(chatImageCopy.open)}
            onClick={() => setIndex(i)}
            className="block overflow-hidden rounded-xl border border-white/40 bg-white/90"
          >
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={src}
              alt={slides[i].title}
              loading="lazy"
              className={
                images.length === 1
                  ? "max-h-56 w-full object-contain"
                  : "h-24 w-full object-cover sm:h-28"
              }
            />
          </button>
        ))}
      </div>
      {index !== null ? (
        <ArtworkLightbox
          items={slides}
          index={Math.min(index, slides.length - 1)}
          onClose={() => setIndex(null)}
          onIndex={setIndex}
          closeLabel={t(uiCopy.lightboxClose) + " · Esc"}
          prevLabel={t(uiCopy.lightboxPrev)}
          nextLabel={t(uiCopy.lightboxNext)}
        />
      ) : null}
    </>
  );
}
