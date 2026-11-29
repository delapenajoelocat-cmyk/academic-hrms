<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/functions.php';

session_id('recruitment-repeat-test-' . bin2hex(random_bytes(4)));
session_start();

$first = formNonce('public_job_application');
$second = formNonce('public_job_application');

if (!validFormNonce('public_job_application', $first)) {
    fwrite(STDERR, "FAIL: first application nonce is not valid\n");
    exit(1);
}

if (!validFormNonce('public_job_application', $second)) {
    fwrite(STDERR, "FAIL: second application nonce is not valid\n");
    exit(1);
}

consumeFormNonce('public_job_application', $first);

if (validFormNonce('public_job_application', $first)) {
    fwrite(STDERR, "FAIL: submitted nonce can be replayed\n");
    exit(1);
}

if (!validFormNonce('public_job_application', $second)) {
    fwrite(STDERR, "FAIL: second form was blocked by the first submission\n");
    exit(1);
}

echo "RECRUITMENT REPEAT-SUBMISSION VERIFICATION: PASS\n";
