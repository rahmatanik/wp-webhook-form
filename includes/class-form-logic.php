<?php
namespace WPWF;

/** Pure logic (no WordPress calls) so it can be unit tested. */
final class Form_Logic {
    public const MAX_PER_HOUR = 5;

    /**
     * @param array{name:string,email:string,message:string,website:string} $in already sanitized by WordPress
     * @return array{spam:bool,errors:string[],data:array{name:string,email:string,message:string}}
     */
    public static function validate(array $in, int $recent_submissions): array {
        $data = ['name' => trim($in['name'] ?? ''), 'email' => trim($in['email'] ?? ''), 'message' => trim($in['message'] ?? '')];
        // Honeypot: real people never fill the hidden field.
        if (trim($in['website'] ?? '') !== '') { return ['spam' => true, 'errors' => [], 'data' => $data]; }
        $errors = [];
        if ($data['name'] === '' || mb_strlen($data['name']) > 100) { $errors[] = 'Please enter your name.'; }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $data['email'])) { $errors[] = 'Please enter a valid email address.'; }
        if (mb_strlen($data['message']) > 2000) { $errors[] = 'Your message is too long.'; }
        if ($recent_submissions >= self::MAX_PER_HOUR) { $errors[] = 'Too many submissions. Please try again later.'; }
        return ['spam' => false, 'errors' => $errors, 'data' => $data];
    }

    /** Only https:// webhooks, never local/private addresses (basic SSRF guard). */
    public static function is_safe_webhook(string $url): bool {
        $p = parse_url($url);
        if (!$p || ($p['scheme'] ?? '') !== 'https' || empty($p['host'])) { return false; }
        $host = strtolower($p['host']);
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) { return false; }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }
        return true;
    }

    /** @return array<string,mixed> */
    public static function payload(array $data, string $site): array {
        return ['name' => $data['name'], 'email' => $data['email'], 'message' => $data['message'], 'site' => $site, 'source' => 'wp-webhook-form'];
    }
}
