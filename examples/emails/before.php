<?php
function normalizeEmails(array $rows): array {
    $out = [];
    foreach ($rows as $row) {
        $email = strtolower(trim($row['email']));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $out[] = $email;
        }
    }
    return array_unique($out);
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
$result = normalizeEmails($rows);
$time = microtime(true) - $start;
$mem = memory_get_peak_usage(true);

printf("Time: %.2f sec\n", $time);
printf("Peak memory: %.2f MB\n", $mem / 1024 / 1024);
printf("Unique emails: %d\n", count($result));
