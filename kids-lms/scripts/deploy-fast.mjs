#!/usr/bin/env node
/**
 * Incremental FTPS upload for kids-lms/out.
 * Overwrites changed files in place. Never deletes or renames anything on the host.
 * Loads .env.local at runtime and never prints secrets.
 */
import { execFileSync } from "node:child_process";
import { createHash } from "node:crypto";
import { existsSync, mkdirSync, readFileSync, readdirSync, statSync, writeFileSync } from "node:fs";
import { dirname, join, relative, sep } from "node:path";
import { fileURLToPath } from "node:url";
import { Writable } from "node:stream";
import ftp from "basic-ftp";

const root = join(dirname(fileURLToPath(import.meta.url)), "..");
const outDir = join(root, "out");
const envPath = join(root, ".env.local");
const cacheDir = join(root, ".deploy-cache");
const cacheManifestPath = join(cacheDir, "manifest.json");
const manifestName = ".deploy-manifest.json";

const dirLocks = new Map();

function parseArgs(argv) {
  return {
    dryRun: argv.includes("--dry-run"),
    force: argv.includes("--force"),
  };
}

function loadEnvFile(filePath) {
  if (!existsSync(filePath)) return;
  if (typeof process.loadEnvFile === "function") {
    try {
      process.loadEnvFile(filePath);
    } catch {
      console.error("Không đọc được file môi trường");
      process.exit(1);
    }
    return;
  }
  let text;
  try {
    text = readFileSync(filePath, "utf8");
  } catch {
    console.error("Không đọc được file môi trường");
    process.exit(1);
  }
  for (const raw of text.split(/\r?\n/)) {
    const line = raw.trim();
    if (!line || line.startsWith("#")) continue;
    const eq = line.indexOf("=");
    if (eq <= 0) continue;
    const key = line.slice(0, eq).trim();
    if (!/^[A-Za-z_][A-Za-z0-9_]*$/.test(key)) continue;
    let value = line.slice(eq + 1).trim();
    if (
      value.length >= 2 &&
      ((value.startsWith('"') && value.endsWith('"')) ||
        (value.startsWith("'") && value.endsWith("'")))
    ) {
      value = value.slice(1, -1);
    }
    if (process.env[key] === undefined) process.env[key] = value;
  }
}

function requireConfig() {
  const missing = ["FTP_HOST", "FTP_USER", "FTP_PASSWORD"].filter((key) => !process.env[key]);
  if (missing.length) {
    console.error(`Thiếu biến môi trường: ${missing.join(", ")}`);
    process.exit(1);
  }
  return {
    host: process.env.FTP_HOST,
    user: process.env.FTP_USER,
    password: process.env.FTP_PASSWORD,
    remoteDir: process.env.FTP_REMOTE_DIR || "/kids-lms",
  };
}

function redact(message, cfg) {
  let text = String(message ?? "");
  for (const secret of [cfg?.password, cfg?.user, cfg?.host]) {
    if (typeof secret === "string" && secret.length >= 4) text = text.split(secret).join("***");
  }
  return text;
}

function safeError(err, cfg) {
  const code = err && (typeof err.code === "number" || typeof err.code === "string") ? String(err.code) : "lỗi";
  const message = redact(err && err.message ? err.message : err, cfg);
  return `${code}: ${message}`;
}

function errorCode(err) {
  if (err && (typeof err.code === "number" || typeof err.code === "string")) return String(err.code);
  return "lỗi";
}

function isConnectionError(err) {
  if (!err) return false;
  const net = new Set([
    "ECONNRESET",
    "ECONNREFUSED",
    "ETIMEDOUT",
    "EPIPE",
    "ENOTFOUND",
    "EAI_AGAIN",
    "ECONNABORTED",
    "ENETUNREACH",
    "EHOSTUNREACH",
    "EPROTO",
  ]);
  if (typeof err.code === "string" && net.has(err.code)) return true;
  if (typeof err.code === "number" && (err.code === 421 || err.code === 425 || err.code === 426)) return true;
  return /socket|timed out|timeout|ECONN|hang up|broken pipe|control socket/i.test(String(err.message || ""));
}

function joinRemote(rootDir, rel) {
  const base = String(rootDir || "/kids-lms").replace(/\/+$/, "");
  const clean = String(rel).replace(/^\/+/, "");
  return `${base}/${clean}`;
}

function remoteDirFor(rootDir, rel) {
  const full = joinRemote(rootDir, rel);
  const slash = full.lastIndexOf("/");
  return slash <= 0 ? "/" : full.slice(0, slash);
}

function remoteName(rel) {
  const slash = rel.lastIndexOf("/");
  return slash === -1 ? rel : rel.slice(slash + 1);
}

function groupIndex(rel) {
  if (rel.startsWith("_next/")) return 0;
  if (/^sessions\/[^/]+\/index\.html$/.test(rel)) return 2;
  return 1;
}

function collectFiles(dir) {
  const files = new Map();
  function walk(current) {
    for (const ent of readdirSync(current, { withFileTypes: true })) {
      if (ent.name === ".DS_Store") continue;
      const full = join(current, ent.name);
      if (ent.isDirectory()) {
        walk(full);
        continue;
      }
      if (!ent.isFile() && !ent.isSymbolicLink()) continue;
      const st = statSync(full);
      if (!st.isFile()) continue;
      const rel = relative(dir, full).split(sep).join("/");
      const sha = createHash("sha1").update(readFileSync(full)).digest("hex");
      files.set(rel, sha);
    }
  }
  walk(dir);
  return files;
}

function currentCommit() {
  try {
    return execFileSync("git", ["rev-parse", "HEAD"], {
      cwd: root,
      encoding: "utf8",
      stdio: ["ignore", "pipe", "ignore"],
    }).trim();
  } catch {
    return "";
  }
}

function buildManifest(fileMap) {
  const files = {};
  for (const rel of [...fileMap.keys()].sort()) files[rel] = fileMap.get(rel);
  return {
    version: 1,
    generatedAt: new Date().toISOString(),
    commit: currentCommit(),
    files,
  };
}

function readCache() {
  try {
    const parsed = JSON.parse(readFileSync(cacheManifestPath, "utf8"));
    if (!parsed || typeof parsed !== "object" || !parsed.files || typeof parsed.files !== "object" || Array.isArray(parsed.files)) {
      return null;
    }
    return parsed;
  } catch {
    return null;
  }
}

function writeCache(manifest) {
  mkdirSync(cacheDir, { recursive: true });
  writeFileSync(cacheManifestPath, `${JSON.stringify(manifest, null, 2)}\n`);
}

async function connect(cfg) {
  const client = new ftp.Client(30_000);
  client.ftp.verbose = false;
  try {
    await client.access({
      host: cfg.host,
      port: 21,
      user: cfg.user,
      password: cfg.password,
      secure: true,
      // Bluehost's FTPS certificate is for bluehost.com, not the FTP hostname.
      secureOptions: { servername: process.env.FTP_TLS_SERVERNAME || "bluehost.com" },
    });
  } catch (err) {
    try {
      client.close();
    } catch {
      /* ignore */
    }
    const wrapped = new Error(redact(err && err.message ? err.message : "Không kết nối được FTPS", cfg));
    wrapped.code = err && err.code !== undefined ? err.code : "lỗi";
    throw wrapped;
  }
  return client;
}

async function downloadManifest(client, remotePath) {
  const chunks = [];
  const sink = new Writable({
    write(chunk, _encoding, callback) {
      chunks.push(Buffer.isBuffer(chunk) ? chunk : Buffer.from(chunk));
      callback();
    },
  });
  try {
    await client.downloadTo(sink, remotePath);
  } catch (err) {
    if (err && (err.code === 550 || err.code === "550")) return null;
    throw err;
  }
  let text = Buffer.concat(chunks).toString("utf8");
  if (text.charCodeAt(0) === 0xfeff) text = text.slice(1);
  let parsed;
  try {
    parsed = JSON.parse(text);
  } catch {
    throw new Error("manifest từ xa không phải JSON hợp lệ");
  }
  if (!parsed || typeof parsed !== "object" || !parsed.files || typeof parsed.files !== "object" || Array.isArray(parsed.files)) {
    throw new Error("manifest từ xa không hợp lệ");
  }
  return parsed;
}

async function prepareDir(slot, remoteDir, createdDirs) {
  if (slot.cwd === remoteDir) return;
  if (!createdDirs.has(remoteDir)) {
    let pending = dirLocks.get(remoteDir);
    if (!pending) {
      const owner = slot;
      pending = (async () => {
        await owner.client.ensureDir(remoteDir);
        await owner.client.cd(remoteDir);
        owner.cwd = remoteDir;
        createdDirs.add(remoteDir);
      })();
      dirLocks.set(remoteDir, pending);
    }
    try {
      await pending;
    } finally {
      if (dirLocks.get(remoteDir) === pending) dirLocks.delete(remoteDir);
    }
  }
  if (slot.cwd !== remoteDir) {
    await slot.client.cd(remoteDir);
    slot.cwd = remoteDir;
  }
}

async function uploadWithRetry(slot, file, cfg, createdDirs) {
  let lastErr;
  for (let attempt = 1; attempt <= 3; attempt++) {
    try {
      if (!slot.client || slot.client.closed) {
        slot.client = await connect(cfg);
        slot.cwd = null;
      }
      await prepareDir(slot, file.remoteDir, createdDirs);
      await slot.client.uploadFrom(file.localPath, file.name);
      return;
    } catch (err) {
      lastErr = err;
      slot.cwd = null;
      if (attempt >= 3) break;
      if (isConnectionError(err) || !slot.client || slot.client.closed) {
        try {
          slot.client?.close();
        } catch {
          /* ignore */
        }
        slot.client = null;
      }
    }
  }
  throw lastErr;
}

async function uploadGroup(files, cfg, createdDirs, errors) {
  const size = Math.min(4, files.length);
  const slots = [];
  try {
    for (let i = 0; i < size; i++) slots.push({ client: await connect(cfg), cwd: null });
    const buckets = Array.from({ length: size }, () => []);
    files.forEach((file, index) => buckets[index % size].push(file));
    const counts = await Promise.all(
      slots.map(async (slot, index) => {
        let uploaded = 0;
        for (const file of buckets[index]) {
          try {
            await uploadWithRetry(slot, file, cfg, createdDirs);
            uploaded += 1;
            console.log(`tải lên ${file.rel}`);
          } catch (err) {
            const message = safeError(err, cfg);
            errors.push({ rel: file.rel, message });
            console.error(`lỗi ${file.rel}: ${message}`);
          }
        }
        return uploaded;
      }),
    );
    return counts.reduce((sum, count) => sum + count, 0);
  } finally {
    for (const slot of slots) {
      try {
        slot.client?.close();
      } catch {
        /* ignore */
      }
    }
  }
}

async function uploadManifest(cfg, manifest) {
  mkdirSync(cacheDir, { recursive: true });
  const tempPath = join(cacheDir, ".manifest-upload.json");
  const body = `${JSON.stringify(manifest, null, 2)}\n`;
  writeFileSync(tempPath, body);
  const remoteDir = remoteDirFor(cfg.remoteDir, manifestName);
  let client = null;
  let lastErr;
  try {
    for (let attempt = 1; attempt <= 3; attempt++) {
      try {
        if (!client || client.closed) client = await connect(cfg);
        await client.ensureDir(remoteDir);
        await client.cd(remoteDir);
        await client.uploadFrom(tempPath, manifestName);
        writeFileSync(cacheManifestPath, body);
        return;
      } catch (err) {
        lastErr = err;
        if (attempt >= 3) break;
        if (isConnectionError(err) || !client || client.closed) {
          try {
            client?.close();
          } catch {
            /* ignore */
          }
          client = null;
        }
      }
    }
  } finally {
    try {
      client?.close();
    } catch {
      /* ignore */
    }
  }
  throw lastErr;
}

function classify(local, remoteFiles, force, remoteRoot) {
  const upload = [];
  let skipped = 0;
  for (const [rel, sha] of local) {
    const prev = Object.prototype.hasOwnProperty.call(remoteFiles, rel) ? remoteFiles[rel] : undefined;
    let reason = null;
    if (prev === undefined) reason = "mới";
    else if (prev !== sha) reason = "đổi";
    else if (force) reason = "force";
    if (!reason) {
      skipped += 1;
      continue;
    }
    upload.push({
      rel,
      reason,
      localPath: join(outDir, rel),
      remoteDir: remoteDirFor(remoteRoot, rel),
      name: remoteName(rel),
    });
  }
  upload.sort((a, b) => a.rel.localeCompare(b.rel) || groupIndex(a.rel) - groupIndex(b.rel));
  const hostOnly = Object.keys(remoteFiles)
    .filter((rel) => !local.has(rel))
    .sort((a, b) => a.localeCompare(b));
  return { upload, skipped, hostOnly };
}

function printPlan(groups, hostOnly, willWriteManifest) {
  const labels = ["_next/", "các file khác", "sessions/**/index.html"];
  for (let i = 0; i < groups.length; i++) {
    console.log(`\nNhóm ${i + 1}: ${labels[i]} (${groups[i].length})`);
    for (const file of groups[i]) console.log(`  ${file.rel}  (${file.reason})`);
  }
  if (willWriteManifest) console.log("\nNhóm 4: .deploy-manifest.json  (ghi sau khi tải file)");
  console.log(`\nChỉ có trên host, giữ nguyên (${hostOnly.length}):`);
  for (const rel of hostOnly) console.log(`  ${rel}`);
}

function logGroupTime(index, phase, count) {
  console.log(`Nhóm ${index} ${phase} ${new Date().toISOString()} (${count} file)`);
}

async function main() {
  const started = Date.now();
  const { dryRun, force } = parseArgs(process.argv.slice(2));
  loadEnvFile(envPath);
  const cfg = requireConfig();
  console.log(`${dryRun ? "DRY RUN" : "DEPLOY"}  ${cfg.remoteDir}`);

  if (!existsSync(outDir) || !statSync(outDir).isDirectory()) {
    console.error("chạy npm run build trước");
    process.exit(1);
  }
  const local = collectFiles(outDir);
  if (local.size === 0) {
    console.error("chạy npm run build trước");
    process.exit(1);
  }

  const remoteManifestPath = joinRemote(cfg.remoteDir, manifestName);
  let manifest = null;
  try {
    const client = await connect(cfg);
    try {
      manifest = await downloadManifest(client, remoteManifestPath);
    } finally {
      client.close();
    }
    if (manifest) {
      writeCache(manifest);
      console.log("Nguồn manifest: host");
    } else {
      console.log("Chưa có manifest trên host. Mọi file sẽ được ghi đè tại chỗ.");
    }
  } catch (err) {
    if (!dryRun) {
      console.error(`Không tải được manifest: ${safeError(err, cfg)}`);
      process.exit(1);
    }
    const cached = readCache();
    if (cached) {
      manifest = cached;
      console.log(`Không kết nối được máy chủ (${errorCode(err)}). Dùng manifest cache cục bộ.`);
    } else {
      console.log(`Không kết nối được máy chủ (${errorCode(err)}) và không có cache. Coi mọi file là thay đổi.`);
    }
  }

  const remoteFiles = manifest && manifest.files ? manifest.files : {};
  const { upload, skipped, hostOnly } = classify(local, remoteFiles, force, cfg.remoteDir);
  const groups = [[], [], []];
  for (const file of upload) groups[groupIndex(file.rel)].push(file);
  for (const group of groups) group.sort((a, b) => a.rel.localeCompare(b.rel));

  const errors = [];
  let uploaded = 0;
  const hostMissingManifest = !manifest;
  const willWriteManifest = upload.length > 0 || hostMissingManifest;
  if (dryRun) {
    printPlan(groups, hostOnly, willWriteManifest);
  } else {
    const createdDirs = new Set();
    for (let i = 0; i < groups.length; i++) {
      const group = groups[i];
      if (group.length === 0) continue;
      logGroupTime(i + 1, "bắt đầu", group.length);
      let thrown = null;
      try {
        uploaded += await uploadGroup(group, cfg, createdDirs, errors);
      } catch (err) {
        thrown = err;
      }
      logGroupTime(i + 1, "kết thúc", group.length);
      if (thrown) {
        errors.push({ rel: "(kết nối)", message: safeError(thrown, cfg) });
        console.error(`Lỗi kết nối: ${safeError(thrown, cfg)}`);
        break;
      }
      if (errors.length > 0) break;
    }
    if (errors.length === 0 && willWriteManifest) {
      logGroupTime(4, "bắt đầu", 1);
      try {
        await uploadManifest(cfg, buildManifest(local));
        console.log("Đã ghi .deploy-manifest.json");
      } catch (err) {
        errors.push({ rel: manifestName, message: safeError(err, cfg) });
        console.error(`Không tải được manifest: ${safeError(err, cfg)}`);
      }
      logGroupTime(4, "kết thúc", 1);
    } else if (errors.length > 0) {
      console.log("Không ghi manifest vì còn lỗi. Lần chạy sau sẽ tải lại các file chưa khớp.");
    }
    console.log(`\nChỉ có trên host, giữ nguyên (${hostOnly.length}):`);
    for (const rel of hostOnly) console.log(`  ${rel}`);
    if (errors.length) {
      console.log("\nLỗi:");
      for (const item of errors) console.log(`  ${item.rel}: ${item.message}`);
    }
  }

  const seconds = ((Date.now() - started) / 1000).toFixed(1);
  const uploadCount = dryRun ? upload.length : uploaded;
  console.log(
    `\nTổng: ${local.size} | Tải lên: ${uploadCount} | Bỏ qua: ${skipped} | Lỗi: ${errors.length} | Thời gian: ${seconds}s`,
  );
  if (errors.length) process.exit(1);
}

main().catch((err) => {
  const cfg = {
    host: process.env.FTP_HOST,
    user: process.env.FTP_USER,
    password: process.env.FTP_PASSWORD,
  };
  console.error(`Lỗi: ${safeError(err, cfg)}`);
  process.exit(1);
});
