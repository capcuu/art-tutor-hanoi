import { getSession, sessionListLabel, uiCopy } from "@/lib/content";
import type { Locale } from "@/lib/types";

const ENDPOINT = "/api/chat.php";
const TIMEOUT_MS = 15000;

export type ChatMessage = {
  id: number;
  sender: "student" | "teacher";
  sessionContext: string | null;
  body: string;
  createdAt: string;
};

export type ChatThreadSummary = {
  username: string;
  displayName: string;
  latestId: number;
  latestBody: string;
  latestAt: string;
  latestSender: "student" | "teacher";
  unread: boolean;
};

export type ChatSendResult =
  | { ok: true; message: ChatMessage }
  | { ok: false; reason: "login" | "rate" | "invalid" | "unavailable" };

type ChatOp<T> = { ok: true; data: T } | { ok: false; reason: "login" | "unavailable" };

export function chatPageContext(pathname: string, locale: Locale): string {
  const path = (pathname || "/").replace(/\/+$/, "") || "/";
  const pick = (copy: { vi: string; en: string }) => copy[locale];
  if (path === "/") return pick(uiCopy.chatContextHome);
  if (path === "/resources") return pick(uiCopy.chatContextResources);
  if (path === "/gallery") return pick(uiCopy.chatContextGallery);
  if (path === "/teacher") return pick(uiCopy.chatContextTeacher);
  const match = /^\/sessions\/([^/]+)$/.exec(path);
  if (match) {
    const session = getSession(decodeURIComponent(match[1]));
    if (session) return sessionListLabel(session, pick);
  }
  return pick(uiCopy.chatContextOther);
}

export function mergeChatMessages(current: ChatMessage[], incoming: ChatMessage[]): ChatMessage[] {
  const byId = new Map<number, ChatMessage>();
  for (const message of current) byId.set(message.id, message);
  for (const message of incoming) byId.set(message.id, message);
  return [...byId.values()].sort((a, b) => a.id - b.id);
}

function errorCode(data: unknown): string {
  if (!data || typeof data !== "object") return "";
  const error = (data as { error?: unknown }).error;
  return typeof error === "string" ? error : "";
}

function parseMessage(value: unknown): ChatMessage | null {
  if (!value || typeof value !== "object") return null;
  const row = value as Record<string, unknown>;
  if (typeof row.id !== "number" || !Number.isInteger(row.id) || row.id < 1) return null;
  if (row.sender !== "student" && row.sender !== "teacher") return null;
  if (typeof row.body !== "string" || row.body.length < 1 || row.body.length > 8000) return null;
  if (typeof row.createdAt !== "string" || row.createdAt.length < 10 || row.createdAt.length > 40) {
    return null;
  }
  let sessionContext: string | null = null;
  if (row.sessionContext != null) {
    if (typeof row.sessionContext !== "string" || row.sessionContext.length > 80) return null;
    sessionContext = row.sessionContext;
  }
  return {
    id: row.id,
    sender: row.sender,
    sessionContext,
    body: row.body,
    createdAt: row.createdAt,
  };
}

function parseMessages(value: unknown): ChatMessage[] | null {
  if (!Array.isArray(value)) return null;
  const messages: ChatMessage[] = [];
  for (const item of value) {
    const message = parseMessage(item);
    if (!message) return null;
    messages.push(message);
  }
  return messages;
}

function parseThread(value: unknown): ChatThreadSummary | null {
  if (!value || typeof value !== "object") return null;
  const row = value as Record<string, unknown>;
  if (typeof row.username !== "string" || row.username.length < 1 || row.username.length > 40) {
    return null;
  }
  if (typeof row.displayName !== "string" || row.displayName.length < 1 || row.displayName.length > 200) {
    return null;
  }
  if (typeof row.latestId !== "number" || !Number.isInteger(row.latestId) || row.latestId < 1) {
    return null;
  }
  if (typeof row.latestBody !== "string" || row.latestBody.length < 1 || row.latestBody.length > 8000) {
    return null;
  }
  if (typeof row.latestAt !== "string" || row.latestAt.length < 10 || row.latestAt.length > 40) {
    return null;
  }
  if (row.latestSender !== "student" && row.latestSender !== "teacher") return null;
  if (typeof row.unread !== "boolean") return null;
  return {
    username: row.username,
    displayName: row.displayName,
    latestId: row.latestId,
    latestBody: row.latestBody,
    latestAt: row.latestAt,
    latestSender: row.latestSender,
    unread: row.unread,
  };
}

async function requestChat(
  init:
    | { method: "GET"; query: Record<string, string> }
    | { method: "POST"; body: Record<string, unknown> },
): Promise<{ status: number; data: unknown } | null> {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), TIMEOUT_MS);
  try {
    const query = init.method === "GET" ? `?${new URLSearchParams(init.query).toString()}` : "";
    const res = await fetch(`${ENDPOINT}${query}`, {
      method: init.method,
      headers:
        init.method === "POST"
          ? { Accept: "application/json", "Content-Type": "application/json" }
          : { Accept: "application/json" },
      body: init.method === "POST" ? JSON.stringify(init.body) : undefined,
      signal: ctrl.signal,
      cache: "no-store",
      credentials: "include",
    });
    let data: unknown = null;
    try {
      data = await res.json();
    } catch {
      data = null;
    }
    return { status: res.status, data };
  } catch {
    return null;
  } finally {
    clearTimeout(timer);
  }
}

function failReason(status: number, data: unknown): ChatSendResult {
  if (status === 401) return { ok: false, reason: "login" };
  if (status === 429 || errorCode(data) === "rate_limited") return { ok: false, reason: "rate" };
  if (status === 400) return { ok: false, reason: "invalid" };
  return { ok: false, reason: "unavailable" };
}

export async function loadMyChat(since = 0): Promise<ChatOp<ChatMessage[]>> {
  const query: Record<string, string> = { action: "messages" };
  if (since > 0) query.since = String(since);
  const res = await requestChat({ method: "GET", query });
  if (!res || res.status !== 200) {
    return { ok: false, reason: res?.status === 401 ? "login" : "unavailable" };
  }
  const messages = parseMessages(
    res.data && typeof res.data === "object" ? (res.data as { messages?: unknown }).messages : null,
  );
  if (!messages) return { ok: false, reason: "unavailable" };
  return { ok: true, data: messages };
}

export async function sendMyChat(body: string, sessionContext: string): Promise<ChatSendResult> {
  const res = await requestChat({
    method: "POST",
    body: { action: "send", body, sessionContext },
  });
  if (!res || res.status !== 200) return failReason(res?.status ?? 0, res?.data);
  const message = parseMessage(
    res.data && typeof res.data === "object" ? (res.data as { message?: unknown }).message : null,
  );
  if (!message) return { ok: false, reason: "unavailable" };
  return { ok: true, message };
}

export async function loadTeacherThreads(): Promise<ChatOp<ChatThreadSummary[]>> {
  const res = await requestChat({
    method: "GET",
    query: { action: "threads", role: "teacher" },
  });
  if (!res || res.status !== 200 || !res.data || typeof res.data !== "object") {
    return { ok: false, reason: "unavailable" };
  }
  const rows = (res.data as { threads?: unknown }).threads;
  if (!Array.isArray(rows)) return { ok: false, reason: "unavailable" };
  const threads: ChatThreadSummary[] = [];
  for (const row of rows) {
    const thread = parseThread(row);
    if (!thread) return { ok: false, reason: "unavailable" };
    threads.push(thread);
  }
  return { ok: true, data: threads };
}

export async function loadTeacherChat(
  username: string,
  since = 0,
): Promise<ChatOp<{ displayName: string; messages: ChatMessage[] }>> {
  const query: Record<string, string> = { action: "thread", role: "teacher", username };
  if (since > 0) query.since = String(since);
  const res = await requestChat({ method: "GET", query });
  if (!res || res.status !== 200 || !res.data || typeof res.data !== "object") {
    return { ok: false, reason: "unavailable" };
  }
  const data = res.data as { student?: unknown; messages?: unknown };
  const student = data.student;
  if (!student || typeof student !== "object") return { ok: false, reason: "unavailable" };
  const displayName = (student as { displayName?: unknown }).displayName;
  if (typeof displayName !== "string" || displayName.length < 1) {
    return { ok: false, reason: "unavailable" };
  }
  const messages = parseMessages(data.messages);
  if (!messages) return { ok: false, reason: "unavailable" };
  return { ok: true, data: { displayName, messages } };
}

export async function replyTeacherChat(username: string, body: string): Promise<ChatSendResult> {
  const res = await requestChat({
    method: "POST",
    body: { action: "reply", role: "teacher", username, body },
  });
  if (!res || res.status !== 200) return failReason(res?.status ?? 0, res?.data);
  const message = parseMessage(
    res.data && typeof res.data === "object" ? (res.data as { message?: unknown }).message : null,
  );
  if (!message) return { ok: false, reason: "unavailable" };
  return { ok: true, message };
}
