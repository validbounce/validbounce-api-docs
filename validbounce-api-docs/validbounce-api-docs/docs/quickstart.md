# Quickstart

This walkthrough submits a list, polls it until completion and downloads the Valid addresses.

## 1. Create an API key

1. Sign in at [validbounce.io](https://validbounce.io/login)
2. Confirm your email address and make sure you have credits
3. Open **API** in your dashboard
4. Create a key with a label such as `production`
5. Copy it immediately — the plaintext key is shown only once

Set it as an environment variable:

```bash
export VB_API_KEY="vb_live_your_key_here"
export VB_API_BASE="https://validbounce.io/api/v1"
```

## 2. Check your account

```bash
curl -sS "$VB_API_BASE/account" \
  -H "Authorization: Bearer $VB_API_KEY"
```

```json
{
  "email": "you@company.com",
  "credits": 1000,
  "cost_per_email": 1,
  "cost_per_catchall_recheck": 2
}
```

## 3. Upload a list

Create a small test file `list.csv`:

```csv
email,name
alice@example.com,Alice
bob@example.org,Bob
```

Submit it:

```bash
curl -sS -X POST "$VB_API_BASE/jobs" \
  -H "Authorization: Bearer $VB_API_KEY" \
  -F "file=@list.csv" \
  -F "catchall=on"
```

Response `202 Accepted`:

```json
{
  "id": "vb_0123456789abcdef0123456789abcdef",
  "kind": "validate",
  "filename": "list.csv",
  "status": "QUEUED",
  "progress": 0,
  "counts": {
    "total": 2,
    "unique": 2,
    "processed": 0,
    "remaining": 2,
    "valid": 0,
    "invalid": 0,
    "catch_all": 0,
    "unknown": 0,
    "duplicates_removed": 0,
    "malformed": 0
  },
  "can_retry": false,
  "can_delete": false,
  "files": [],
  "downloads": {},
  "links": {"self": "/api/v1/jobs/vb_0123456789abcdef0123456789abcdef"}
}
```

The job is queued on ValidBounce servers and starts when a validation worker is available. A single account has one active file at a time, in fair queue order.

## 4. Poll until complete

```bash
curl -sS "$VB_API_BASE/jobs/vb_0123456789abcdef0123456789abcdef" \
  -H "Authorization: Bearer $VB_API_KEY"
```

Possible `status` values:

- `QUEUED` — waiting for a validation slot
- `PROCESSING` — validating
- `COMPLETED` — finished; files are available
- `FAILED` — could not complete; reserved credits for unanswered rows are refunded
- `CANCELLED` — cancelled
- `DELETED` — result files deleted

Example completed response:

```json
{
  "id": "vb_0123456789abcdef0123456789abcdef",
  "status": "COMPLETED",
  "progress": 100,
  "counts": {
    "total": 2,
    "unique": 2,
    "processed": 2,
    "remaining": 0,
    "valid": 1,
    "invalid": 1,
    "catch_all": 0,
    "unknown": 0,
    "duplicates_removed": 0,
    "malformed": 0
  },
  "credits_reserved": 2,
  "credits_charged": 2,
  "files": ["invalid", "results", "valid"],
  "downloads": {
    "results": "/api/v1/jobs/vb_0123456789abcdef0123456789abcdef/results/results",
    "valid": "/api/v1/jobs/vb_0123456789abcdef0123456789abcdef/results/valid",
    "invalid": "/api/v1/jobs/vb_0123456789abcdef0123456789abcdef/results/invalid"
  },
  "can_recheck": false,
  "recheck_cost": 0,
  "can_delete": true
}
```

## 5. Download results

```bash
curl -sS -OJ \
  -H "Authorization: Bearer $VB_API_KEY" \
  "$VB_API_BASE/jobs/vb_0123456789abcdef0123456789abcdef/results/valid"
```

The API returns a CSV file as an attachment. Download kinds: `results`, `valid`, `invalid`, `catchall`, `unknown`, `duplicates`, and `final` after a catch-all re-check.

## 6. Delete results

```bash
curl -sS -X DELETE \
  -H "Authorization: Bearer $VB_API_KEY" \
  "$VB_API_BASE/jobs/vb_0123456789abcdef0123456789abcdef"
```

Result files also auto-delete after the account's retention period.

## Next steps

- [Authentication](authentication.md)
- [Jobs reference](jobs.md)
- [Results reference](results.md)
- [Errors and limits](errors-limits.md)
- [Code examples](examples.md)
