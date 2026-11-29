<?php
declare(strict_types=1);

final class EmailValidationService
{
    private ?Closure $dnsLookup;

    public function __construct(?Closure $dnsLookup = null)
    {
        $this->dnsLookup = $dnsLookup;
    }

    public function validate(string $email): array
    {
        $email = strtolower(trim($email));
        if (
            $email === '' ||
            strlen($email) > 255 ||
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            return ['valid' => false, 'reason' => 'invalid_format', 'email' => $email];
        }

        $separator = strrpos($email, '@');
        if ($separator === false) {
            return ['valid' => false, 'reason' => 'invalid_format', 'email' => $email];
        }

        $domain = substr($email, $separator + 1);
        $mxRecords = $this->lookupDnsRecords($domain, DNS_MX);
        if ($mxRecords === null) {
            return ['valid' => false, 'reason' => 'dns_unavailable', 'email' => $email];
        }
        if ($mxRecords !== []) {
            return ['valid' => true, 'reason' => 'valid_domain', 'email' => $email];
        }

        foreach ([DNS_A, DNS_AAAA] as $recordType) {
            $addressRecords = $this->lookupDnsRecords($domain, $recordType);
            if ($addressRecords === null) {
                return ['valid' => false, 'reason' => 'dns_unavailable', 'email' => $email];
            }
            if ($addressRecords !== []) {
                return ['valid' => true, 'reason' => 'valid_domain', 'email' => $email];
            }
        }

        return ['valid' => false, 'reason' => 'no_mail_server', 'email' => $email];
    }

    private function lookupDnsRecords(string $domain, int $recordType): ?array
    {
        if ($this->dnsLookup !== null) {
            try {
                $records = ($this->dnsLookup)($domain, $recordType);
                return is_array($records) ? $records : null;
            } catch (Throwable $e) {
                error_log('Email domain lookup failed: '.$e->getMessage());
                return null;
            }
        }

        $lookupWarning = false;
        set_error_handler(static function (int $severity) use (&$lookupWarning): bool {
            if (($severity & (E_WARNING | E_NOTICE)) !== 0) {
                $lookupWarning = true;
                return true;
            }
            return false;
        });

        try {
            $records = dns_get_record($domain, $recordType);
        } catch (Throwable $e) {
            error_log('Email domain lookup failed: '.$e->getMessage());
            return null;
        } finally {
            restore_error_handler();
        }

        if ($lookupWarning || $records === false) {
            return null;
        }

        return $records;
    }
}
