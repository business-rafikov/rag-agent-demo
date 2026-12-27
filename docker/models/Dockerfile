# Ollama without the NVIDIA libraries of the official image. The first build downloads that image (several GB) once.
FROM ollama/ollama:0.40.26 AS official

FROM debian:trixie-20261218-slim
RUN --mount=type=secret,id=proxy_ca,required=false,mode=0444 set -eux; \
    ca=""; if [ -s /run/secrets/proxy_ca ]; then ca="-o Acquire::https::CAInfo=/run/secrets/proxy_ca"; \
      sed -i 's#http://#https://#' /etc/apt/sources.list.d/debian.sources; fi; \
    apt-get $ca update; apt-get $ca install -y --no-install-recommends curl ca-certificates; rm -rf /var/lib/apt/lists/*
COPY --from=official /usr/bin/ollama /usr/bin/ollama
COPY --from=official /usr/lib/ollama/lib* /usr/lib/ollama/llama-* /usr/lib/ollama/LLAMA* /usr/lib/ollama/*LICENSE* /usr/lib/ollama/
RUN rm -f /usr/lib/ollama/CU* /usr/lib/ollama/NVTX3* /usr/lib/ollama/MLX*
COPY start.sh /start.sh
ENV OLLAMA_HOST=0.0.0.0 OLLAMA_KEEP_ALIVE=24h OLLAMA_NOPRUNE=1
ENTRYPOINT ["/bin/sh", "/start.sh"]
