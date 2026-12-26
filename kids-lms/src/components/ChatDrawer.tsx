"use client";

import {
  createContext,
  useContext,
  useEffect,
  useId,
  useMemo,
  useRef,
  useState,
  type FormEvent,
  type KeyboardEvent as ReactKeyboardEvent,
  type ReactNode,
} from "react";
import { createPortal } from "react-dom";
import { usePathname } from "next/navigation";
import { uiCopy } from "@/lib/content";
import {
  chatPageContext,
  localizeChatSessionContext,
  loadMyChat,
  mergeChatMessages,
  sendMyChat,
  type ChatMessage,
} from "@/lib/chatServer";
import { useAppUi } from "@/lib/i18n";
import { useStudentAuth } from "@/lib/studentAuth";
import { formatThreadStamp } from "@/lib/submissionThread";
import {
  ChatBubbleImages,
  ChatImageButton,
  ChatPendingImages,
  chatImageCopy,
  isChatLightboxOpen,
  useChatImages,
} from "./ChatImages";

const POLL_MS = 4000;

const fieldClass =
  "mt-1.5 w-full rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2";

type ChatDrawerContextValue = {
  open: boolean;
  setOpen: (open: boolean) => void;
};

const ChatDrawerContext = createContext<ChatDrawerContextValue | null>(null);

export function useChatDrawer() {
  const ctx = useContext(ChatDrawerContext);
  if (!ctx) throw new Error("useChatDrawer must be used within ChatDrawerProvider");
  return ctx;
}

export function ChatHeaderButton() {
  const { t } = useAppUi();
  const { open, setOpen } = useChatDrawer();
  const label = t(uiCopy.chatButton);
  return (
    <button
      type="button"
      onClick={() => setOpen(!open)}
      aria-haspopup="dialog"
      aria-expanded={open}
      aria-label={label}
      className="flex shrink-0 items-center rounded-full bg-[var(--navy)] px-2.5 py-1 text-[11px] font-semibold text-white transition hover:bg-[var(--teal-dark)] sm:text-xs"
    >
      {label}
    </button>
  );
}

export function ChatDrawerProvider({ children }: { children: ReactNode }) {
  const [open, setOpen] = useState(false);
  const value = useMemo(() => ({ open, setOpen }), [open]);
  return (
    <ChatDrawerContext.Provider value={value}>
      {children}
      <ChatDrawer />
    </ChatDrawerContext.Provider>
  );
}

function ChatDrawer() {
  const { open, setOpen } = useChatDrawer();
  const { locale, t } = useAppUi();
  const { status, student, unavailable, login, logout, markSignedOut } = useStudentAuth();
  const pathname = usePathname();
  const titleId = useId();
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [loginError, setLoginError] = useState(false);
  const [loginBusy, setLoginBusy] = useState(false);
  const [draft, setDraft] = useState("");
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [sendError, setSendError] = useState("");
  const [sending, setSending] = useState(false);
  const [loadError, setLoadError] = useState(false);
  const scrollerRef = useRef<HTMLDivElement>(null);
  const attach = useChatImages();
  const context = chatPageContext(pathname, locale);
  const threadKey = open && student ? student.id : "";
  const [loadedKey, setLoadedKey] = useState(threadKey);
  if (threadKey !== loadedKey) {
    setLoadedKey(threadKey);
    setMessages([]);
    setLoadError(false);
  }

  useEffect(() => {
    if (!open) return;
    const previous = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    function onKey(event: globalThis.KeyboardEvent) {
      // Escape inside the image lightbox only closes the lightbox.
      if (event.key === "Escape" && !isChatLightboxOpen()) setOpen(false);
    }
    document.addEventListener("keydown", onKey);
    return () => {
      document.body.style.overflow = previous;
      document.removeEventListener("keydown", onKey);
    };
  }, [open, setOpen]);

  useEffect(() => {
    if (!open || !student) return;
    let cancel = false;

    async function load() {
      const result = await loadMyChat(0);
      if (cancel) return;
      if (!result.ok) {
        if (result.reason === "login") markSignedOut();
        else setLoadError(true);
        return;
      }
      setLoadError(false);
      setMessages((current) => mergeChatMessages(current, result.data));
    }

    void load();
    const timer = window.setInterval(() => {
      if (document.visibilityState === "hidden") return;
      void load();
    }, POLL_MS);
    return () => {
      cancel = true;
      window.clearInterval(timer);
    };
  }, [open, student, markSignedOut]);

  const tailId = messages.at(-1)?.id ?? 0;
  useEffect(() => {
    if (!open) return;
    const el = scrollerRef.current;
    if (!el) return;
    el.scrollTop = el.scrollHeight;
  }, [open, tailId]);

  if (!open || typeof document === "undefined") return null;

  async function onLogin(event: FormEvent) {
    event.preventDefault();
    if (loginBusy) return;
    setLoginError(false);
    setLoginBusy(true);
    const result = await login(username.trim(), password);
    setLoginBusy(false);
    if (result === "ok") {
      setPassword("");
      setLoginError(false);
      return;
    }
    if (result === "invalid") setLoginError(true);
  }

  async function onSend() {
    const text = draft.trim();
    const images = attach.dataUrls;
    if ((!text && images.length === 0) || sending || attach.preparing || !student) return;
    setSending(true);
    setSendError("");
    const result = await sendMyChat(text, context, images);
    setSending(false);
    if (!result.ok) {
      if (result.reason === "login") markSignedOut();
      else if (result.reason === "rate") setSendError(t(uiCopy.chatRate));
      else if (result.reason === "too_large") setSendError(t(chatImageCopy.tooLarge));
      else if (result.reason === "image") setSendError(t(chatImageCopy.rejected));
      else setSendError(t(uiCopy.chatFailed));
      return;
    }
    setDraft("");
    attach.clear();
    setMessages((current) => mergeChatMessages(current, [result.message]));
  }

  function onComposerKey(event: ReactKeyboardEvent<HTMLTextAreaElement>) {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();
      void onSend();
    }
  }

  return createPortal(
    <div className="fixed inset-0 z-[70] flex justify-end bg-[rgba(26,58,92,0.45)]">
      <button
        type="button"
        className="absolute inset-0 cursor-default"
        aria-label={t(uiCopy.chatClose)}
        onClick={() => setOpen(false)}
      />
      <section
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        className="relative flex h-full w-full flex-col border-[var(--line)] bg-[var(--bg)] shadow-[0_24px_60px_-28px_rgba(26,58,92,0.7)] sm:max-w-md sm:border-l"
      >
        <header className="flex items-start justify-between gap-3 border-b border-[var(--line)] px-4 py-3">
          <div className="min-w-0">
            <h2
              id={titleId}
              className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]"
            >
              {t(uiCopy.chatTitle)}
            </h2>
            {student ? (
              <p className="mt-0.5 truncate text-xs text-[var(--muted)]">
                {t(uiCopy.threadHello)} {student.displayName}
              </p>
            ) : null}
          </div>
          <button
            type="button"
            onClick={() => setOpen(false)}
            aria-label={t(uiCopy.chatClose)}
            className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[var(--navy)] transition hover:bg-[var(--mint)]"
          >
            <span aria-hidden className="text-lg leading-none">
              ×
            </span>
          </button>
        </header>

        {status === "loading" ? (
          <div className="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-4">
            <ChatWelcome />
            <p className="text-sm text-[var(--muted)]">{t(uiCopy.threadLoading)}</p>
          </div>
        ) : null}

        {status === "out" ? (
          <div className="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-4">
            <ChatWelcome />
            <form className="space-y-3" onSubmit={(event) => void onLogin(event)}>
              <p className="text-sm leading-relaxed text-[var(--muted)]">{t(uiCopy.chatSignInHint)}</p>
              {unavailable ? (
                <p className="text-sm text-[var(--accent-ink)]">{t(uiCopy.threadLoadFailed)}</p>
              ) : null}
              <label className="block text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.threadUsername)}
                <input
                  name="username"
                  autoComplete="username"
                  value={username}
                  onChange={(event) => {
                    setLoginError(false);
                    setUsername(event.target.value);
                  }}
                  className={fieldClass}
                />
              </label>
              <label className="block text-xs font-semibold text-[var(--navy)]">
                {t(uiCopy.threadPassword)}
                <input
                  name="password"
                  type="password"
                  autoComplete="current-password"
                  value={password}
                  onChange={(event) => {
                    setLoginError(false);
                    setPassword(event.target.value);
                  }}
                  className={fieldClass}
                />
              </label>
              {loginError ? (
                <p className="text-sm text-[var(--danger)]">{t(uiCopy.threadSignInFailed)}</p>
              ) : null}
              <button
                type="submit"
                disabled={loginBusy}
                className="rounded-full bg-[var(--teal)] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:opacity-60"
              >
                {t(uiCopy.threadSignIn)}
              </button>
            </form>
          </div>
        ) : null}

        {status === "in" && student ? (
          <>
            <div ref={scrollerRef} className="min-h-0 flex-1 space-y-3 overflow-y-auto px-4 py-4">
              <ChatWelcome />
              {loadError ? (
                <p className="text-sm text-[var(--accent-ink)]">{t(uiCopy.chatLoadFailed)}</p>
              ) : null}
              {messages.length === 0 && !loadError ? (
                <p className="text-sm text-[var(--muted)]">{t(uiCopy.chatEmpty)}</p>
              ) : null}
              {messages.map((message) => (
                <ChatBubble key={message.id} message={message} mine={message.sender === "student"} />
              ))}
            </div>
            <form
              className="border-t border-[var(--line)] px-4 py-3"
              onSubmit={(event) => {
                event.preventDefault();
                void onSend();
              }}
            >
              <p className="text-[11px] font-semibold text-[var(--teal-dark)]">
                {t(uiCopy.chatContextLabel)}: {context}
              </p>
              <ChatPendingImages state={attach} />
              <textarea
                value={draft}
                onChange={(event) => setDraft(event.target.value)}
                onKeyDown={onComposerKey}
                rows={3}
                maxLength={2000}
                placeholder={t(uiCopy.chatPlaceholder)}
                className="mt-2 w-full resize-none rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
              />
              {sendError ? <p className="mt-2 text-sm text-[var(--danger)]">{sendError}</p> : null}
              <div className="mt-2 flex items-center justify-between gap-3">
                <button
                  type="button"
                  onClick={() => void logout()}
                  className="text-sm font-semibold text-[var(--teal-dark)] hover:underline"
                >
                  {t(uiCopy.threadSignOut)}
                </button>
                <div className="flex items-center gap-2">
                <ChatImageButton state={attach} disabled={sending} />
                <button
                  type="submit"
                  disabled={sending || attach.preparing || (draft.trim() === "" && attach.images.length === 0)}
                  className="rounded-full bg-[var(--navy)] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:opacity-45"
                >
                  {t(uiCopy.chatSend)}
                </button>
                </div>
              </div>
            </form>
          </>
        ) : null}
      </section>
    </div>,
    document.body,
  );
}

function ChatWelcome() {
  const { t } = useAppUi();
  return (
    <article className="flex justify-start">
      <div className="max-w-[85%] rounded-2xl bg-[var(--mint)] px-3 py-2 text-[var(--navy)]">
        <p className="text-[10px] font-semibold text-[var(--teal-dark)]">{t(uiCopy.chatWelcomeLabel)}</p>
        <p className="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed">{t(uiCopy.chatWelcome)}</p>
      </div>
    </article>
  );
}

function ChatBubble({ message, mine }: { message: ChatMessage; mine: boolean }) {
  const { t, locale } = useAppUi();
  const stamp = formatThreadStamp(message.createdAt);
  return (
    <article className={`flex ${mine ? "justify-end" : "justify-start"}`}>
      <div
        className={`max-w-[85%] rounded-2xl px-3 py-2 ${
          mine ? "bg-[var(--navy)] text-white" : "bg-[var(--mint)] text-[var(--navy)]"
        }`}
      >
        <p className={`text-[10px] font-semibold ${mine ? "text-white/75" : "text-[var(--teal-dark)]"}`}>
          {mine ? t(uiCopy.chatYou) : t(uiCopy.chatTeacher)}
          {stamp ? ` · ${stamp}` : ""}
        </p>
        {message.body ? (
          <p className="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed">{message.body}</p>
        ) : null}
        <ChatBubbleImages images={message.images} messageId={message.id} />
        {message.sessionContext ? (
          <p className={`mt-1 text-[10px] ${mine ? "text-white/70" : "text-[var(--muted)]"}`}>
            {localizeChatSessionContext(message.sessionContext, locale)}
          </p>
        ) : null}
      </div>
    </article>
  );
}
