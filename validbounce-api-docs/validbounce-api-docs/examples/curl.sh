#!/usr/bin/env bash
# ValidBounce API example — requires curl.
# Usage: VB_API_KEY=vb_live_... ./curl.sh list.csv
set -euo pipefail

: "${VB_API_KEY:?Set VB_API_KEY to your ValidBounce API key}"
BASE="${VB_API_BASE:-https://validbounce.io/api/v1}"
FILE="${1:-list.csv}"
AUTH="Authorization: Bearer ${VB_API_KEY}"

if [ ! -f "$FILE" ]; then
  echo "File not found: $FILE" >&2
  exit 1
fi

echo "Uploading $FILE..."
JOB_JSON=$(curl -sS -X POST "$BASE/jobs" \
  -H "$AUTH" \
  -F "file=@${FILE}" \
  -F "catchall=on")
echo "$JOB_JSON"

JOB_ID=$(printf '%s' "$JOB_JSON" | python3 -c 'import json,sys; print(json.load(sys.stdin).get("id", ""))')
if [ -z "$JOB_ID" ]; then
  echo "Upload failed" >&2
  exit 1
fi

while :; do
  JOB_JSON=$(curl -sS "$BASE/jobs/$JOB_ID" -H "$AUTH")
  STATUS=$(printf '%s' "$JOB_JSON" | python3 -c 'import json,sys; print(json.load(sys.stdin).get("status", ""))')
  echo "Status: $STATUS"
  case "$STATUS" in
    COMPLETED) break ;;
    FAILED|CANCELLED) echo "$JOB_JSON" >&2; exit 1 ;;
    *) sleep 5 ;;
  esac
done

echo "$JOB_JSON"
curl -sS -OJ -H "$AUTH" "$BASE/jobs/$JOB_ID/results/valid"
echo "Downloaded valid results."
