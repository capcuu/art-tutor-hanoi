import type { NextConfig } from "next";

const nextConfig: NextConfig = {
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
