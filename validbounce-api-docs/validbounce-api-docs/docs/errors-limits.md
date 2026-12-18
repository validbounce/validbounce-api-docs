# Errors & Limits

## Error response shape

API errors return JSON:

```json
{
  "error": {
    "code": "insufficient_credits",
    "message": "This file needs 20 credits and you have 5."
  }
}
```

| Status | Code | What it means |
|---|---|---|
| `400` | `missing_file` | No file sent in the `file` field |
| `400` | `unsupported_type` | File format is not `.txt`, `.csv`, `.tsv`, `.xlsx` or `.xls` |
| `400` | `no_valid_emails` | File contains no valid email addresses |
| `400` | `rejected` | File could not be read or is invalid |
| `400` | `not_allowed` | Job cannot be re-checked or is in the wrong state |
| `400` | `nothing_to_check` | No catch-all addresses to re-check |
| `400` | `nothing_selected` | Selected addresses were not catch-all rows in this job |
| `401` | `unauthorized` | Missing, invalid, revoked or disabled API key |
| `402` | `insufficient_credits` | Not enough credits for the upload or re-check |
| `404` | `not_found` | Job does not exist or belongs to another account |
| `404` | `not_ready` | Result file is not available yet |
| `409` | `still_running` | Cannot delete files while a job is active |
| `409` | `already_done` | Catch-all re-check already requested |
| `409` | `not_ready` | Job is not ready for re-check |
| `429` | `rate_limited` | Request or upload rate limit reached |
| `429` | `too_many_jobs` | Account has 10 unfinished files (queued or validating) |
| `500` | `server_error` | Unexpected server error |

## Rate limits

### API request rate

Default: **240 requests per minute per API key** (configurable per key/account).

Every authenticated response includes:

```http
RateLimit-Limit: 240
RateLimit-Remaining: 239
RateLimit-Reset: 58
X-RateLimit-Limit: 240
X-RateLimit-Remaining: 239
X-RateLimit-Reset: 58
```

When exceeded, the API returns `429 rate_limited` with `Retry-After`.

### Upload attempt rate

- **20 upload attempts per hour per account**
- Applies to API job creation requests, including rejected files
- Rejected uploads count toward the limit to prevent abuse
- Over limit: `429 rate_limited` with `Retry-After: 3600`

## Queue limits

- **Maximum 10 unfinished files per account** (queued + validating)
- **One active validation file per account** at a time
- Files are processed in fair round-robin queue order
- Files stay on ValidBounce servers until a validation worker is free
- Queue full: `429 too_many_jobs` with `Retry-After`

## File limits

| Limit | Default |
|---|---|
| Accepted formats | `.txt`, `.csv`, `.tsv`, `.xlsx`, `.xls` |
| Max upload size | 50 MB per file (configurable) |
| Max email records | 100,000 per file (configurable) |
| ZIP uploads | Not accepted |
| Duplicate emails | Removed, not charged |
| Malformed rows | Skipped/reported, not charged |

## Credits

- Default charge: **1 credit per unique email**
- Only `Valid`, `Invalid` and `Catch-all` answers are charged
- `Unknown`/unresolved results are **refunded automatically**
- Catch-all re-check: **2 credits per address** returning a definitive answer
- Credits are reserved when the job starts and settled when complete

## Data privacy & retention

- Uploads and results are private to the owning account
- API keys can only access jobs/results created by their own account
- Cross-account job and result requests return `404`
- Result files auto-delete after the account retention period (`expires_at`)
- Delete files early with `DELETE /jobs/{job_id}`
- Never expose API keys in client-side code or public repositories
