<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * URL https yang host-nya adalah salah satu domain yang diizinkan atau subdomainnya
 * (mis. `linkedin.com` menerima `www.linkedin.com`, menolak `linkedin.com.jahat.test`).
 */
final readonly class HttpsUrlOnHost implements ValidationRule
{
    /**
     * @param  list<string>  $domains
     */
    public function __construct(private array $domains) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host = is_string($value) && str_starts_with(strtolower($value), 'https://')
            ? strtolower((string) parse_url($value, PHP_URL_HOST))
            : '';

        foreach ($this->domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return;
            }
        }

        $fail('validation.https_url_on_host')->translate(['domains' => implode(', ', $this->domains)]);
    }
}
