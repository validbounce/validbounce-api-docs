# ValidBounce API

The **ValidBounce Email Validation API** lets you validate email lists asynchronously, monitor progress, download categorized results and run catch-all re-checks.

## Base URL

```text
https://validbounce.io/api/v1
```

All requests must use HTTPS.

## Authentication

Send your API key on every request:

```http
Authorization: Bearer vb_live_xxxxxxxxxxxxxxxx
```

- Create and revoke keys in your validbounce.io dashboard under **API**.
- Keys are shown only once when created; only a hash is stored on the server.
- API access requires a verified account with API access enabled.
- Keep API keys on your server. Never put them in browser JavaScript, mobile apps or public repositories.

See [Authentication](authentication.md) for details.

## Main workflow

1. Upload a list with `POST /jobs`
2. Poll `GET /jobs/{job_id}` until `status` is `COMPLETED` or `FAILED`
3. Download CSV files with `GET /jobs/{job_id}/results/{kind}`
4. Optionally re-check catch-all addresses with `POST /jobs/{job_id}/catchall-recheck`
5. Delete files when no longer needed with `DELETE /jobs/{job_id}`

## Endpoint summary

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/account` | Account email, credit balance and prices |
| `POST` | `/jobs` | Upload a list and start validation |
| `GET` | `/jobs` | List recent jobs for the API key's account |
| `GET` | `/jobs/{job_id}` | Get status, counts and download links |
| `GET` | `/jobs/{job_id}/results/{kind}` | Download a CSV result category |
| `POST` | `/jobs/{job_id}/catchall-recheck` | Re-check all or selected catch-all emails |
| `DELETE` | `/jobs/{job_id}` | Delete all files for a finished job |

## Supported upload formats

- `.txt` — one email per line
- `.csv` — CSV with an email column
- `.tsv` — tab-separated values
- `.xlsx` — modern Excel workbook
- `.xls` — legacy Excel workbook

ZIP uploads are not accepted by the API.

## Default limits

| Limit | Default |
|---|---|
| Max upload size | 50 MB per file |
| Max email records | 100,000 per file |
| Max unfinished files per account | 10 |
| Active files per account | 1 at a time (fair queue) |
| API upload attempts | 20 per hour per account |
| API request rate | 240 requests/minute per key (configurable) |
| Cost | 1 credit per unique email; Unknown results refunded |

Details and error behavior: [Errors & limits](errors-limits.md).

## Result categories

| Kind | Meaning |
|---|---|
| `results` | All processed rows with statuses and details |
| `valid` | Confirmed deliverable mailboxes |
| `invalid` | Invalid, disposable, bad syntax/domain/MX/mailbox |
| `catchall` | Domains that accept any address |
| `unknown` | Inconclusive / greylisted results (credits refunded) |
| `duplicates` | Duplicate addresses removed during ingest |
| `final` | Combined result after a catch-all re-check |

## Example

```bash
export VB_API_KEY="vb_live_your_key_here"
export VB_API_BASE="https://validbounce.io/api/v1"

curl -sS -X POST "$VB_API_BASE/jobs" \
  -H "Authorization: Bearer $VB_API_KEY" \
  -F "file=@list.csv" \
  -F "catchall=on"
```

Continue with the [Quickstart](quickstart.md).
