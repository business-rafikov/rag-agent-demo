#!/bin/sh
# Asks the running demo all test questions and stores the answers. Start it in the main folder. If it is interrupted, start it
# again: it continues with the questions that have no answer yet.
# Arguments: name of the result file, name of the Docker project, further options of demo:ask.
# QUESTIONS=5 before the command asks only 5 questions, spread over all kinds.
# QUESTION_SET=development asks the development questions instead of the final test.
# The app receives only the questions; the right answers stay in the evaluation scripts.
set -eu
result=evaluation/results/$1.jsonl
project=${2:-rag-agent-demo}
shift
[ $# -gt 0 ] && shift

touch "$result"
docker run --rm -e QUESTION_SET -v "$PWD/evaluation:/evaluation:ro" --entrypoint php "$project-worker" \
    /evaluation/scripts/next_questions.php "/$result" "${QUESTIONS:-0}" |
    docker exec -i "$project-app-1" php artisan demo:ask "$@" >>"$result"
