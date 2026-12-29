"use client";

import { useEffect, useRef, useState, type FormEvent, type KeyboardEvent } from "react";
import { uiCopy } from "@/lib/content";
import {
  loadTeacherChat,
  loadTeacherThreads,
  chatPreviewText,
  mergeChatMessages,
  replyTeacherChat,
  type ChatMessage,
  type ChatThreadSummary,
} from "@/lib/chatServer";
import { useAppUi } from "@/lib/i18n";
import { formatThreadStamp } from "@/lib/submissionThread";
import {
  ChatBubbleImages,
  ChatImageButton,
  ChatPendingImages,
  chatImageCopy,
  useChatImages,
} from "./ChatImages";

const POLL_MS = 4000;

export function TeacherChat() {
  const { t } = useAppUi();
  const [threads, setThreads] = useState<ChatThreadSummary[]>([]);
  const [selected, setSelected] = useState("");
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [draft, setDraft] = useState("");
  const [sending, setSending] = useState(false);
  const [error, setError] = useState("");
  const [loadError, setLoadError] = useState(false);
  const scrollerRef = useRef<HTMLDivElement>(null);
  const attach = useChatImages();
  const [loadedUser, setLoadedUser] = useState(selected);
  if (selected !== loadedUser) {
    setLoadedUser(selected);
    setMessages([]);
    setError("");
    attach.clear();
  }
  const active = threads.find((thread) => thread.username === selected) ?? null;

  useEffect(() => {
    let cancel = false;
    async function load() {
      if (document.visibilityState === "hidden") return;
      const result = await loadTeacherThreads();
      if (cancel) return;
      if (!result.ok) {
        setLoadError(true);
        return;
      }
      setLoadError(false);
      setThreads(result.data);
    }
    void load();
    const timer = window.setInterval(() => void load(), POLL_MS);
    function onVisible() {
      if (document.visibilityState === "visible") void load();
    }
    document.addEventListener("visibilitychange", onVisible);
    return () => {
      cancel = true;
      window.clearInterval(timer);
      document.removeEventListener("visibilitychange", onVisible);
    };
  }, []);

  useEffect(() => {
    if (!selected) return;
    let cancel = false;

    async function load() {
      if (document.visibilityState === "hidden") return;
      const result = await loadTeacherChat(selected);
      if (cancel) return;
      if (!result.ok) {
        setError(t(uiCopy.chatLoadFailed));
        return;
      }
      setError("");
      setMessages((current) => mergeChatMessages(current, result.data.messages));
    }

    void load();
    const timer = window.setInterval(() => void load(), POLL_MS);
    return () => {
      cancel = true;
      window.clearInterval(timer);
    };
  }, [selected, t]);

  const tailId = messages.at(-1)?.id ?? 0;
  useEffect(() => {
    const el = scrollerRef.current;
    if (!el) return;
    el.scrollTop = el.scrollHeight;
  }, [tailId]);

  async function onReply(event?: FormEvent) {
    event?.preventDefault();
    const text = draft.trim();
    const images = attach.dataUrls;
    if ((!text && images.length === 0) || sending || attach.preparing || !selected) return;
    setSending(true);
    setError("");
    const result = await replyTeacherChat(selected, text, images);
    setSending(false);
    if (!result.ok) {
      if (result.reason === "rate") setError(t(uiCopy.chatRate));
      else if (result.reason === "too_large") setError(t(chatImageCopy.tooLarge));
      else if (result.reason === "image") setError(t(chatImageCopy.rejected));
      else setError(t(uiCopy.chatFailed));
      return;
    }
    setDraft("");
    attach.clear();
    setMessages((current) => mergeChatMessages(current, [result.message]));
    setThreads((current) =>
      current.map((thread) =>
        thread.username === selected
          ? {
              ...thread,
              latestId: result.message.id,
              latestBody: chatPreviewText(result.message.body, result.message.images),
              latestAt: result.message.createdAt,
              latestSender: "teacher",
              unread: false,
            }
          : thread,
      ),
    );
  }

  function onKey(event: KeyboardEvent<HTMLTextAreaElement>) {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();
      void onReply();
    }
  }

  return (
    <section className="rounded-2xl border border-[var(--line)] bg-white/80 p-5">
      <h2 className="font-[family-name:var(--font-display)] text-xl text-[var(--navy)]">
        {t(uiCopy.teacherChatTitle)}
      </h2>
      {loadError ? (
        <p className="mt-3 text-sm text-[var(--accent-ink)]">{t(uiCopy.chatLoadFailed)}</p>
      ) : null}
      {threads.length === 0 && !loadError ? (
        <p className="mt-3 text-sm text-[var(--muted)]">{t(uiCopy.teacherChatEmpty)}</p>
      ) : null}
      {threads.length > 0 ? (
        <ul className="mt-4 space-y-2">
          {threads.map((thread) => {
            const stamp = formatThreadStamp(thread.latestAt);
            const pressed = thread.username === selected;
            return (
              <li key={thread.username}>
                <button
                  type="button"
                  aria-pressed={pressed}
                  onClick={() => setSelected(thread.username)}
                  className={`w-full rounded-xl border px-3 py-2 text-left transition ${
                    pressed
                      ? "border-[var(--navy)] bg-[var(--mint)]"
                      : "border-[var(--line)] bg-white hover:border-[var(--teal)]"
                  }`}
                >
                  <span className="flex items-center justify-between gap-2">
                    <span className="truncate text-sm font-semibold text-[var(--navy)]">
                      {thread.displayName}
                      {thread.displayName !== thread.username ? (
                        <span className="ml-1.5 font-normal text-[var(--muted)]">· {thread.username}</span>
                      ) : null}
                    </span>
                    {thread.unread ? (
                      <span className="shrink-0 rounded-full bg-[var(--accent)] px-2 py-0.5 text-[10px] font-semibold text-[var(--accent-ink)]">
                        {t(uiCopy.chatUnread)}
                      </span>
                    ) : null}
                  </span>
                  <span className="mt-1 block truncate text-xs text-[var(--muted)]">
                    {thread.latestBody}
                    {stamp ? ` · ${stamp}` : ""}
                  </span>
                </button>
              </li>
            );
          })}
        </ul>
      ) : null}

      {selected ? (
        <div className="mt-4 border-t border-[var(--line)] pt-4">
          <p className="text-sm font-semibold text-[var(--navy)]">
            {active?.displayName ?? selected}
            {active && active.displayName !== active.username ? (
              <span className="ml-1.5 font-normal text-[var(--muted)]">· {active.username}</span>
            ) : null}
          </p>
          <div
            ref={scrollerRef}
            className="mt-3 max-h-80 space-y-2 overflow-y-auto rounded-xl bg-[var(--bg)] px-3 py-3"
          >
            {messages.length === 0 ? (
              <p className="text-sm text-[var(--muted)]">{t(uiCopy.chatEmpty)}</p>
            ) : (
              messages.map((message) => {
                const mine = message.sender === "teacher";
                const stamp = formatThreadStamp(message.createdAt);
                return (
                  <article key={message.id} className={`flex ${mine ? "justify-end" : "justify-start"}`}>
                    <div
                      className={`max-w-[85%] rounded-2xl px-3 py-2 ${
                        mine ? "bg-[var(--navy)] text-white" : "bg-white text-[var(--navy)]"
                      }`}
                    >
                      <p
                        className={`text-[10px] font-semibold ${
                          mine ? "text-white/75" : "text-[var(--teal-dark)]"
                        }`}
                      >
                        {mine ? t(uiCopy.chatTeacher) : (active?.displayName ?? selected)}
                        {stamp ? ` · ${stamp}` : ""}
                        {message.sessionContext ? ` · ${message.sessionContext}` : ""}
                      </p>
                      {message.body ? (
                        <p className="mt-1 whitespace-pre-wrap break-words text-sm leading-relaxed">
                          {message.body}
                        </p>
                      ) : null}
                      <ChatBubbleImages images={message.images} messageId={message.id} />
                    </div>
                  </article>
                );
              })
            )}
          </div>
          <form className="mt-3" onSubmit={(event) => void onReply(event)}>
            <ChatPendingImages state={attach} />
            <textarea
              value={draft}
              onChange={(event) => setDraft(event.target.value)}
              onKeyDown={onKey}
              rows={3}
              maxLength={2000}
              placeholder={t(uiCopy.teacherChatPlaceholder)}
              className="w-full resize-none rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-sm text-[var(--navy)] outline-none ring-[var(--teal)]/30 focus:ring-2"
            />
            {error ? <p className="mt-2 text-sm text-[var(--danger)]">{error}</p> : null}
            <div className="mt-2 flex items-center gap-2">
            <ChatImageButton state={attach} disabled={sending} />
            <button
              type="submit"
              disabled={sending || attach.preparing || (draft.trim() === "" && attach.images.length === 0)}
              className="rounded-full bg-[var(--teal)] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[var(--teal-dark)] disabled:cursor-not-allowed disabled:opacity-45"
            >
              {t(uiCopy.teacherChatSend)}
            </button>
            </div>
          </form>
        </div>
      ) : threads.length > 0 ? (
        <p className="mt-4 text-sm text-[var(--muted)]">{t(uiCopy.teacherChatPick)}</p>
      ) : null}
    </section>
  );
}
