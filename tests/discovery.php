<?php

declare(strict_types=1);

use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Sunfox\RedfishClient\Client;
use Sunfox\RedfishClient\Enum\Health;
use Sunfox\RedfishClient\Enum\State;
use Sunfox\RedfishClient\Exception\AccessDeniedException;
use Sunfox\RedfishClient\Exception\AuthenticationException;
use Sunfox\RedfishClient\Exception\RedfishException;

require dirname(__DIR__) . '/vendor/autoload.php';

$check = static function (bool $ok, string $test): void {
    if (!$ok) {
        throw new RuntimeException($test);
    }
};

$linkTo = static function (string $path): array {
    return ['@odata.id' => '/redfish/v1/' . $path];
};

$history = [];
$mockClient = static function (array $pages) use (&$history): Client {
    $history = [];
    $mock = new class ($pages, $history) implements ClientInterface {
        public function __construct(private array $pages, private array &$history)
        {
        }

        public function sendRequest(RequestInterface $request): ResponseInterface
        {
            $this->history[] = $request;
            if ($this->pages === []) {
                throw new LogicException('Unexpected request');
            }
            $page = array_shift($this->pages);
            return is_int($page)
                ? new Response($page)
                : new Response(200, [], json_encode($page, JSON_THROW_ON_ERROR));
        }
    };
    return new Client('https://bmc.invalid', 'test', 'test', $mock, new HttpFactory());
};

$root = ['Chassis' => $linkTo('Frames'), 'Systems' => $linkTo('Nodes')];
$bay = $linkTo('Frames/A/Drives/Bay.0');
$drive = [
    'Model' => 'UNKNOWN',
    'Status' => ['Health' => 'Critical', 'State' => 'Disabled'],
    'FailurePredicted' => false,
    'StatusIndicator' => 'Fail',
    'Oem' => ['Supermicro' => ['Temperature' => 0, 'MediaErrCount' => 0]],
];
$client = $mockClient([
    $root,
    ['Members' => [$linkTo('Frames/A')], 'Members@odata.nextLink' => '?page=2'],
    ['Id' => 'A', 'Links' => ['Drives' => [$bay, $bay]]],
    ['Members' => [$linkTo('Frames/B')]],
    ['Id' => 'B', 'Links' => ['Drives' => [$linkTo('Frames/B/Drives/Bay.0'), $linkTo('Missing')]]],
    $drive,
    ['Status' => ['Health' => 'OK'], 'Oem' => ['Supermicro' => ['Temperature' => 195]]],
    404,
    ['Members' => [$linkTo('Nodes/node-A')]],
    ['Id' => 'node-A', 'Storage' => $linkTo('Restricted')],
    403,
]);
$result = $client->getDrives();
$check($result->advertised && count($result) === 2, 'Deduplicate URI, keep same bay in two enclosures');
[$a, $b] = $result->items;
$check($a->status->health === Health::Critical && $a->status->state === State::Disabled, 'Drive status');
$check($a->statusIndicator === 'Fail', 'Status indicator');
$check($a->failurePredicted === false && $b->failurePredicted === null, 'False and missing');
$check($a->supermicro->mediaErrCount === 0 && $b->supermicro->mediaErrCount === null, 'No invented counters');
$check($a->supermicro->temperature === 0.0 && $b->supermicro->temperature === 195.0, 'Preserve suspect sensor values');
$check($result->errors === ['/redfish/v1/Missing' => 404, '/redfish/v1/Restricted' => 403], 'Partial result');
$check(count($history) === 11 && $history[3]->getUri()->getQuery() === 'page=2', 'Follow nextLink');
foreach ($history as $tx) {
    $check($tx->getMethod() === 'GET' && $tx->getUri()->getHost() === 'bmc.invalid', 'Local GET');
}

$client = $mockClient([
    ['Systems' => $linkTo('Systems')],
    ['Members' => [['Id' => 'A', 'Storage' => $linkTo('Storage')]]],
    ['Members' => [['Id' => 'controller', 'Drives' => [$bay]]]],
    $drive,
]);
$check(count($client->getDrives()) === 1, 'Storage only');
$client = $mockClient([['Id' => 'Root'], ['Systems' => $linkTo('Systems')], ['Members' => []]]);
$check(!$client->getSystems()->advertised, 'Missing link');
$check($client->getSystems()->advertised, 'Empty collection');
$client = $mockClient([
    $root,
    ['Members' => [['Id' => 'A', 'LogServices' => $linkTo('Logs')]]],
    ['Members' => [['Id' => 'Log1', 'Entries' => $linkTo('Log')]]],
    ['Members' => [['Id' => '1', 'Message' => 'test']], 'Members@odata.nextLink' => '/redfish/v1/Log'],
]);
$entries = $client->getSystem()->getLogServices()->items[0]->getEntries();
$check(count($entries) === 1 && $entries->items[0]->severity === null && $entries->errors !== [], 'Inline log, cycle');

$client = $mockClient([
    $root,
    ['Members' => [['Id' => 'C', 'Power' => $linkTo('Watts'), 'Thermal' => $linkTo('Cooling')]]],
    ['PowerSupplies' => [['LastPowerOutputWatts' => 68, 'Status' => ['Health' => 'OK']]],
        'Voltages' => [['ReadingVolts' => 12]], 'Redundancy' => [['Status' => ['Health' => 'OK']]]],
    ['Fans' => [['Status' => ['State' => 'Absent'], 'Reading' => 0]], 'Temperatures' => [['ReadingCelsius' => 23]]],
]);
$frame = $client->getAllChassis()->items[0];
$power = $frame->getPower();
$psu = $power->supplies[0];
$check($psu->inputWatts === null && $psu->outputWatts === null && $psu->lastPowerOutputWatts === 68.0, 'X10 PSU');
$check($power->voltages[0]->reading === 12.0, 'Voltage');
$check($power->redundancy[0]->status->health === Health::OK, 'Redundancy');
$thermal = $frame->getThermal();
$check($thermal->fans[0]->status->state === State::Absent && $thermal->fans[0]->reading === 0.0, 'Absent fan');
$check($thermal->temperatures[0]->reading === 23.0, 'Temperature');

$client = $mockClient([401, 302]);
foreach (['https://external.invalid/redfish/v1/x', '/redfish/v1/../x', '/redfish/v1/%2e%2e/x'] as $bad) {
    try {
        $client->getResource($bad);
        throw new RuntimeException('Unexpected URI accepted');
    } catch (RedfishException) {
        $check($history === [], 'Rejected before HTTP');
    }
}
try {
    $client->getSystems();
    throw new RuntimeException('Missing authentication error');
} catch (AuthenticationException $e) {
    $check($e->getCode() === 401, '401');
}
try {
    $client->getServiceRoot();
    throw new RuntimeException('Unexpected redirect');
} catch (RedfishException $e) {
    $check($e->getCode() === 302 && count($history) === 2, 'No redirect');
}

$client = $mockClient([
    $root,
    ['Members' => [$linkTo('Frames/C')]],
    ['Id' => 'C', 'Links' => ['Drives' => [$bay]], 'PhysicalSecurity' => ['IntrusionSensor' => 'Normal']],
    $drive,
    ['Members' => [['Id' => 'N', 'Storage' => $linkTo('Storage')]]],
    403,
]);
$drives = $client->getDrives();
$check(count($drives) === 1 && count($history) === 6, 'Metrics account');
$check($drives->errors === ['/redfish/v1/Storage' => 403], 'Includes the denied branch');
$check($history[0]->getUri()->getPath() === '/redfish/v1/', 'Service root path');
$client = $mockClient([
    $root,
    ['Members' => [$linkTo('Nodes/B')]],
    ['Id' => 'B', 'Status' => ['Health' => 'OK'], 'Processors' => $linkTo('CPU'), 'Memory' => $linkTo('RAM')],
    ['Members' => [$linkTo('CPU/X')]],
    ['Id' => 'X', 'TotalCores' => 16],
    ['Members' => [['Id' => 'Y', 'CapacityMiB' => 32768, 'Metrics' => $linkTo('ECC')]]],
    ['HealthData' => ['AlarmTrips' => ['CorrectableECCError' => false]]],
]);
$system = $client->getSystem();
$check($system->id === 'B' && $system->status->health === Health::OK, 'Non-numeric system');
$check($system->getProcessors()->items[0]->totalCores === 16, 'CPU');
$dimm = $system->getMemoryModules()->items[0];
$check($dimm->capacityMiB === 32768, 'DIMM');
$metrics = $dimm->getMetrics()->items[0];
$check($metrics->flag('HealthData.AlarmTrips.CorrectableECCError') === false, 'ECC');

$manager = $linkTo('Managers/local');
$root['Links'] = ['ManagerProvidingService' => $manager];
$nodes = ['Members' => [
    ['Id' => '7', 'Links' => ['ManagedBy' => [$linkTo('Managers/other')]]],
    [
        'Id' => '3',
        'Links' => ['ManagedBy' => [$manager]],
        'PowerState' => 'On',
        'Status' => ['Health' => 'NewValue', 'HealthRollup' => 'Warning'],
    ],
]];
$client = $mockClient([$root, $nodes, $root, $nodes, $root, $nodes]);
$local = $client->getSystem();
$check($local->id === '3' && $local->powerState->isOn(), 'Local manager wins over order');
$check($local->status->health === Health::Unknown && $local->status->rawHealth === 'NewValue', 'Future enum');
$check($local->status->healthRollup === Health::Warning && $local->status->state === null, 'Rollup and null');
$check(count($history) === 2, 'Properties do not issue HTTP requests');
$check($history[0]->getHeaderLine('Authorization') === 'Basic ' . base64_encode('test:test'), 'HTTP auth');
$check($client->getSystem(7)->id === '7', 'Numeric ID, independent of order');
try {
    $client->getSystem(2);
    throw new RuntimeException('Missing node silently substituted');
} catch (RedfishException $e) {
    $check($e->getCode() === 404, 'Unknown system');
}
$client = $mockClient([['Systems' => $linkTo('Nodes')], $nodes, 403]);
$check($client->getSystem()->id === '7', 'Stable fallback without manager link');
try {
    $client->getServiceRoot();
    throw new RuntimeException('Missing permission error');
} catch (AccessDeniedException $e) {
    $check($e->getCode() === 403, 'Forbidden is distinct from authentication');
}

$members = ['Members' => [
    $linkTo('Nodes/left') + ['Id' => '42'],
    $linkTo('Nodes/right') + ['Id' => '8'],
]];
$client = $mockClient([$root, $members, ['Links' => ['ManagerForServers' => [$linkTo('Nodes/right')]]]]);
$check($client->getSystem()->id === '8', 'Reverse manager link');
$client = $mockClient([$root, $members, 403]);
$check($client->getSystem()->id === '42', 'Manager access optional');
$client = $mockClient([$root, ['Members' => []]]);
try {
    $client->getSystem();
    throw new RuntimeException('Unexpected system for empty collection');
} catch (RedfishException $e) {
    $check($e->getCode() === 404, 'No system');
}
$client = $mockClient([
    $root,
    ['Members' => [['Id' => 'n', 'Storage' => $linkTo('Storage')]]],
    ['Members' => [['Id' => 'RAID', 'Drives' => [$bay]]]],
    $drive,
]);
$controller = $client->getSystem()->getStorageControllers()->items[0];
$check($controller->getDrives()->items[0]->status->health === Health::Critical, 'Controller navigation');

// Explicit main frame selection, regardless of the ordering of storage enclosures.
$frameLink = $linkTo('Frames/main');
$storageLink = $linkTo('Frames/backplane');
$frameData = ['Id' => 'main', 'ChassisType' => 'RackMount', 'Power' => $linkTo('P'), 'Thermal' => $linkTo('T')];
$storageData = ['Id' => 'backplane', 'ChassisType' => 'Enclosure', 'Links' => ['Drives' => [$bay, $linkTo('Disk2')]]];
$collection = ['Members' => [$storageLink, $frameLink]];
$client = $mockClient([['Chassis' => $linkTo('Frames')], $collection, $storageData, $frameData]);
$check($client->getChassis()->id === 'main', 'Main frame is not the first enclosure');
$client = $mockClient([['Chassis' => $linkTo('Frames')], ['Members' => [$storageLink]], $storageData]);
try {
    $client->getChassis();
    throw new RuntimeException('An enclosure was used as the main chassis');
} catch (RedfishException $e) {
    $check($e->getCode() === 404, 'Only enclosure');
}
$client = $mockClient([['Chassis' => $linkTo('Frames')], ['Members' => [['Id' => 'a'], ['Id' => 'b']]]]);
try {
    $client->getChassis();
    throw new RuntimeException('Ambiguous chassis selected');
} catch (RedfishException $e) {
    $check(str_contains($e->getMessage(), 'Ambiguous'), 'Ambiguous chassis');
}

// A system, a main frame and a backplane with two drives. Both discovery paths are exercised.
$sys = [
    $root,
    ['Members' => [$linkTo('Nodes/B')]],
    ['Id' => 'B', 'PowerState' => 'On', 'Storage' => $linkTo('Storage'), 'Links' => ['Chassis' => [$frameLink]]],
];
$readings = [['PowerControl' => [['PowerConsumedWatts' => 130]]], ['Fans' => []]];
$client = $mockClient([
    ...$sys, ...$sys, $frameData, ...$readings,
    $root, $collection, $storageData, $frameData, $drive, $drive, $sys[1], $sys[2], 403,
]);
$node = $client->getSystem();
$check($node->powerState->isOn() && count($history) === 3, 'System request budget');
$frame = $client->getChassis();
$check($frame->id === 'main' && count($history) === 7, 'System-linked chassis');
$watts = $frame->getPower()->controls[0]->currentWatts;
$thermal = $frame->getThermal();
$check($watts === 130.0 && $thermal->fans === [] && count($history) === 9, 'Power and thermal');
$drives = $client->getDrives();
$check(count($drives) === 2 && count($history) === 18, 'Drive request budget');
$check($drives->errors === ['/redfish/v1/Storage' => 403], 'Partial disk inventory');

$client = $mockClient([
    ...$sys, $frameData, $readings[0],
    ['PowerControl' => [['PowerConsumedWatts' => 190]]],
]);
$frame = $client->getChassis();
$first = $frame->getPower();
$second = $frame->getPower();
$check($first->controls[0]->currentWatts === 130.0, 'Previous reading remains unchanged');
$check($second->controls[0]->currentWatts === 190.0 && count($history) === 6, 'Each call reads fresh data');
$client = $mockClient([403, ['Id' => 'ok']]);
try {
    $client->getResource('/redfish/v1/Retry');
    throw new RuntimeException('Expected permission error');
} catch (AccessDeniedException) {
    $check($client->getResource('/redfish/v1/Retry')->id === 'ok', 'Failed reads are not cached');
}

echo "Discovery tests passed\n";
