# --------------- generate api ---------------

FROM php:8.4-cli-alpine AS generate

WORKDIR /project

COPY src ./src

COPY scripts/generate-api.php ./scripts/generate-api.php

RUN mkdir -p frontend/src && php scripts/generate-api.php

# -------------- build frontend --------------

FROM node:22-alpine AS build

WORKDIR /frontend

COPY frontend/package.json ./

RUN npm install --no-audit --no-fund

COPY frontend/tsconfig.json ./

COPY frontend/src ./src

COPY --from=generate /project/frontend/src/api.generated.ts ./src/api.generated.ts

RUN npm run build

# ------------------- nginx -------------------

FROM nginx:stable-alpine

COPY nginx/default.conf /etc/nginx/conf.d/default.conf

COPY public/ /usr/share/nginx/html/

COPY --from=build /frontend/dist/ /usr/share/nginx/html/
