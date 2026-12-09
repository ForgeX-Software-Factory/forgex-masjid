# syntax=docker/dockerfile:1
# ForgeX Masjid admin dashboard: a static Vite build served by nginx.
# VITE_* values are public and embedded in the bundle at build time; never
# pass a secret here. Build from the repository root:
#   docker build -f infrastructure/docker/admin/Dockerfile \
#     --build-arg VITE_SUPABASE_URL=... --build-arg VITE_SUPABASE_PUBLISHABLE_KEY=... \
#     --build-arg VITE_API_BASE_URL=... -t forgex-admin .

FROM node:22.23-bookworm-slim AS build
WORKDIR /app
COPY apps/admin/package.json apps/admin/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY apps/admin/ ./
ARG VITE_SUPABASE_URL
ARG VITE_SUPABASE_PUBLISHABLE_KEY
ARG VITE_API_BASE_URL
RUN test -n "$VITE_SUPABASE_URL" && test -n "$VITE_SUPABASE_PUBLISHABLE_KEY" && test -n "$VITE_API_BASE_URL" \
    || (echo "VITE_SUPABASE_URL, VITE_SUPABASE_PUBLISHABLE_KEY and VITE_API_BASE_URL are required" >&2; exit 1)
RUN npm run build

FROM nginx:1.30-alpine AS runtime
# Origins the browser may call; substituted into the CSP when nginx starts.
ENV ADMIN_CONNECT_SRC="'self'"
COPY infrastructure/docker/admin/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/dist /usr/share/nginx/html
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --retries=3 CMD wget -q -O /dev/null http://127.0.0.1:8080/healthz || exit 1
