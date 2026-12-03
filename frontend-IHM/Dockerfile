# syntax=docker/dockerfile:1

# ---------- Build ----------
FROM node:22-alpine AS build
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY . .

# Variáveis embutidas no bundle no momento do build.
# Vazias = mesma origem da página (o nginx abaixo encaminha /api, /ws e /realms),
# o que permite abrir o app por localhost, pelo IP da rede ou por qualquer nome.
ARG VITE_API_URL=
ARG VITE_WS_URL=
ARG VITE_OIDC_AUTHORITY=
ARG VITE_OIDC_CLIENT_ID=ihm-web
ARG VITE_GOOGLE_LOGIN=false
ENV VITE_API_URL=$VITE_API_URL \
    VITE_WS_URL=$VITE_WS_URL \
    VITE_OIDC_AUTHORITY=$VITE_OIDC_AUTHORITY \
    VITE_OIDC_CLIENT_ID=$VITE_OIDC_CLIENT_ID \
    VITE_GOOGLE_LOGIN=$VITE_GOOGLE_LOGIN

RUN npm run build

# ---------- Runtime ----------
FROM nginx:1.27-alpine

# Serviços internos para onde o nginx encaminha a API/chat e o login (envsubst do nginx)
ENV BACKEND_UPSTREAM=http://backend:80 \
    KEYCLOAK_UPSTREAM=http://keycloak:8080

COPY docker/default.conf.template /etc/nginx/templates/default.conf.template
COPY --from=build /app/build /usr/share/nginx/html

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=3s CMD wget -qO- http://127.0.0.1/ >/dev/null || exit 1
