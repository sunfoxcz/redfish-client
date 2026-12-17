# Sunfox Redfish Client

Read inventory and telemetry from a Redfish service with PHP 8.4+. The library sends GET
requests through a PSR-18 client and creates requests with a PSR-17 factory.

## Installation

```sh
composer require sunfoxcz/redfish-client
```

## Command line

Run `vendor/bin/redfish-client` for help. In a source checkout, use `bin/redfish-client`
after `composer install`. Help and `--version` work offline.

Export the following variables or put them in a trusted, private `.env` file in the
directory where you run the command. Exported values take precedence. Use a read-only
account and the HTTPS origin of the BMC, without a path.

```dotenv
REDFISH_URL=https://bmc.example.org
REDFISH_USERNAME=reader
REDFISH_PASSWORD='replace-me'
```

```sh
vendor/bin/redfish-client systems
vendor/bin/redfish-client chassis
vendor/bin/redfish-client managers
vendor/bin/redfish-client drives
vendor/bin/redfish-client power
vendor/bin/redfish-client thermal
vendor/bin/redfish-client get
vendor/bin/redfish-client get /redfish/v1/Systems
```

`get` prints the decoded resource as JSON. It defaults to the service root. Follow
the advertised `@odata.id` links to inspect individual resources. The output can
contain sensitive inventory data. Tables use `-` for missing values.

The CLI verifies TLS certificates and does not follow redirects. For a private CA,
you can supply a PEM bundle to PHP for a single run.

```sh
php -d curl.cainfo=/path/to/ca.pem -d openssl.cafile=/path/to/ca.pem vendor/bin/redfish-client systems
```

Use `--no-color` for plain output. Exit codes are 0 for success, 1 for a runtime
failure or incomplete inventory, and 2 for invalid arguments. On partial reads,
available rows go to stdout and warnings go to stderr.

## PHP usage

The CLI uses Guzzle. In your application, supply any PSR-18 client and PSR-17 request factory.

```php
use Sunfox\RedfishClient\Client;

$client = new Client(
    baseUrl: 'https://bmc.example.org',
    username: $username,
    password: $password,
    httpClient: $httpClient,         // Psr\Http\Client\ClientInterface
    requestFactory: $requestFactory, // Psr\Http\Message\RequestFactoryInterface
);
```

Use a dedicated read-only account. Configure timeouts, certificate trust and redirect
handling on the injected client. Disable automatic redirects. The library sends Basic
credentials and only accepts links under `/redfish/v1/` on the configured origin.
Use HTTPS. The base URL has no path prefix.

## Systems

```php
$system = $client->getSystem();
echo $system->model, ' ', $system->powerState->value;
echo $system->status->health?->value ?? 'unavailable';

foreach ($system->getProcessors() as $cpu) {
    printf("%s %s\n", $cpu->socket ?? '?', $cpu->model ?? '?');
}
foreach ($system->getMemoryModules() as $module) {
    printf("%s %s MiB\n", $module->deviceLocator ?? '?', $module->capacityMiB ?? '?');
}
```

`getSystem()` returns the sole readable system on a dedicated BMC. When multiple systems
are visible, it matches the service root's `Links.ManagerProvidingService` against
`Links.ManagedBy`, then tries the manager's `Links.ManagerForServers`. If no unique
association is available, the first matching or first readable member wins. On a shared
management endpoint, order alone cannot prove physical locality.

`getSystem(2)` selects Redfish Id `"2"` regardless of order. An unavailable ID raises
an exception. For non-numeric IDs, iterate `getSystems()`. A physical chassis slot can
differ from the system ID. Two BMCs can each expose one local system with the same ID.

## Power and cooling

```php
$frame = $client->getChassis();
if ($frame->link('Power') !== null) {
    foreach ($frame->getPower()->controls as $control) {
        echo $control->currentWatts ?? 'unavailable';
    }
}
if ($frame->link('Thermal') !== null) {
    foreach ($frame->getThermal()->fans as $fan) {
        printf("%s %s %s\n", $fan->name, $fan->status->state?->value, $fan->reading ?? '?');
    }
}
```

`getChassis()` follows the selected system's Links.Chassis. Without a usable association
it consults the root collection. It excludes Enclosure and StorageEnclosure entries,
prefers a unique candidate with Power or Thermal, and throws if still ambiguous.
`$client->getAllChassis()` includes every advertised enclosure. For a specific node,
`$system->getAllChassis()` follows only that system's links.
On shared chassis, multiple BMCs can report the same physical supply. Match each
supply against inventory and count its input only once.

## Disk monitoring

```php
$drives = $client->getDrives();
foreach ($drives as $drive) {
    printf("%s %s %s\n", $drive->uri, $drive->status->health?->value ?? '?', $drive->statusIndicator ?? '?');
    $temperature = $drive->supermicro?->temperature;
}
foreach ($drives->errors as $uri => $code) {
    // Record incomplete coverage separately from hardware health.
}
```

`getDrives()` combines all chassis and system storage links and deduplicates
by URI. A 403 on Storage is retained in `errors` alongside readable drives. A bay number
can repeat in different enclosures. Check coverage against inventory. An empty collection
can also mean a powered-off system or missing permissions. Evaluate `failurePredicted`,
`statusIndicator` and `status->health` independently. Supermicro OEM measurements retain
the reported temperature and available error counters, including zero.

## HTTP requests per poll

Only methods starting with `get` on Client or a linked resource can initiate HTTP.
Reading properties, iterating a returned collection and using DTO helpers such as
`link()`, `value()` or `number()` are local. An absent link or embedded members can make a
get call cost zero requests. The client stores no response cache. When multiple
properties are needed, keep the returned object and read its properties locally.

The offline test uses one system with a linked main chassis, one disk enclosure,
two drives, link-only collections, no pagination and a 403 on Storage.
The following counts are incremental PSR-18 calls in the order shown.

| Call | GETs |
|---|---:|
| getSystem() | 3 |
| getChassis() | 4 |
| getPower() | 1 |
| getThermal() | 1 |
| getDrives() | 9 |
| Total | 18 |

Each extra page or unresolved member link can add a request. The number also depends
on permissions and the BMC's topology.

## Navigation

Properties hold the values read when the object was created. Only explicit method calls can perform HTTP requests.
Read a fresh object to refresh its properties. Resources retain their raw `data` and
`uri`. Avoid logging raw data, links, credentials, hardware identifiers and event messages.

| Object | Available reads |
|---|---|
| Client | getServiceRoot, getResource, getSystem, getSystems, getChassis, getAllChassis, getManagers, getDrives, getFirmwareInventory |
| ComputerSystem | getAllChassis, getManagers, getProcessors, getMemoryModules, getProcessorMetrics, getMemoryMetrics, getStorageControllers, getSimpleStorage, getNetworkInterfaces, getEthernetInterfaces, getBootOptions, getLogServices, getNodeManagers |
| Chassis | getSystems, getPower, getThermal, getSensors, getDrives, getNetworkAdapters, getPcieDevices, getPcieSlots, getLogServices |
| Manager | getSystems, getEthernetInterfaces, getLogServices |
| StorageController | getDrives, getVolumes |
| MemoryModule | getMetrics |
| NetworkAdapter | getPorts, getDeviceFunctions |
| PcieDevice | getFunctions |
| LogService | getEntries |

For vendor fields, use `$resource->value('Oem.Vendor.Field')` or the typed helpers
`text()`, `integer()`, `number()` and `flag()`. Use `$client->getResource($uri)`
for an individual advertised endpoint.

## Results and errors

Collections are iterable and countable. Inspect `items`, `advertised` (a final link
or list was present) and `errors` (HTTP code by URI, 0 for invalid links, parsing errors,
transport failures or pagination limits). One inaccessible branch can coexist with valid
items. Discovery follows up to 100 pages per collection and skips duplicate URIs within
one traversal. Each new read starts a separate traversal.

Single reads throw `AuthenticationException` for 401, `AccessDeniedException` for 403,
`ConnectionException` for network errors, and `RedfishException` for other failures.
Collection traversal propagates root failures, 401, 429 and connection failures.
It records individual 403 and 404 responses in `errors`.

`status` exposes nullable `State` and `Health` enums. Unrecognized values map to
`Unknown`. Their original strings remain in `rawState`, `rawHealth` and `rawHealthRollup`.
Missing values stay null. Power state follows the same convention with `PowerState::Unknown`
for either a missing or unrecognized value and a nullable `rawPowerState`.

## Development

Run `composer install`, `composer test`, `vendor/bin/phpstan analyse` and
`vendor/bin/phpcs --standard=PSR12 src tests`. The tests use a PSR-18 stub and local fixtures.

MIT License. See [LICENSE](LICENSE).
