# Build context is the repository root (see infrastructure/docker-compose.yml /
# .github/workflows/build-deploy.yml): this image needs both the nginx
# config and the Laravel public/ directory.
FROM nginx:1.31-alpine@sha256:25a0ee122bb000ec1286aa01f6dd34c8e01fb1a2c730e723398c513093cdc2c8

RUN apk add --no-cache curl

COPY infrastructure/docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY backend/public /var/www/html/public

EXPOSE 80

# TLS is terminated at the edge/upstream; see the commented 443 template
# in nginx.conf if this container must terminate TLS directly.
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD curl -fs http://127.0.0.1/health || exit 1

CMD ["nginx", "-g", "daemon off;"]
