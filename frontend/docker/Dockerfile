# Stage 1: Development
FROM node:26-alpine@sha256:5f34ae846dc28d3666d2929d94301a3cf79ca946c36f467525ee869dfb171e33 AS development

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

EXPOSE 3000 24678

CMD ["npm", "run", "dev"]

# Stage 2: Builder
FROM node:26-alpine@sha256:5f34ae846dc28d3666d2929d94301a3cf79ca946c36f467525ee869dfb171e33 AS builder

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# postinstall (nuxt prepare) ran during `npm ci` above, before the
# application source was copied, so .nuxt types/tsconfig paths (~ aliases,
# auto-imports) are stale. Regenerate them now that the source is present;
# `npm run build` type-checks (typescript.typeCheck: true) and fails with
# TS2307 on every "~/..." import otherwise. (Kept from the preview-proven
# Dockerfile fix #182 during balanced->test->preview convergence.)
RUN npx nuxt prepare

RUN npm run build

# Stage 3: Production (runs as the unprivileged `node` user)
FROM node:26-alpine@sha256:5f34ae846dc28d3666d2929d94301a3cf79ca946c36f467525ee869dfb171e33 AS production

WORKDIR /app

COPY --from=builder --chown=node:node /app/.output /app/.output
COPY --from=builder --chown=node:node /app/package.json /app/package-lock.json ./

ENV NODE_ENV=production
ENV HOST=0.0.0.0
ENV PORT=3000

USER node

EXPOSE 3000

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD wget -qO- http://127.0.0.1:3000/ >/dev/null 2>&1 || exit 1

CMD ["node", ".output/server/index.mjs"]
