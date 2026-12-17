# Sunfox Redfish Client

`sunfoxcz/redfish-client` reads inventory and telemetry from Redfish services.
It requires PHP 8.4+. See [README.md](README.md) for the public API and usage examples.

## Development and checks

Run commands from the repository root. Install dependencies with `composer install`.
If `php` and `composer` are unavailable on PATH in this environment, use the Docker
wrappers `~/.local/bin/php8.4` and `~/.local/bin/composer8.4`. For example, run
`~/.local/bin/php8.4 vendor/bin/phpstan analyse`.

```sh
composer test
vendor/bin/phpstan analyse
vendor/bin/phpcs --standard=PSR12 src tests bin/redfish-client
bin/redfish-client --help
```

- Use `declare(strict_types=1)`, follow PSR-12, and use the `Sunfox\RedfishClient`
  namespace under `src/`. PHPStan checks `src/` at level `max`. Preserve generic
  types for collections and array shapes in PHPDoc.
- To fix coding style automatically, run `vendor/bin/phpcbf --standard=PSR12`
  with the paths to the files you are editing.
- `composer test` runs standalone PHP scripts without connecting to a BMC.
  Put tests for navigation, error handling, and HTTP request counts in
  `tests/discovery.php`, power readings in `tests/power-report.php`, and CLI
  behavior in `tests/console.php`. Register new test scripts under `scripts.test`
  in `composer.json`. Use mock responses and anonymized data in `tests/fixtures/`.

## Working with Redfish

- `src/Client.php` accepts a PSR-18 client and a PSR-17 request factory.
  `src/Http/Transport.php` handles GET requests, Basic authentication, URI
  validation, and error mapping. Keep requests on the configured origin
  (same scheme, host, and port) and restrict paths to `/redfish/v1/`.
- For direct reads, distinguish `AuthenticationException` (401), `AccessDeniedException`
  (403), and `ConnectionException` (connection failure). All extend `RedfishException`.
- Start at `/redfish/v1/` and follow `@odata.id` links. System and chassis IDs
  can differ from `1` and may be non-numeric. `getSystem(2)` looks up Redfish ID
  `"2"`. Use `getChassis()` for the main chassis and `getAllChassis()` for all
  chassis, including storage enclosures.
- `src/Http/Discovery.php` handles embedded data, links, and pagination.
  Deduplicate resources by URI within each traversal. Drive bay numbers can
  repeat across chassis.
- `Collection<T>` tracks the returned resources (`items`), whether the service
  provided the target link or list (`advertised`), and errors by URI (`errors`).
  Keep readable items when an individual branch returns 403 or 404. Propagate
  service root failures, 401 and 429 responses, and connection failures as
  exceptions during collection traversal.
- In the public API, only `get*` methods on the client and linked resources in
  `src/Resource/` may initiate HTTP requests. Property access, DTO helpers, and
  iteration over a returned collection are local operations. The client does
  not cache responses between calls.
- DTOs in `src/Dto/` are `readonly`. `Dto\Resource` retains the `uri` and original
  `data`. When mapping values in constructors, distinguish missing values from
  zero and `false`. For unrecognized states, preserve the original string
  alongside the `Unknown` enum case. Keep vendor extensions in `src/Oem/`.

## CLI

- Use `bin/redfish-client` in a source checkout. When another project installs
  the library, Composer creates `vendor/bin/redfish-client`. Keep both autoloader
  paths working in the entry script.
- `src/Console/Application.php` defines commands using Nette Command Line
  attributes. `get [URI]` prints JSON. The other commands print tables. Write
  data to stdout and errors and warnings to stderr. Exit with 0 on success,
  1 on runtime failure or incomplete inventory, and 2 for invalid arguments.
- `src/Console/ClientFactory.php` builds the client with Guzzle. The CLI requires
  HTTPS, verifies certificates, and disables redirects. Environment variables
  `REDFISH_URL`, `REDFISH_USERNAME`, and `REDFISH_PASSWORD` take precedence over
  values in `.env` in the current directory. Help and version information work
  without credentials.
- Use a read-only account for live requests. Keep `.env` out of Git. Exclude
  credentials, response bodies, and hardware identifiers from logs and error
  messages.
