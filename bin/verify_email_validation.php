<?php
declare(strict_types=1);

require dirname(__DIR__).'/services/EmailValidationService.php';

$checks = [];
$mxResolver = static fn(string $domain, int $type): array => $type === DNS_MX ? [['target'=>'mail.example.test']] : [];
$mxValidator = new EmailValidationService($mxResolver);
$checks['valid email and MX domain'] = $mxValidator->validate('applicant@example.test')['valid'];
$checks['uppercase and surrounding spaces normalized'] = $mxValidator->validate('  Applicant@Example.Test  ')['email'] === 'applicant@example.test';

foreach ([
    '',
    'johndoe',
    'john@',
    'john@gmail',
    'john@@gmail.com',
    'john@gmail..com',
    '@gmail.com',
    'john gmail.com',
    'john@exa mple.com',
] as $invalidEmail) {
    $checks['invalid format rejected: '.($invalidEmail === '' ? 'empty' : $invalidEmail)] =
        $mxValidator->validate($invalidEmail)['reason'] === 'invalid_format';
}

$noMailResolver = static fn(string $domain, int $type): array => [];
$checks['domain without MX or address records rejected'] =
    (new EmailValidationService($noMailResolver))->validate('applicant@example.test')['reason'] === 'no_mail_server';

$fallbackAddressResolver = static fn(string $domain, int $type): array =>
    $type === DNS_A ? [['ip'=>'192.0.2.1']] : [];
$checks['implicit MX address fallback accepted'] =
    (new EmailValidationService($fallbackAddressResolver))->validate('applicant@example.test')['valid'];

$temporaryFailureResolver = static fn(string $domain, int $type): false => false;
$checks['temporary DNS failure requests retry'] =
    (new EmailValidationService($temporaryFailureResolver))->validate('applicant@example.test')['reason'] === 'dns_unavailable';

$throwingResolver = static function (string $domain, int $type): array {
    throw new RuntimeException('Simulated DNS resolver failure.');
};
$checks['resolver exception requests retry'] =
    (new EmailValidationService($throwingResolver))->validate('applicant@example.test')['reason'] === 'dns_unavailable';

$controller = (string)file_get_contents(dirname(__DIR__).'/controllers/PageController.php');
$handlerStart = strpos($controller, 'private function handlePublicJobApplication(): void');
$handlerEnd = strpos($controller, 'private function handleRecruitmentAction(): void', (int)$handlerStart);
$handler = $handlerStart !== false && $handlerEnd !== false
    ? substr($controller, $handlerStart, $handlerEnd - $handlerStart)
    : '';
$validationPosition = strpos($handler, '$this->emailValidation->validate');
$transactionPosition = strpos($handler, '$db->beginTransaction();');
$insertPosition = strpos($handler, '$this->recruitmentModel->create(');
$checks['backend email validation runs before any application insert'] =
    $validationPosition !== false &&
    $transactionPosition !== false &&
    $insertPosition !== false &&
    $validationPosition < $transactionPosition &&
    $validationPosition < $insertPosition;
$checks['canonical email is saved in the primary PostgreSQL recruitment row'] =
    str_contains($handler, "'email'=>\$email") &&
    str_contains($handler, '$this->recruitmentModel->create(');

$failed = array_filter($checks, static fn(bool $passed): bool => !$passed);
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ').$label."\n";
}

if ($failed) {
    exit(1);
}

echo "EMAIL VALIDATION VERIFICATION: PASS\n";
