<?php
function normalizeEmailsFast2(array $rows): array {
    $set = [];
    foreach ($rows as $row) {
        $email = $row['email'];
        $email = trim($email);
        if ($email === '') continue;
        $email = strtolower($email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (!isset($set[$email])) {
                $set[$email] = true;
            }
        }
    }
    return array_keys($set);
}

function generateRows(int $n = 200000): array {
    $rows = [];
    for ($i = 0; $i < $n; $i++) {
        $rows[] = ['email' => " user{$i}@Example.com "];
    }
    return $rows;
}

$rows = generateRows();
$start = microtime(true);
$result = normalizeEmailsFast2($rows);
$time = microtime(true) - $start;
$mem = memory_get_peak_usage(true);

printf("Time: %.2f sec\n", $time);
printf("Peak memory: %.2f MB\n", $mem / 1024 / 1024);
printf("Unique emails: %d\n", count($result));
