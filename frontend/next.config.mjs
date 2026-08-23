/** @type {import('next').NextConfig} */

// The Laravel API's origin, used both to fetch content and to allow its images.
const apiUrl = new URL(process.env.API_URL ?? "http://localhost:8000");

const nextConfig = {
  // ISR, not a static export: pages are prerendered and then rebuilt in the
  // background as they go stale, so publishing does not need a full rebuild.

  // A self-contained server bundle, so the production image can ship without
  // node_modules. See the Dockerfile.
  output: "standalone",

  images: {
    remotePatterns: [
      {
        // Images uploaded through the admin are served by Laravel from
        // /storage. Imported demo assets resolve to this app's own origin and
        // are folded back to paths in src/lib/api.ts, so they need no pattern.
        protocol: apiUrl.protocol.replace(":", ""),
        hostname: apiUrl.hostname,
        port: apiUrl.port,
        pathname: "/storage/**",
      },
    ],
    // Uploaded filenames are ULIDs and never reused, so a long optimiser cache
    // costs nothing: a replaced image arrives under a new name.
    minimumCacheTTL: 60 * 60 * 24 * 30,
  },
};

export default nextConfig;
