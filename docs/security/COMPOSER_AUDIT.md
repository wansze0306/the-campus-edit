# Composer Security Audit

Generated on 12 Dec 2026 with `composer audit --locked --format=json` (Packagist advisory database). Report only: no dependency was upgraded.

**Summary:** 40 advisories in 7 packages — high 2, medium 32, low 6. No abandoned packages. None affect `bacon/bacon-qr-code` 3.1.1 or `dasprid/enum` (added in Phase 3); every affected package was already installed before Phase 3.

## Upgrade targets (minimum version that clears every advisory)

| Package | Installed | Minimum safe version | Dependency type | Advisories |
| --- | --- | --- | --- | --- |
| `guzzlehttp/guzzle` | 8.5.0 | 8.6.4 | Transitive, production | 5 |
| `laravel/framework` | 13.42.0 | 13.46.0 | Direct, production | 25 |
| `league/commonmark` | 2.10.7 | later than 2.10.8 | Transitive, production | 3 |
| `nesbot/carbon` | 3.15.1 | later than 3.15.1 | Transitive, production | 2 |
| `symfony/http-kernel` | 8.1.11 | 8.1.12 | Transitive, production | 1 |
| `symfony/mailer` | 8.1.10 | 8.1.12 | Transitive, production | 2 |
| `symfony/routing` | 8.1.11 | 8.1.12 | Transitive, production | 2 |

`laravel/framework` 13.46.0 is the single upgrade that matters most: Guzzle, CommonMark, Carbon and the Symfony components are pulled in by Laravel, so `composer update laravel/framework --with-all-dependencies` would normally clear them too. It must be tested (full suite and MySQL suite) before being accepted.

## All advisories

| # | Package | Advisory ID | CVE | Severity | Installed | Fixed version | Dependency type | Title |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | `laravel/framework` | PKSA-7567-ypy7-f3yn | CVE-2026-142610 | High | 13.42.0 | 13.44.1 | Direct, production | Numeric validation can exhaust resources via extreme exponent input |
| 2 | `symfony/http-kernel` | PKSA-k1tg-4k6j-w4xf | CVE-2026-133743 | High | 8.1.11 | 8.1.12 | Transitive, production | CVE-2026-133743: Inline Fragments Let Untrusted Forwarded Headers Change the URLs of asset() and absolute_url(): Incomplete Fix for CVE-2026-123339 |
| 3 | `guzzlehttp/guzzle` | PKSA-3rbx-zm6m-g9fw | — | Medium | 8.5.0 | 8.5.4 | Transitive, production | Malformed proxy URL can silently bypass the configured proxy in guzzlehttp/guzzle |
| 4 | `guzzlehttp/guzzle` | PKSA-kv5x-nfzp-zykx | — | Medium | 8.5.0 | 8.5.5 | Transitive, production | Reparsed URI string can bypass host-based checks in guzzlehttp/guzzle |
| 5 | `laravel/framework` | PKSA-16fm-tg19-kz9f | CVE-2026-142644 | Medium | 13.42.0 | 13.43.0 | Direct, production | Quadratic regex backtracking in the decimal validation rule can cause denial of service |
| 6 | `laravel/framework` | PKSA-2jm5-zg8t-gmsk | CVE-2026-142635 | Medium | 13.42.0 | 13.43.0 | Direct, production | IP Spoofing via Host Header in TrustProxies Middleware Forge/Vapor Auto-Detection |
| 7 | `laravel/framework` | PKSA-3hwq-8887-7jyg | — | Medium | 13.42.0 | 13.46.0 | Direct, production | TrustProxies accepts non-path X-Forwarded-Prefix values, allowing generated URLs and password reset links to point to another host |
| 8 | `laravel/framework` | PKSA-3x2y-3rbt-8qtd | CVE-2026-142638 | Medium | 13.42.0 | 13.43.0 | Direct, production | Unescaped bound attributes on Blade dynamic components that resolve to class-based components |
| 9 | `laravel/framework` | PKSA-4zx3-v5y3-4kd2 | CVE-2026-142641 | Medium | 13.42.0 | 13.43.0 | Direct, production | File validation bypass via empty input field colliding with an upload in Request::all() |
| 10 | `laravel/framework` | PKSA-5dj2-fd25-jhbd | — | Medium | 13.42.0 | 13.46.0 | Direct, production | Memory exhaustion in validation message formatting via placeholders in wildcard array keys |
| 11 | `laravel/framework` | PKSA-6gnv-zb3x-x4nv | CVE-2026-142624 | Medium | 13.42.0 | 13.43.0 | Direct, production | Nested sometimes validation rules skipped when value is __missing__ |
| 12 | `laravel/framework` | PKSA-72qz-99bg-gc1h | — | Medium | 13.42.0 | 13.45.0 | Direct, production | Denial of Service using the `distinct` validation rule |
| 13 | `laravel/framework` | PKSA-8xww-thk8-8pd2 | — | Medium | 13.42.0 | 13.45.0 | Direct, production | Distinct validation rule bypass with invalid UTF-8 array keys |
| 14 | `laravel/framework` | PKSA-9k58-88tz-n56v | — | Medium | 13.42.0 | 13.45.0 | Direct, production | Input validation bypass using `distinct` empty keys |
| 15 | `laravel/framework` | PKSA-c3qv-pyjx-rn63 | CVE-2026-142642 | Medium | 13.42.0 | 13.43.0 | Direct, production | XSS via unescaped Stringable values in Blade component attribute bag |
| 16 | `laravel/framework` | PKSA-d6ry-5qks-bts3 | — | Medium | 13.42.0 | 13.45.0 | Direct, production | IP spoofing |
| 17 | `laravel/framework` | PKSA-h3t8-9js4-fnmt | — | Medium | 13.42.0 | 13.46.0 | Direct, production | Open redirect bypass in RedirectResponse::enforceSameOrigin() via backslash URL parser mismatch |
| 18 | `laravel/framework` | PKSA-nbbk-znnv-3y2b | CVE-2026-142611 | Medium | 13.42.0 | 13.43.0 | Direct, production | Empty array key validation bypass |
| 19 | `laravel/framework` | PKSA-nrwf-drgv-dtyn | CVE-2026-142643 | Medium | 13.42.0 | 13.43.0 | Direct, production | Validation exists rule can be bypassed with integer or boolean input on MySQL/MariaDB |
| 20 | `laravel/framework` | PKSA-qvhs-ry2j-51w5 | CVE-2026-142634 | Medium | 13.42.0 | 13.43.0 | Direct, production | Eloquent mass-assignment guard bypass via attribute-name normalization mismatch |
| 21 | `laravel/framework` | PKSA-sr9t-nhyt-2gqs | CVE-2026-142637 | Medium | 13.42.0 | 13.43.0 | Direct, production | Fluent Rule::exists() and Rule::unique() where() values can be interpreted as reserved predicates instead of literal values |
| 22 | `laravel/framework` | PKSA-t3j2-z489-s8s7 | — | Medium | 13.42.0 | 13.46.0 | Direct, production | Operator injection in the two-argument form of whereRelation(), wherePivot() and whereNot() |
| 23 | `laravel/framework` | PKSA-wc5q-4dzj-9kcd | — | Medium | 13.42.0 | 13.46.0 | Direct, production | Unvalidated X-Forwarded-Prefix from trusted proxies allows URL injection into generated URLs and password-reset mail |
| 24 | `laravel/framework` | PKSA-xdzw-wz88-g4fr | — | Medium | 13.42.0 | 13.46.0 | Direct, production | Unescaped Vite asset tag attributes with trusted X-Forwarded-Prefix allow HTML injection in framework |
| 25 | `laravel/framework` | PKSA-xggw-63vc-6cjz | CVE-2026-142625 | Medium | 13.42.0 | 13.43.0 | Direct, production | Denial of service in email validation via oversized Unicode domains |
| 26 | `laravel/framework` | PKSA-zqv1-wb2k-m778 | CVE-2026-142623 | Medium | 13.42.0 | 13.43.0 | Direct, production | Unbounded $ref chain resolution in Illuminate\JsonSchema\Deserializer allows denial of service |
| 27 | `league/commonmark` | PKSA-2bmm-q557-5vc9 | — | Medium | 2.10.7 | later than 2.10.8 | Transitive, production | Inefficient regular expressions allow denial of service, especially with PCRE JIT disabled |
| 28 | `league/commonmark` | PKSA-r8hh-2rbv-9n38 | — | Medium | 2.10.7 | 2.10.8 | Transitive, production | Excessive backtracking in AttributesExtension attribute list parsing |
| 29 | `nesbot/carbon` | PKSA-4m8w-st5d-6d84 | CVE-2026-140253 | Medium | 3.15.1 | later than 3.15.1 | Transitive, production | CarbonInterval::fromString() takes quadratic time in the number of parts (CPU exhaustion from a long duration string) |
| 30 | `nesbot/carbon` | PKSA-f7y1-63y2-26n7 | CVE-2026-141398 | Medium | 3.15.1 | later than 3.15.1 | Transitive, production | isoFormat() and translatedFormat() take quadratic time in the length of the format string |
| 31 | `symfony/mailer` | PKSA-9r8k-3vgs-8f3v | CVE-2026-133755 | Medium | 8.1.10 | 8.1.12 | Transitive, production | CVE-2026-133755: Mailer Trusts Replies That a Man in the Middle Injects Right After STARTTLS |
| 32 | `symfony/mailer` | PKSA-vqxj-j8fm-1q3k | CVE-2026-133751 | Medium | 8.1.10 | 8.1.12 | Transitive, production | CVE-2026-133751: Mailer's require_tls Can Be Bypassed by a Man in the Middle |
| 33 | `symfony/routing` | PKSA-2vy6-qchn-f13r | CVE-2026-133754 | Medium | 8.1.11 | 8.1.12 | Transitive, production | CVE-2026-133754: UrlGenerator Lets Host Placeholder Values Send Generated URLs to Another Host |
| 34 | `symfony/routing` | PKSA-pbtx-4qgh-mmkh | CVE-2026-133746 | Medium | 8.1.11 | 8.1.12 | Transitive, production | CVE-2026-133746: UrlGenerator Can Still Generate URLs to Another Host: Incomplete Fix for CVE-2026-45065 |
| 35 | `guzzlehttp/guzzle` | PKSA-3vmw-783p-b41f | — | Low | 8.5.0 | 8.6.4 | Transitive, production | Response header lines misread as separate headers in guzzlehttp/guzzle |
| 36 | `guzzlehttp/guzzle` | PKSA-qbjw-g7cw-56zd | — | Low | 8.5.0 | 8.6.1 | Transitive, production | Proxy credentials disclosed to tunneled origins by the stream handler in guzzlehttp/guzzle |
| 37 | `guzzlehttp/guzzle` | PKSA-w3q2-571g-f8mk | — | Low | 8.5.0 | 8.5.2 | Transitive, production | URI fragments disclosed in stream handler request targets in guzzlehttp/guzzle |
| 38 | `laravel/framework` | PKSA-831d-m9yh-dqkh | — | Low | 13.42.0 | 13.44.1 | Direct, production | HTML attribute injection in Markdown mail when Markdown::withSecuredEncoding() is enabled |
| 39 | `laravel/framework` | PKSA-zz6c-99qn-3hnd | CVE-2026-142626 | Low | 13.42.0 | 13.43.0 | Direct, production | Markdown secured encoding bypassed when Blade views are cached |
| 40 | `league/commonmark` | PKSA-m1cp-gj4q-vmzp | — | Low | 2.10.7 | 2.10.8 | Transitive, production | `max_delimiters_per_line` undercounted long delimiter runs |

## Relevance to this application

- High: `symfony/http-kernel` (forwarded headers in inline fragments) and `laravel/framework` numeric validation with extreme exponents. The application does not trust proxies by default and uses `integer` rules (not open `numeric`) on public inputs, which lowers but does not remove the risk.
- Several Laravel advisories concern TrustProxies / X-Forwarded-Prefix, Markdown mail and JSON Schema, which this application does not configure or use.
- Mailer advisories only matter if SMTP with STARTTLS is configured (tests use the `array` mailer).
- Recommendation: upgrade before any real deployment; for the assessment build the decision is left to the team.
