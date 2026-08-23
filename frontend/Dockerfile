# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# The Next.js reading experience.
#
# Built with `output: "standalone"`, so the runtime image carries a self-
# contained server and none of node_modules.
# ---------------------------------------------------------------------------

FROM node:20-alpine AS deps

WORKDIR /app
COPY package.json package-lock.json* ./
RUN npm ci


FROM node:20-alpine AS builder

WORKDIR /app
COPY --from=deps /app/node_modules ./node_modules
COPY . .

# The build prerenders pages, which means fetching the API. Both are baked into
# the output, so they are build arguments rather than runtime environment.
ARG API_URL=http://localhost:8000
ARG SITE_URL=http://localhost:3000
ENV API_URL=$API_URL
ENV SITE_URL=$SITE_URL

# A build inside an image cannot usually reach the API. Rather than fail, the
# client yields empty results and every page falls back to rendering on request
# — see src/lib/api.ts. Unset this in CI, where the API *should* be reachable
# and a silent empty build would be a bug.
ENV ALLOW_BUILD_WITHOUT_API=1

RUN npm run build


FROM node:20-alpine AS runner

WORKDIR /app
ENV NODE_ENV=production
ENV PORT=3000
ENV HOSTNAME=0.0.0.0

RUN addgroup -g 1001 -S nodejs && adduser -S nextjs -u 1001

COPY --from=builder /app/public ./public
# The standalone server, plus the static assets it does not inline.
COPY --from=builder --chown=nextjs:nodejs /app/.next/standalone ./
COPY --from=builder --chown=nextjs:nodejs /app/.next/static ./.next/static

USER nextjs
EXPOSE 3000

HEALTHCHECK --interval=15s --timeout=5s --start-period=20s --retries=5 \
  CMD wget -qO- http://127.0.0.1:3000/ >/dev/null 2>&1 || exit 1

CMD ["node", "server.js"]
