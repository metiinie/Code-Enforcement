# ==============================================================================
# Stage 1: Dependencies & Build
# ==============================================================================
FROM node:20-alpine AS builder

WORKDIR /app

# Copy root workspace manifests
COPY package.json package-lock.json ./
COPY shared/package.json ./shared/
COPY citizen/package.json ./citizen/

# Install workspace dependencies
RUN npm ci

# Copy source files
COPY shared ./shared
COPY citizen ./citizen

# Build shared package first
RUN npm --workspace=shared run build

# Build Next.js citizen portal
ENV NEXT_TELEMETRY_DISABLED=1
ENV NODE_ENV=production
RUN npm --workspace=citizen run build

# ==============================================================================
# Stage 2: Production Minimal Runner
# ==============================================================================
FROM node:20-alpine AS runner

WORKDIR /app

ENV NODE_ENV=production
ENV NEXT_TELEMETRY_DISABLED=1
ENV PORT=3000
ENV HOSTNAME="0.0.0.0"

RUN addgroup --system --gid 1001 nodejs && \
    adduser --system --uid 1001 nextjs

# Copy public directory and standalone output
COPY --from=builder /app/citizen/public ./citizen/public
COPY --from=builder --chown=nextjs:nodejs /app/citizen/.next/standalone ./
COPY --from=builder --chown=nextjs:nodejs /app/citizen/.next/static ./citizen/.next/static

USER nextjs

EXPOSE 3000

# Next.js standalone server with monorepo output
CMD ["sh", "-c", "if [ -f citizen/server.js ]; then node citizen/server.js; else node server.js; fi"]
