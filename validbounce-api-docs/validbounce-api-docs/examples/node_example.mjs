#!/usr/bin/env node
// ValidBounce API example. Requires Node.js 18+.
// Usage: VB_API_KEY=vb_live_... node node_example.mjs list.csv
import { readFile, writeFile } from "node:fs/promises";
import { basename } from "node:path";

const BASE = process.env.VB_API_BASE || "https://validbounce.io/api/v1";
const KEY = process.env.VB_API_KEY;
if (!KEY) {
  console.error("Set VB_API_KEY to your ValidBounce API key");
  process.exit(1);
}
const path = process.argv[2] || "list.csv";
const authHeaders = { Authorization: `Bearer ${KEY}` };

const file = await readFile(path);
const form = new FormData();
form.append("file", new Blob([file]), basename(path));
form.append("catchall", "on");

let resp = await fetch(`${BASE}/jobs`, {
  method: "POST",
  headers: authHeaders,
  body: form,
});
let job = await resp.json();
if (!resp.ok || !job.id) {
  console.error("Upload failed", job);
  process.exit(1);
}
console.log("Queued:", job.id);

while (job.status === "QUEUED" || job.status === "PROCESSING") {
  await new Promise((resolve) => setTimeout(resolve, 5000));
  const r = await fetch(`${BASE}/jobs/${job.id}`, { headers: authHeaders });
  job = await r.json();
  console.log("Status:", job.status, job.progress, "%");
}

console.log("Final status:", job.status);
console.log("Counts:", job.counts);

if (job.status === "COMPLETED" && job.files?.includes("valid")) {
  const r = await fetch(`${BASE}/jobs/${job.id}/results/valid`, { headers: authHeaders });
  if (!r.ok) {
    console.error("Download failed", await r.text());
    process.exit(1);
  }
  const data = Buffer.from(await r.arrayBuffer());
  await writeFile("valid.csv", data);
  console.log("Saved valid.csv");
}
