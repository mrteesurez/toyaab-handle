# Standalone application rules

- Keep discovery SQL in `models/Discovery.php` and shaping/validation in `services/DiscoveryService.php`; HTML and JSON must share the same public-only filtering.
- Discovery filters visibility at query time and returns a narrow public identity projection; this prevents private/unlisted records and sensitive account columns from entering results.
- `is_indexable` is the future external-search opt-in, not internal discovery visibility; this preserves existing public/unlisted semantics without changing Toyaab Search.
- Discovery is GET-only, server-rendered, and uses existing helpers/tokens; this keeps the cPanel application lightweight and usable without JavaScript.
- Run the dependency-free PHP tests under `tests/` with a disposable database when required; this verifies privacy behavior against real SQL without touching deployment data.