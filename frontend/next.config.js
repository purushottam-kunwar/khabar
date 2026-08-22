/** @type {import('next').NextConfig} */
const nextConfig = {
  // Fully static site: `next build` emits the HTML/JS bundle into ./out
  output: "export",
  images: {
    // Required by `output: "export"` — there is no server to optimize images.
    unoptimized: true,
  },
};

export default nextConfig;
