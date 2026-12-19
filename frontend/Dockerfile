# syntax=docker/dockerfile:1

# ---- Tahap 1: build dengan Node.js (versi terkunci, varian alpine) ----
FROM node:22.24.0-alpine3.25 AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
ARG VITE_API_URL=/api
ENV VITE_API_URL=$VITE_API_URL
RUN npm run build

# ---- Tahap 2: sajikan hasil build dengan Nginx unprivileged (non-root) ----
FROM nginxinc/nginx-unprivileged:1.31.7-alpine-slim
LABEL org.opencontainers.image.source="https://github.com/rizwanhamka/uts-pl-24-539823-sv-24684"

USER root
RUN apk upgrade --no-cache

COPY --chown=nginx:nginx nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build --chown=nginx:nginx /app/dist /usr/share/nginx/html

USER nginx

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=5s --retries=5 \
  CMD wget -q -O /dev/null http://127.0.0.1:8080/ || exit 1
