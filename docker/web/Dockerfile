FROM node:24.24.0-slim AS build
WORKDIR /src
COPY app/frontend/package.json app/frontend/package-lock.json ./
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eu; \
    if [ -s /run/secrets/proxy_ca ]; then export NODE_EXTRA_CA_CERTS=/run/secrets/proxy_ca; fi; \
    npm ci --no-audit --no-fund
COPY app/frontend/ ./
RUN npm run build

# Only for compose.test.yaml: checks the coding style of the frontend.
FROM build AS check
CMD ["npm", "run", "check"]

FROM nginx:1.30.9
COPY docker/web/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /src/dist /usr/share/nginx/html
