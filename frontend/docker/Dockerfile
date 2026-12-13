# Stage 1: Development
FROM node:26-alpine AS development

WORKDIR /app

COPY package*.json ./

RUN npm install

COPY . .

EXPOSE 3000 24678

CMD ["npm", "run", "dev"]

# Stage 2: Builder
FROM node:26-alpine AS builder

WORKDIR /app

COPY package*.json ./

RUN npm install

COPY . .

# postinstall (nuxt prepare) ran during `npm install` above, before the
# application source was copied, so .nuxt types/tsconfig paths (~ aliases,
# auto-imports) are stale. Regenerate them now that the source is present;
# `npm run build` type-checks (typescript.typeCheck: true) and fails with
# TS2307 on every "~/..." import otherwise.
RUN npx nuxt prepare

RUN npm run build

# Stage 3: Production
FROM node:26-alpine AS production

WORKDIR /app

COPY --from=builder /app/.output /app/.output
COPY --from=builder /app/package*.json ./

ENV NODE_ENV=production
ENV HOST=0.0.0.0
ENV PORT=3000

EXPOSE 3000

CMD ["node", ".output/server/index.mjs"]
