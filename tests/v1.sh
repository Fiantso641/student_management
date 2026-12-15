#!/usr/bin/env bash
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v1}"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
REFERENCE="$ROOT/tests/reference/v1"
CURRENT="${TMPDIR:-/tmp}/student-management-v1"
MODE="${1:-check}"

mkdir -p "$CURRENT"
if [[ "$MODE" == "baseline" ]]; then
    mkdir -p "$REFERENCE"
elif [[ "$MODE" != "check" ]]; then
    echo "Usage: $0 [baseline|check]" >&2
    exit 2
fi

request() {
    local name="$1" expected_status="$2"
    shift 2
    local body="$CURRENT/$name.json"
    local status
    status="$(curl -sS -o "$body" -w '%{http_code}' "$@")"
    if [[ "$status" != "$expected_status" ]]; then
        echo "$name: expected HTTP $expected_status, received $status" >&2
        cat "$body" >&2
        exit 1
    fi
    if [[ "$MODE" == "baseline" ]]; then
        cp "$body" "$REFERENCE/$name.json"
        printf '%s\n' "$status" > "$REFERENCE/$name.status"
    else
        diff -u "$REFERENCE/$name.json" "$body"
        diff -u "$REFERENCE/$name.status" <(printf '%s\n' "$status")
    fi
}

request liste 200 "$BASE/commandes"
request une 200 "$BASE/commandes/1"
request inexistante 404 "$BASE/commandes/999999"
request route_inconnue 404 "$BASE/inconnue"
request creation_invalide 400 -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    --data-raw '{"client":"","montant":-5}'
request modification_invalide 400 -X PUT "$BASE/commandes/1" \
    -H 'Content-Type: application/json' \
    --data-raw '{"client":"","montant":-5}'
request json_invalide 400 -X POST "$BASE/commandes" \
    -H 'Content-Type: application/json' \
    --data-raw 'not-json'

if [[ "$MODE" == "baseline" ]]; then
    echo "Baseline v1 enregistrée dans $REFERENCE"
else
    echo "Les 7 réponses v1 correspondent à la baseline."
fi
