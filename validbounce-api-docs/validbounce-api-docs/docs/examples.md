# Code Examples

Runnable examples are included in the `examples/` directory:

- [`examples/curl.sh`](https://github.com/validbounce/validbounce-api-docs/blob/main/examples/curl.sh)
- [`examples/python_example.py`](https://github.com/validbounce/validbounce-api-docs/blob/main/examples/python_example.py)
- [`examples/node_example.mjs`](https://github.com/validbounce/validbounce-api-docs/blob/main/examples/node_example.mjs)
- [`examples/php_example.php`](https://github.com/validbounce/validbounce-api-docs/blob/main/examples/php_example.php)

All examples read the API key from an environment variable and never contain real credentials.

## cURL

```bash
export VB_API_KEY="vb_live_your_key_here"
export VB_API_BASE="https://validbounce.io/api/v1"

# Upload
curl -sS -X POST "$VB_API_BASE/jobs" \
  -H "Authorization: Bearer $VB_API_KEY" \
  -F "file=@list.csv" \
  -F "catchall=on"

# Poll
curl -sS "$VB_API_BASE/jobs/vb_..." \
  -H "Authorization: Bearer $VB_API_KEY"

# Download valid CSV
curl -sS -OJ \
  -H "Authorization: Bearer $VB_API_KEY" \
  "$VB_API_BASE/jobs/vb_.../results/valid"
```

## Python

Requires `requests`:

```bash
pip install requests
export VB_API_KEY="vb_live_your_key_here"
python examples/python_example.py list.csv
```

```python
import os
import time
import requests

BASE = os.environ.get("VB_API_BASE", "https://validbounce.io/api/v1")
KEY = os.environ["VB_API_KEY"]
HEADERS = {"Authorization": f"Bearer {KEY}"}

with open("list.csv", "rb") as fh:
    r = requests.post(
        f"{BASE}/jobs",
        headers=HEADERS,
        files={"file": ("list.csv", fh, "text/csv")},
        data={"catchall": "on"},
        timeout=120,
    )
r.raise_for_status()
job = r.json()
job_id = job["id"]

while job["status"] in ("QUEUED", "PROCESSING"):
    time.sleep(5)
    job = requests.get(f"{BASE}/jobs/{job_id}", headers=HEADERS, timeout=30).json()

print(job["status"], job["counts"])

if job["status"] == "COMPLETED" and "valid" in job["files"]:
    out = requests.get(f"{BASE}/jobs/{job_id}/results/valid", headers=HEADERS, timeout=120)
    out.raise_for_status()
    open("valid.csv", "wb").write(out.content)
```

## Node.js 18+

Node 18+ includes `fetch`, `FormData` and `Blob`:

```bash
export VB_API_KEY="vb_live_your_key_here"
node examples/node_example.mjs list.csv
```

```js
import { readFile } from "node:fs/promises";

const BASE = process.env.VB_API_BASE || "https://validbounce.io/api/v1";
const KEY = process.env.VB_API_KEY;
const headers = { Authorization: `Bearer ${KEY}` };

const file = await readFile("list.csv");
const form = new FormData();
form.append("file", new Blob([file], { type: "text/csv" }), "list.csv");
form.append("catchall", "on");

let job = await fetch(`${BASE}/jobs`, { method: "POST", headers, body: form }).then(r => r.json());
while (job.status === "QUEUED" || job.status === "PROCESSING") {
  await new Promise(r => setTimeout(r, 5000));
  job = await fetch(`${BASE}/jobs/${job.id}`, { headers }).then(r => r.json());
}
console.log(job.status, job.counts);
```

## PHP

```bash
export VB_API_KEY="vb_live_your_key_here"
php examples/php_example.php list.csv
```

```php
<?php
$base = getenv('VB_API_BASE') ?: 'https://validbounce.io/api/v1';
$key = getenv('VB_API_KEY');
$file = $argv[1] ?? 'list.csv';

$ch = curl_init("$base/jobs");
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ["Authorization: Bearer $key"],
    CURLOPT_POSTFIELDS => [
        'file' => new CURLFile($file),
        'catchall' => 'on',
    ],
]);
$job = json_decode(curl_exec($ch), true);
curl_close($ch);

$jobId = $job['id'] ?? null;
if (!$jobId) {
    fwrite(STDERR, "Upload failed\n");
    exit(1);
}

do {
    sleep(5);
    $ch = curl_init("$base/jobs/$jobId");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $key"],
    ]);
    $job = json_decode(curl_exec($ch), true);
    curl_close($ch);
} while (in_array($job['status'] ?? '', ['QUEUED', 'PROCESSING'], true));

echo ($job['status'] ?? 'UNKNOWN') . "\n";
```

## Postman

Import [`postman/ValidBounce.postman_collection.json`](https://github.com/validbounce/validbounce-api-docs/blob/main/postman/ValidBounce.postman_collection.json) into Postman, then set the collection variables:

- `base_url` = `https://validbounce.io/api/v1`
- `api_key` = your `vb_live_...` key
- `job_id` = a job ID created by your account
