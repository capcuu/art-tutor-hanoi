import type { NextConfig } from "next";

// UI review default: open every session. Flip to "false" and rebuild
// to restore Pass/Fail unlock. Client check lives in src/lib/progress.tsx.
if (!process.env.NEXT_PUBLIC_UNLOCK_ALL) {
  process.env.NEXT_PUBLIC_UNLOCK_ALL = "true";
}

const nextConfig: NextConfig = {
  // Stable id so unchanged pages export byte-for-byte across builds.
  generateBuildId: async () => "kids-lms",
  // One worker so <head> metadata order is deterministic across builds.
  experimental: { cpus: 1 },
  // Prototype uses client localStorage gates; keep classic App Router behavior.
  cacheComponents: false,
  // Static export for kids.arttutorhanoi.com (Bluehost Apache, no Node).
  output: "export",
  trailingSlash: true,
  images: { unoptimized: true },
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
