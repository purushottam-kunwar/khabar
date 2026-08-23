/** @type {import('next').NextConfig} */

// The Laravel API's origin, used both to fetch content and to allow its images.
const apiUrl = new URL(process.env.API_URL ?? "http://localhost:8000");

const nextConfig = {
  // ISR, not a static export: pages are prerendered and then rebuilt in the
  // background as they go stale, so publishing does not need a full rebuild.
  images: {
    remotePatterns: [
      {
        // Images uploaded through the admin are served by Laravel from
        // /storage. Imported demo assets are root-relative and served from this
        // app's own /public, so they need no pattern.
        protocol: apiUrl.protocol.replace(":", ""),
        hostname: apiUrl.hostname,
        port: apiUrl.port,
        pathname: "/storage/**",
      },
    ],
  },
};

export default nextConfig;
