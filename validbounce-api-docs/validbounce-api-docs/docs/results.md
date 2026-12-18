# Downloading Results

Download categorized CSV files for a finished validation job.

```http
GET /api/v1/jobs/{job_id}/results/{kind}
Authorization: Bearer vb_live_xxxxxxxx
```

## Result kinds

| Kind | Description |
|---|---|
| `results` | All processed addresses with final statuses and details |
| `valid` | Confirmed deliverable mailboxes |
| `invalid` | Invalid, disposable, bad syntax/domain/MX/mailbox results |
| `catchall` | Domains that accept mail for any address |
| `unknown` | Inconclusive or greylisted results — credits are refunded for these |
| `duplicates` | Duplicate addresses removed during ingest |
| `final` | Combined results after a catch-all re-check |

Not every kind is present for every job. Check the `files` array or `downloads` map on the job object first:

```json
{
  "files": ["invalid", "results", "valid"],
  "downloads": {
    "results": "/api/v1/jobs/vb_.../results/results",
    "valid": "/api/v1/jobs/vb_.../results/valid",
    "invalid": "/api/v1/jobs/vb_.../results/invalid"
  }
}
```

## Download

```bash
curl -sS -OJ \
  -H "Authorization: Bearer $VB_API_KEY" \
  "https://validbounce.io/api/v1/jobs/vb_0123456789abcdef0123456789abcdef/results/valid"
```

Response:

- `200 OK`
- `Content-Type: text/csv`
- `Content-Disposition: attachment`

## CSV fields

Result CSVs are UTF-8 files. Typical result fields include:

| Column | Description |
|---|---|
| `Email_Normalized` | Normalized email address |
| `Final_Status` | `VALID`, `INVALID`, `CATCH-ALL` or `UNKNOWN` |
| `Reason` | Human-readable result explanation |
| `Disposable` | Disposable-domain flag |
| `Role_Based` | Role-address flag (for example `info@`) |
| `Free_Provider` | Free email provider flag |
| `MX_Host` | Mail exchange host used for the check |
| `Check_Level` | Validation depth used |

Additional provider/check fields may be present depending on the validation result.

## Errors

| Status | Code | Meaning |
|---|---|---|
| `404` | `not_found` | Job does not exist or belongs to another account |
| `404` | `not_ready` | Result file is not available yet or the job did not produce that kind |

## Retention and deletion

- Result files are private to the owning account
- Files auto-delete at `expires_at`
- Delete early with `DELETE /jobs/{job_id}`
- A deleted job reports status `DELETED`; files are no longer downloadable

API keys can only access jobs belonging to their own account. Cross-account result requests return `404`.
