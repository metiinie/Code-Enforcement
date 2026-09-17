# ==============================================================================
# Stage 1: Build Vite PWA Application
# ==============================================================================
FROM node:20-alpine AS builder

WORKDIR /app

# Copy root workspace manifests
COPY package.json package-lock.json ./
COPY shared/package.json ./shared/
COPY field/package.json ./field/

# Install workspace dependencies
RUN npm ci

# Copy source files
COPY shared ./shared
COPY field ./field

# Build shared package first
RUN npm --workspace=shared run build

# Build Field PWA bundle
RUN npm --workspace=field run build

# ==============================================================================
# Stage 2: Serve with Lightweight Nginx
# ==============================================================================
FROM nginx:alpine AS runner

COPY field/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=builder /app/field/dist /usr/share/nginx/html

EXPOSE 3001

CMD ["nginx", "-g", "daemon off;"]
