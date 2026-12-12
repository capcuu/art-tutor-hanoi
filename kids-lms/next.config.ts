import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Prototype uses client localStorage gates; keep classic App Router behavior.
  cacheComponents: false,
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
