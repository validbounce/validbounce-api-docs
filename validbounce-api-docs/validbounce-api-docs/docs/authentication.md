# Authentication

The ValidBounce API uses **Bearer API keys**.

## Header

Send the key in the `Authorization` header on every API request:

```http
Authorization: Bearer vb_live_xxxxxxxxxxxxxxxx
```

Example:

```bash
curl -sS "https://validbounce.io/api/v1/account" \
  -H "Authorization: Bearer $VB_API_KEY"
```

## Key lifecycle

- Create keys in your dashboard under **API**
- Give each key a clear label (for example `production`, `staging`, `client-acme`)
- The plaintext key is shown **once** when created; store it in a secret manager or environment variable
- ValidBounce stores only a SHA-256 hash of the key
- Revoke keys from the API page whenever a key is no longer needed or may be exposed
- Removing/revoking a key immediately disables it for future requests
- API access also requires a verified account with API access enabled

## Security best practices

- Keep keys on your backend server — never in browser JavaScript, public repositories or mobile app binaries
- Use a separate key per application/environment
- Use environment variables or a secrets manager:
  ```bash
  export VB_API_KEY="vb_live_..."
  ```
- Always use HTTPS
- Rotate a key by creating a new one, deploying it, then revoking the old one
- If a key is exposed, revoke it immediately and inspect your API request history

## Unauthorized responses

Missing, invalid, revoked or disabled keys return `401 Unauthorized`:

```json
{
  "error": {
    "code": "unauthorized",
    "message": "Invalid API key or API access is disabled."
  }
}
```

## Rate limit headers

Authenticated responses include rate limit headers for the current key:

```http
RateLimit-Limit: 240
RateLimit-Remaining: 239
RateLimit-Reset: 58
X-RateLimit-Limit: 240
X-RateLimit-Remaining: 239
X-RateLimit-Reset: 58
```

Rate limits are per API key and are configurable. Upload attempts have an additional account-level limit; see [Errors & limits](errors-limits.md).
