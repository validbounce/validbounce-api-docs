<?php
// ValidBounce API example. Requires PHP with the curl extension.
// Usage: VB_API_KEY=vb_live_... php php_example.php list.csv

$base = getenv('VB_API_BASE') ?: 'https://validbounce.io/api/v1';
$key = getenv('VB_API_KEY');
if (!$key) {
    fwrite(STDERR, "Set VB_API_KEY to your ValidBounce API key\n");
    exit(1);
}
$file = $argv[1] ?? 'list.csv';
if (!is_file($file)) {
    fwrite(STDERR, "File not found: $file\n");
    exit(1);
}
$auth = "Authorization: Bearer {$key}";

function json_request(string $url, string $auth, array $post = null)
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [$auth],
        CURLOPT_TIMEOUT => 120,
    ];
    if ($post !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = $post;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) {
        throw new RuntimeException($err ?: 'Request failed');
    }
    $json = json_decode($body, true);
    if ($code < 200 || $code >= 300) {
        throw new RuntimeException("HTTP {$code}: {$body}");
    }
    return $json;
}

try {
    $job = json_request("{$base}/jobs", $auth, [
        'file' => new CURLFile($file),
        'catchall' => 'on',
    ]);
    $jobId = $job['id'];
    echo "Queued: {$jobId}\n";

    do {
        sleep(5);
        $job = json_request("{$base}/jobs/{$jobId}", $auth);
        echo "Status: " . ($job['status'] ?? 'UNKNOWN') . "\n";
    } while (in_array($job['status'] ?? '', ['QUEUED', 'PROCESSING'], true));

    print_r($job['counts'] ?? []);

    if (($job['status'] ?? '') === 'COMPLETED' && in_array('valid', $job['files'] ?? [], true)) {
        $ch = curl_init("{$base}/jobs/{$jobId}/results/valid");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [$auth],
            CURLOPT_TIMEOUT => 120,
        ]);
        $csv = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $csv !== false) {
            file_put_contents('valid.csv', $csv);
            echo "Saved valid.csv\n";
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
