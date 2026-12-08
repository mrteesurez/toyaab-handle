# Standalone application rules

- Keep discovery SQL in `models/Discovery.php` and shaping/validation in `services/DiscoveryService.php`; HTML and JSON must share the same public-only filtering.
- Discovery filters visibility at query time and returns a narrow public identity projection; this prevents private/unlisted records and sensitive account columns from entering results.
- `is_indexable` is the future external-search opt-in, not internal discovery visibility; this preserves existing public/unlisted semantics without changing Toyaab Search.
- Discovery is GET-only, server-rendered, and uses existing helpers/tokens; this keeps the cPanel application lightweight and usable without JavaScript.
- Run the dependency-free PHP tests under `tests/` with a disposable database when required; this verifies privacy behavior against real SQL without touching deployment data.
- Dispatch `/api/v1/*` through a separate session-free PHP bootstrap and central service guard; this keeps cookie login and service authentication independent.
- Store service secrets only as SHA-256 hashes and import through CLI stdin; this keeps credentials out of browser code, command arguments, logs and source.
- Use service-row locks and one fixed-window counter per service for quotas; this enforces concurrent limits and prevents rotation from multiplying allowance.
- Log only server-generated request IDs, service/credential IDs, operation, status and duration; this supports audits without storing tokens or personal queries.
- External versioned lookup requires public visibility and the external index opt-in; this preserves existing privacy choices while local discovery stays unchanged.