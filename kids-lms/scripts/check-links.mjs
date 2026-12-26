#!/usr/bin/env node
/**
 * Pre-deploy link checker for kids-lms/data/global-canvas-resources.json
 * Fetches every url / urlEn; fails on HTTP >= 400, soft-404 title/body, or cross-domain redirect.
 */
import { readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const jsonPath = join(root, "data", "global-canvas-resources.json");
const hub = JSON.parse(readFileSync(jsonPath, "utf8"));

const SOFT_404 =
  /404|not found|something went wrong|page not found|oops\.\.\.page not found|requested page not found|we couldn.?t find the page|the page you were looking for doesn.?t exist/i;

/** Canonical JSON URLs that often return 403/CAPTCHA to automated fetch — keep URLs; do not rewrite. */
const KNOWN_BOT_BLOCKS = new Set([
  "wwf-wild-classroom",
  "wwf-vn-elephant-vi",
  "wwf-vn-elephant-en",
  "wwf-species-directory",
  "iucn-home",
  "iucn-asian-elephant",
  "s27-elephant-vi",
  "s27-mangrove-wwf",
  "s27-mangrove-amnh",
  "s27-seaotter-bbc",
]);

function collectSlots() {
  const slots = [];
  for (const [sectionKey, section] of Object.entries(hub.evergreen.sections)) {
    for (const item of section.items) {
      slots.push({
        id: item.id,
        field: "url",
        url: item.url,
        where: `evergreen.${sectionKey}`,
      });
      if (item.urlEn) {
        slots.push({
          id: item.id,
          field: "urlEn",
          url: item.urlEn,
          where: `evergreen.${sectionKey}`,
        });
      }
    }
  }
  for (const item of hub.seasons["2027"].links) {
    slots.push({
      id: item.id,
      field: "url",
      url: item.url,
      where: "seasons.2027.links",
    });
    if (item.urlEn) {
      slots.push({
        id: item.id,
        field: "urlEn",
        url: item.urlEn,
        where: "seasons.2027.links",
      });
    }
  }
  return slots;
}

function hostOf(u) {
  try {
    return new URL(u).hostname.replace(/^www\./, "");
  } catch {
    return "";
  }
}

/** Treat common video short-link hosts as same site family. */
function hostFamily(host) {
  const h = (host || "").toLowerCase();
  if (h === "youtu.be" || h.endsWith("youtube.com")) return "youtube";
  return h;
}

async function checkOne(slot) {
  const started = Date.now();
  try {
    const res = await fetch(slot.url, {
      redirect: "follow",
      headers: {
        "user-agent":
          "Mozilla/5.0 (compatible; ATH-KidsLMS-LinkCheck/1.0; +https://kids.arttutorhanoi.com)",
        accept: "text/html,application/xhtml+xml",
      },
      signal: AbortSignal.timeout(25000),
    });
    const finalUrl = res.url || slot.url;
    const status = res.status;
    const text = await res.text();
    const titleMatch = text.match(/<title[^>]*>([\s\S]*?)<\/title>/i);
    const title = (titleMatch?.[1] || "").replace(/\s+/g, " ").trim().slice(0, 120);
    const bodySnippet = text
      .replace(/<script[\s\S]*?<\/script>/gi, " ")
      .replace(/<style[\s\S]*?<\/style>/gi, " ")
      .replace(/<[^>]+>/g, " ")
      .replace(/\s+/g, " ")
      .trim()
      .slice(0, 400);

    const soft =
      SOFT_404.test(title) || SOFT_404.test(bodySnippet.slice(0, 280));
    const crossHost =
      hostOf(finalUrl) &&
      hostOf(slot.url) &&
      hostFamily(hostOf(finalUrl)) !== hostFamily(hostOf(slot.url));
    const httpFail = status >= 400;
    const ok = !httpFail && !soft && !crossHost;
    return {
      ...slot,
      status,
      finalUrl,
      title,
      ms: Date.now() - started,
      ok,
      reason: httpFail
        ? `HTTP ${status}`
        : soft
          ? "soft-404"
          : crossHost
            ? `redirect-host ${hostOf(slot.url)} → ${hostOf(finalUrl)}`
            : "",
    };
  } catch (err) {
    return {
      ...slot,
      status: 0,
      finalUrl: slot.url,
      title: "",
      ms: Date.now() - started,
      ok: false,
      reason: String(err?.message || err).slice(0, 120),
    };
  }
}

const slots = collectSlots();
console.log(`Checking ${slots.length} url slots from ${jsonPath}\n`);

const results = [];
for (const slot of slots) {
  const row = await checkOne(slot);
  results.push(row);
  const mark = row.ok ? "OK " : "FAIL";
  console.log(
    `${mark}\t${row.status}\t${row.id}.${row.field}\t${row.reason || ""}\t${row.url}`,
  );
}

const ok = results.filter((r) => r.ok).length;
const fail = results.filter((r) => !r.ok);
const known = fail.filter((r) => KNOWN_BOT_BLOCKS.has(r.id));
const unexpected = fail.filter((r) => !KNOWN_BOT_BLOCKS.has(r.id));
console.log("\n=== SUMMARY ===");
console.log(
  `ok=${ok} fail=${fail.length} (known-bot-blocks=${known.length} unexpected=${unexpected.length}) total=${results.length}`,
);
if (known.length) {
  console.log("\nKnown bot-blocks (URLs kept as in JSON — not rewritten):");
  for (const r of known) {
    console.log(`- WARN ${r.id}.${r.field} [${r.reason}] ${r.url}`);
  }
}
if (unexpected.length) {
  console.log("\nUnexpected failures:");
  for (const r of unexpected) {
    console.log(`- ${r.id}.${r.field} [${r.reason}] ${r.url} → ${r.finalUrl} | ${r.title}`);
  }
  process.exitCode = 1;
}
