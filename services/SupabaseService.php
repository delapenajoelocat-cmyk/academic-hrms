<?php
declare(strict_types=1);

final class SupabaseService
{
    public function publicConfig(): array
    {
        $url = rtrim((string)(getenv('SUPABASE_URL') ?: ''), '/');
        $publishableKey = trim((string)(getenv('SUPABASE_PUBLISHABLE_KEY') ?: getenv('SUPABASE_ANON_KEY') ?: ''));

        return [
            'url' => $url,
            'publishable_key' => $publishableKey,
            'enabled' => $url !== '' && $publishableKey !== '',
        ];
    }
}
