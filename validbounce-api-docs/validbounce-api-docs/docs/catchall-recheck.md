# Catch-all Re-check

Catch-all domains accept mail for almost any address, so a normal check cannot confirm whether a specific mailbox exists. A catch-all re-check runs an additional pass over catch-all addresses from a completed job.

```http
POST /api/v1/jobs/{job_id}/catchall-recheck
Authorization: Bearer vb_live_xxxxxxxx
```

The parent job must be completed, have at least one catch-all address and not already have a re-check.

## Re-check all catch-all addresses

```bash
curl -sS -X POST \
  -H "Authorization: Bearer $VB_API_KEY" \
  "https://validbounce.io/api/v1/jobs/vb_.../catchall-recheck"
```

## Re-check selected addresses

Send JSON:

```bash
curl -sS -X POST \
  -H "Authorization: Bearer $VB_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{"emails":["a@example.com","b@example.org"]}' \
  "https://validbounce.io/api/v1/jobs/vb_.../catchall-recheck"
```

Or send form data with `emails` separated by spaces, commas or semicolons.

Only addresses present in that job's catch-all result are re-checked.

## Response — `202 Accepted`

Returns a new job object with:

- `kind: "recheck"`
- `parent_id`: original job ID
- Its own `id`, `status` and `counts`

The parent job's `recheck` field is updated with a summary of the re-check job:

```json
{
  "id": "vb_parent",
  "recheck_id": "vb_child",
  "recheck": {
    "id": "vb_child",
    "status": "PROCESSING",
    "counts": {
      "valid": 0,
      "invalid": 0,
      "catch_all": 0,
      "unknown": 0
    },
    "created_at": 1766100000.0
  }
}
```

When the re-check finishes:

- The original result files are preserved
- A `final` result file combines the original and re-check verdicts
- Download it from `GET /jobs/{parent_job_id}/results/final`

## Credits

Default re-check cost is **2 credits per catch-all address** that returns `Valid` or `Invalid`. Unknown/error results are refunded according to the normal settlement rules.

Check `recheck_cost` on the parent job object for the estimated full-category cost before starting.

## Errors

| Status | Code | Meaning |
|---|---|---|
| `400` | `nothing_to_check` | Job has no catch-all addresses |
| `400` | `nothing_selected` | None of the selected addresses are catch-all rows in this job |
| `402` | `insufficient_credits` | Not enough credits |
| `404` | `not_found` | Job does not exist or belongs to another account |
| `409` | `not_ready` | Parent job is not completed yet |
| `409` | `already_done` | A re-check was already requested for this job |
| `409` | `too_many_jobs` | Account already has 10 unfinished files |
| `400` | `not_allowed` | Job is not a valid completed list job |
