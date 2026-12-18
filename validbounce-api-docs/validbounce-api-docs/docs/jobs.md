# Validation Jobs

A validation job represents an uploaded email list and its results.

All job endpoints only return jobs and files belonging to the API key's account. Accessing another account's job returns `404`.

## Start a job — `POST /jobs`

```http
POST /api/v1/jobs
Authorization: Bearer vb_live_xxxxxxxx
Content-Type: multipart/form-data
```

### Form fields

| Field | Required | Description |
|---|---|---|
| `file` | Yes | `.txt`, `.csv`, `.tsv`, `.xlsx` or `.xls` list file. ZIP is not accepted. |
| `catchall` | No | `on` or `off`. Default `on`. Enables catch-all detection. |
| `email_column` | No | CSV header name or 1-based column number. Auto-detected when omitted. |

### Example

```bash
curl -sS -X POST "https://validbounce.io/api/v1/jobs" \
  -H "Authorization: Bearer $VB_API_KEY" \
  -F "file=@list.csv" \
  -F "catchall=on" \
  -F "email_column=Email"
```

### Success response — `202 Accepted`

Returns the job object. Validation runs asynchronously; files are stored privately until a validation worker is free.

### Queue behavior

- Maximum **10 unfinished files** per account (queued + validating)
- Only **one validation file per account** is active at a time
- Accounts are served in fair round-robin order
- Upload requests are limited to **20 per hour per API account**
- Rejected files count toward the upload limit
- A rejected file or malformed-only file does not create a job and does not consume credits

### Possible errors

| Status | Code | Meaning |
|---|---|---|
| `400` | `missing_file` | No file field |
| `400` | `unsupported_type` | File extension is not accepted |
| `400` | `no_valid_emails` / `rejected` | File is empty, malformed or has no valid emails |
| `402` | `insufficient_credits` | Account does not have enough credits |
| `429` | `too_many_jobs` | Account already has 10 unfinished files |
| `429` | `rate_limited` | Upload limit or request rate limit reached |

`429` responses include a `Retry-After` header where applicable.

## List recent jobs — `GET /jobs`

```bash
curl -sS "https://validbounce.io/api/v1/jobs?limit=25" \
  -H "Authorization: Bearer $VB_API_KEY"
```

Query parameters:

| Parameter | Default | Description |
|---|---|---|
| `limit` | `50` | Number of jobs to return, 1–200 |

Response:

```json
{
  "jobs": [
    {"id": "vb_...", "status": "COMPLETED", "...": "..."}
  ]
}
```

## Get one job — `GET /jobs/{job_id}`

```bash
curl -sS "https://validbounce.io/api/v1/jobs/vb_..." \
  -H "Authorization: Bearer $VB_API_KEY"
```

Returns the job object or `404` if the job does not exist or belongs to another account.

## Delete a job — `DELETE /jobs/{job_id}`

Deletes all files and result exports for a finished job.

```bash
curl -sS -X DELETE "https://validbounce.io/api/v1/jobs/vb_..." \
  -H "Authorization: Bearer $VB_API_KEY"
```

Response:

```json
{"ok": true}
```

Errors:

- `409 still_running` — wait until the job finishes before deleting files
- `404 not_found` — job does not exist or belongs to another account

## Job object

| Field | Type | Description |
|---|---|---|
| `id` | string | Opaque job ID (`vb_...`) |
| `kind` | string | `validate` or `recheck` |
| `filename` | string | Original upload filename or re-check label |
| `status` | string | `QUEUED`, `PROCESSING`, `COMPLETED`, `FAILED`, `CANCELLED`, `DELETED` or `UNKNOWN` |
| `note` | string | Human-readable queue/processing status |
| `progress` | integer | Percent complete, 0–100 |
| `created_at` | number | Unix timestamp |
| `expires_at` | number \| null | Unix timestamp when result files auto-delete |
| `catchall_detection` | boolean | Whether catch-all detection is enabled |
| `parent_id` | string \| null | Parent job ID for a catch-all re-check |
| `recheck_id` | string \| null | Re-check job ID attached to this job |
| `credits_reserved` | integer | Credits reserved at upload time |
| `credits_charged` | integer \| null | Final credits charged after settlement; `null` until finished |
| `counts` | object | Validation counters (see below) |
| `files` | string[] | Available result kinds |
| `speed` | number | Current processing speed in emails/second |
| `size_bytes` | integer | Upload size in bytes |
| `recheck` | object \| null | Summary of an attached catch-all re-check |
| `can_recheck` | boolean | Whether a catch-all re-check can be started |
| `recheck_cost` | integer | Cost in credits to re-check all catch-all rows |
| `can_delete` | boolean | Whether result files can be deleted now |
| `can_retry` | boolean | Whether a failed upload can be retried from the retained source |
| `downloads` | object | Map of result kind to download path |
| `links.self` | string | Path to this job |

### `counts`

| Field | Description |
|---|---|
| `total` | Records processed including malformed rows |
| `unique` | Unique email addresses ingested |
| `processed` | Records processed so far |
| `remaining` | Records remaining |
| `valid` | Confirmed valid mailboxes |
| `invalid` | Invalid/disposable/bad mailboxes |
| `catch_all` | Catch-all results |
| `unknown` | Inconclusive/greylisted results (refunded) |
| `duplicates_removed` | Duplicate rows removed |
| `malformed` | Malformed rows skipped |

Internal worker names, shard details and engine identifiers are intentionally not exposed by the API.
