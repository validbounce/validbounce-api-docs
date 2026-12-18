# ValidBounce API Docs

Official developer documentation for the **ValidBounce Email Validation API**.

Validate email lists asynchronously, track job progress, download categorized CSV results, and run catch-all re-checks using a simple Bearer-authenticated REST API.

- **Base URL:** `https://validbounce.io/api/v1`
- **Authentication:** `Authorization: Bearer vb_live_...`
- **Format:** JSON + multipart file uploads / CSV downloads
- **Docs site:** https://validbounce.github.io/validbounce-api-docs/

> This repository contains documentation only. No backend source code, credentials, environment files, customer data or private infrastructure details belong here.

## Documentation

- [Overview](docs/index.md)
- [Quickstart](docs/quickstart.md)
- [Authentication](docs/authentication.md)
- [Validation jobs](docs/jobs.md)
- [Downloading results](docs/results.md)
- [Catch-all re-check](docs/catchall-recheck.md)
- [Errors, limits and rate limits](docs/errors-limits.md)
- [Code examples](docs/examples.md)
- [OpenAPI 3 specification](openapi.yaml)
- [Postman collection](postman/ValidBounce.postman_collection.json)

## Quick example

```bash
export VALIDBOUNCE_API_KEY="vb_live_your_key_here"
export BASE="https://validbounce.io/api/v1"

# Upload a list
curl -X POST "$BASE/jobs" \
  -H "Authorization: Bearer $VALIDBOUNCE_API_KEY" \
  -F "file=@list.csv" \
  -F "catchall=on"

# Check a job
curl -H "Authorization: Bearer $VALIDBOUNCE_API_KEY" \
  "$BASE/jobs/vb_abc123"

# Download Valid results as CSV
curl -H "Authorization: Bearer $VALIDBOUNCE_API_KEY" \
  -o valid.csv "$BASE/jobs/vb_abc123/results/valid"
```

## Highlights

- Accepted upload formats: `.txt`, `.csv`, `.tsv`, `.xlsx`, `.xls`
- Default cost: 1 credit per unique email; Unknown results are refunded automatically
- Default max upload: 50 MB / up to 100,000 email records
- Queue limit: max 10 unfinished files per account; one active file per account in fair queue order
- API upload attempts limited to 20 per hour per account
- Default API rate limit: 240 requests per minute per key
- Each API key can only access its own account's jobs and result files

## Support

- Website: https://validbounce.io
- Email: admin@validbounce.io

## For maintainers

The docs site is built with MkDocs Material via GitHub Actions:

```bash
pip install mkdocs-material
mkdocs serve
```

The workflow in `.github/workflows/pages.yml` deploys the `site/` output to GitHub Pages on pushes to `main`.
