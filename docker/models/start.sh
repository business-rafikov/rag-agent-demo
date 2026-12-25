#!/bin/sh
# Starts Ollama and downloads the embedding model on the first start. The file is checked before it is used.
set -eu
ollama serve &
server=$!
trap 'kill $server' TERM INT
until ollama list >/dev/null 2>&1; do sleep 1; done

if ! ollama list | grep -q "^$EMBEDDING_MODEL"; then
    file=/root/.ollama/$EMBEDDING_MODEL.gguf
    if [ ! -f "$file" ]; then
        echo "Downloading the embedding model $EMBEDDING_MODEL (about 1.2 GB)"
        curl -fL --retry 5 --retry-all-errors -C - -o "$file.part" "$EMBEDDING_MODEL_URL"
        mv "$file.part" "$file"
    fi
    if ! echo "$EMBEDDING_MODEL_SHA256  $file" | sha256sum -c -; then
        rm -f "$file"
        echo "The checksum of the model file is wrong; the file was removed" >&2
        exit 1
    fi
    echo "FROM $file" > /tmp/Modelfile
    ollama create "$EMBEDDING_MODEL" -f /tmp/Modelfile
    rm -f "$file"
fi
echo "Embedding model $EMBEDDING_MODEL is ready"
wait $server
