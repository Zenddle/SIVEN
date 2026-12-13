<?php

$url = $argv[1] ?? 'http://127.0.0.1:8123/api/v1/sales';
$token = $argv[2] ?? '';
$iterations = (int) ($argv[3] ?? 200);
$concurrency = (int) ($argv[4] ?? 20);
$start = (int) ($argv[5] ?? 1);

$mh = curl_multi_init();
$handles = [];
$counts = [201 => 0, 409 => 0, 500 => 0];

$add = function (array $items) use (&$handles, $mh, $url, $token): void {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['items' => $items]),
        CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$token, 'Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    curl_multi_add_handle($mh, $ch);
    $handles[] = $ch;
};

$poll = function () use (&$handles, &$counts, $mh): void {
    do {
        $mrc = curl_multi_exec($mh, $running);
    } while ($mrc === CURLM_CALL_MULTI_PERFORM);

    while ($done = curl_multi_info_read($mh)) {
        $ch = $done['handle'];
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errno = curl_errno($ch);

        if ($errno !== 0 || ($code !== 201 && $code !== 409)) {
            $counts[500]++;
        } else {
            $counts[$code] = ($counts[$code] ?? 0) + 1;
        }

        curl_multi_remove_handle($mh, $ch);

        $offset = array_search($ch, $handles, true);
        if ($offset !== false) {
            unset($handles[$offset]);
        }
    }

    if ($running > 0) {
        curl_multi_select($mh, 0.2);
    }
};

for ($i = 0; $i < $iterations; $i++) {
    $first = $start + ($i * 2);
    $second = $first + 1;
    $add([['product_id' => $first, 'quantity' => 1], ['product_id' => $second, 'quantity' => 1]]);
    $add([['product_id' => $second, 'quantity' => 1], ['product_id' => $first, 'quantity' => 1]]);

    while (count($handles) >= $concurrency) {
        $poll();
    }
}

while ($handles !== []) {
    $poll();
}

curl_multi_close($mh);

printf(
    "HTTP DEADLOCK pairs=%d ok=%d rejected=%d 500=%d\n",
    $iterations,
    $counts[201] ?? 0,
    $counts[409] ?? 0,
    $counts[500] ?? 0,
);
