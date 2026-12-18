#!/usr/bin/env python3
"""ValidBounce API example.

Requires: pip install requests
Usage: VB_API_KEY=vb_live_... python python_example.py list.csv
"""
import os
import sys
import time

import requests

BASE = os.environ.get("VB_API_BASE", "https://validbounce.io/api/v1")
KEY = os.environ.get("VB_API_KEY")
if not KEY:
    raise SystemExit("Set VB_API_KEY to your ValidBounce API key")
HEADERS = {"Authorization": f"Bearer {KEY}"}
path = sys.argv[1] if len(sys.argv) > 1 else "list.csv"


def main():
    with open(path, "rb") as fh:
        resp = requests.post(
            f"{BASE}/jobs",
            headers=HEADERS,
            files={"file": (os.path.basename(path), fh)},
            data={"catchall": "on"},
            timeout=120,
        )
    if not resp.ok:
        raise SystemExit(f"Upload failed ({resp.status_code}): {resp.text}")
    job = resp.json()
    job_id = job["id"]
    print("Queued:", job_id)

    while job["status"] in ("QUEUED", "PROCESSING"):
        time.sleep(5)
        job = requests.get(f"{BASE}/jobs/{job_id}", headers=HEADERS, timeout=30).json()
        print("Status:", job["status"], job.get("progress"), "%")

    print("Final status:", job["status"])
    print("Counts:", job.get("counts"))

    if job["status"] == "COMPLETED":
        for kind in job.get("files", []):
            if kind == "valid":
                out = requests.get(
                    f"{BASE}/jobs/{job_id}/results/{kind}",
                    headers=HEADERS,
                    timeout=120,
                )
                out.raise_for_status()
                with open("valid.csv", "wb") as fh:
                    fh.write(out.content)
                print("Saved valid.csv")
                break


if __name__ == "__main__":
    main()
