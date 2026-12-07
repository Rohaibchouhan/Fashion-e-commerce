import type { NextConfig } from "next";
import { loadEnvConfig } from "@next/env";

const { combinedEnv } = loadEnvConfig(process.cwd(), false, undefined, true);

const dynamicRemotePatterns: NonNullable<NextConfig["images"]>["remotePatterns"] = [];
const apiBaseForImages = combinedEnv.NEXT_PUBLIC_API_BASE_URL || process.env.NEXT_PUBLIC_API_BASE_URL;
if (apiBaseForImages) {
  try {
    const parsed = new URL(apiBaseForImages);
    dynamicRemotePatterns.push({
      protocol: parsed.protocol.replace(":", "") as "http" | "https",
      hostname: parsed.hostname,
      ...(parsed.port ? { port: parsed.port } : {}),
    });
  } catch {
    // Ignore malformed URL during config evaluation
  }
}

const nextConfig: NextConfig = {
  env: {
    NEXT_PUBLIC_API_BASE_URL: combinedEnv.NEXT_PUBLIC_API_BASE_URL ?? "",
    NEXT_PUBLIC_APP_NAME: combinedEnv.NEXT_PUBLIC_APP_NAME ?? "",
    NEXT_PUBLIC_APP_ENV: combinedEnv.NEXT_PUBLIC_APP_ENV ?? "",
    NEXT_PUBLIC_CURRENCY: combinedEnv.NEXT_PUBLIC_CURRENCY ?? "",
    NEXT_PUBLIC_FREE_SHIPPING_THRESHOLD: combinedEnv.NEXT_PUBLIC_FREE_SHIPPING_THRESHOLD ?? "",
  },
  allowedDevOrigins: ["192.168.100.106", "localhost", "127.0.0.1"],
  images: {
    remotePatterns: [
      ...dynamicRemotePatterns,
      {
        protocol: "https",
        hostname: "images.unsplash.com",
      },
      {
        protocol: "https",
        hostname: "plus.unsplash.com",
      },
      {
        protocol: "http",
        hostname: "127.0.0.1",
        port: "8000",
      },
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
      },
      {
        protocol: "http",
        hostname: "192.168.100.106",
        port: "8000",
      },
    ],
  },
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
