#!/bin/sh
# Measures the search of the running demo. Start it in the main folder; argument: name of the Docker project.
# The app receives only the questions; the right documents stay in the evaluation scripts.
set -eu
project=${1:-rag-agent-demo}

evaluate() {
    docker run --rm -i --network "${project}_default" -v "$PWD/evaluation:/evaluation:ro" --entrypoint php "$project-worker" "/evaluation/scripts/$@"
}

search() {
    evaluate search_input.php "$1" </dev/null | docker compose -p "$project" exec -T worker php artisan demo:search --mode="$2"
}

{
    printf '{"questions":{"meaning and keywords":'
    search questions all
    printf ',"meaning":'
    search questions meaning
    printf ',"keywords":'
    search questions keywords
    printf '},"keywords":'
    search keywords keywords
    printf '}'
} | evaluate search.php
