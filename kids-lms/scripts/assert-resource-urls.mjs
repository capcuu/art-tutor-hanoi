#!/usr/bin/env node
/**
 * Build-time check:
 * 1) Every external href rendered under /resources/ must exist in JSON url/urlEn.
 * 2) The 10 restored canonical URLs must match JSON and appear in the client bundle
 *    (age-filtered SSR HTML may omit some cards until client filter expands).
 */
import { readFileSync, readdirSync, statSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const jsonPath = join(root, "data", "global-canvas-resources.json");
const outDir = join(root, "out");

const hub = JSON.parse(readFileSync(jsonPath, "utf8"));
const allowed = new Set();
const byId = new Map();

function walk(obj) {
  if (!obj || typeof obj !== "object") return;
  if (Array.isArray(obj)) return obj.forEach(walk);
  if (obj.id && typeof obj.url === "string") byId.set(obj.id, obj);
  for (const [k, v] of Object.entries(obj)) {
    if ((k === "url" || k === "urlEn") && typeof v === "string" && /^https?:\/\//i.test(v)) {
      allowed.add(v);
      allowed.add(v.replace(/\/$/, ""));
    } else walk(v);
  }
}
walk(hub);

function listFiles(dir, pred, acc = []) {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    const st = statSync(p);
    if (st.isDirectory()) listFiles(p, pred, acc);
    else if (pred(name)) acc.push(p);
  }
  return acc;
}

function inAllowed(u) {
  return allowed.has(u) || allowed.has(u.replace(/\/$/, ""));
}

const resourcesHtml = join(outDir, "resources", "index.html");
let html;
try {
  html = readFileSync(resourcesHtml, "utf8");
} catch {
  console.error(`FAIL: missing ${resourcesHtml} — run next build first`);
  process.exit(1);
}

const hrefs = [...html.matchAll(/href="(https?:\/\/[^"]+)"/gi)].map((m) => m[1]);
const unique = [...new Set(hrefs)];
const missing = unique.filter((u) => !inAllowed(u));

console.log(
  `assert-resource-urls: ${unique.length} external hrefs on /resources/, ${allowed.size} JSON url slots`,
);
if (missing.length) {
  console.error("FAIL: rendered URLs not in JSON:");
  for (const u of missing) console.error(" -", u);
  process.exit(1);
}

const must = {
  "wwf-wild-classroom":
    "https://www.worldwildlife.org/resources/teaching-resources/",
  "wwf-vn-elephant-vi": "https://wwf-vietnam.exposure.co/s-mnh-bo-tn-voi",
  "wwf-vn-elephant-en":
    "https://wwf-vietnam-english.exposure.co/saving-wild-elephants-in-yok-don-national-park",
  "wwf-species-directory": "https://www.worldwildlife.org/species",
  "iucn-home": "https://www.iucnredlist.org/",
  "iucn-asian-elephant":
    "https://www.iucnredlist.org/species/7140/45818198",
  "s27-elephant-vi": "https://wwf-vietnam.exposure.co/s-mnh-bo-tn-voi",
  "s27-mangrove-wwf":
    "https://www.worldwildlife.org/resources/explainers/mighty-mangroves/",
  "s27-mangrove-amnh":
    "https://www.amnh.org/explore/videos/biodiversity/mangroves/what-is-a-mangrove",
  "s27-seaotter-bbc":
    "https://www.bbclearninghub.com/videos/sea-otters-kelp",
};

const bundleText = listFiles(outDir, (n) => /\.(html|js)$/.test(n))
  .map((f) => readFileSync(f, "utf8"))
  .join("\n");

for (const [id, url] of Object.entries(must)) {
  const item = byId.get(id);
  if (!item) {
    console.error(`FAIL: id ${id} missing from JSON`);
    process.exit(1);
  }
  const actual = (item.url || "").replace(/\/$/, "");
  const expect = url.replace(/\/$/, "");
  if (actual !== expect) {
    console.error(`FAIL: JSON url for ${id} is ${item.url}, expected ${url}`);
    process.exit(1);
  }
  if (!bundleText.includes(expect)) {
    console.error(`FAIL: restored URL for ${id} missing from build output: ${url}`);
    process.exit(1);
  }
}

console.log("assert-resource-urls: OK (HTML ⊆ JSON; 10 restored URLs in JSON + bundle)");
