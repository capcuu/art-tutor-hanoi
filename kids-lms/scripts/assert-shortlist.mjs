#!/usr/bin/env node
/**
 * Build-time check: every id in nen-xem-shortlist.json must resolve in
 * global-canvas-resources.json (evergreen + season links).
 */
import { readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const hub = JSON.parse(
  readFileSync(join(root, "data", "global-canvas-resources.json"), "utf8"),
);
const shortlist = JSON.parse(
  readFileSync(join(root, "data", "nen-xem-shortlist.json"), "utf8"),
);

const byId = new Map();
for (const section of Object.values(hub.evergreen.sections)) {
  for (const item of section.items || []) {
    if (item?.id) byId.set(item.id, item);
  }
}
for (const item of hub.seasons?.["2027"]?.links || []) {
  if (item?.id) byId.set(item.id, item);
}

const ids = [
  ...(shortlist.mustSee || []),
  ...(shortlist.more || []),
  ...(shortlist.teacherOnly || []),
  ...Object.values(shortlist.sessions || {}).flat(),
];

const missing = [...new Set(ids)].filter((id) => !byId.has(id));
if (missing.length) {
  console.error("FAIL: shortlist ids missing from catalog JSON:");
  for (const id of missing) console.error(" -", id);
  process.exit(1);
}

const requiredSessions = [
  "session-intro",
  "session-1",
  "session-2",
  "session-3",
  "session-4",
  "session-5",
  "session-6",
];
for (const key of requiredSessions) {
  const list = shortlist.sessions?.[key];
  if (!Array.isArray(list) || list.length === 0) {
    console.error(`FAIL: shortlist.sessions.${key} must be a non-empty array`);
    process.exit(1);
  }
}

console.log(
  `assert-shortlist: OK (mustSee=${shortlist.mustSee.length}, more=${shortlist.more.length}, teacherOnly=${shortlist.teacherOnly.length}, sessionKeys=${requiredSessions.length})`,
);
