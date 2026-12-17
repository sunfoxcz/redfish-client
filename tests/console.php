<?php

declare(strict_types=1);

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Nette\CommandLine\ColorDepth;
use Nette\CommandLine\Console;
use Sunfox\RedfishClient\Client;
use Sunfox\RedfishClient\Console\Application;

require dirname(__DIR__) . '/vendor/autoload.php';

$check = static function (bool $ok, string $test): void {
    if (!$ok) {
        throw new RuntimeException($test);
    }
};

$runCli = static function (array $arguments, ?Client $client = null): array {
    $out = fopen('php://memory', 'w+');
    $err = fopen('php://memory', 'w+');
    $app = new Application(new Console($out, ColorDepth::None), new Console($err, ColorDepth::None), $client);
    $status = $app->run($arguments);
    return [$status, stream_get_contents($out, offset: 0), stream_get_contents($err, offset: 0)];
};

$mock = new MockHandler();
$http = new HttpClient(['handler' => $mock]);
$client = new Client('https://bmc.invalid', 'test', 'test', $http, new HttpFactory());

[$status, $help, $error] = $runCli([]);
$check($status === 0 && $error === '' && str_contains($help, 'REDFISH_URL'), 'Offline help');
$check($runCli(['--no-color', '--help'])[1] === $help, 'Explicit help');
$check($runCli(['--version'])[0] === 0, 'Offline version');
$check(str_contains($runCli(['get', '--help'])[1], 'URI'), 'Command help');
foreach ([['unknown'], ['systems', 'extra'], ['get', '--unknown']] as $arguments) {
    [$status, $text, $error] = $runCli($arguments);
    $check($status === 2 && $text === '' && str_contains($error, 'Usage:'), 'Invalid arguments');
}

$check($runCli(['get', 'https://other.invalid/redfish/v1/'], $client)[0] === 1, 'Reject foreign origin');
$check($mock->getLastRequest() === null, 'No request for foreign origin');

$root = [
    'Systems' => ['Members' => [['Id' => 'node-A', 'PowerState' => 'On', 'Model' => "Demo\e[31m\nServer"]]],
    'Managers' => ['Members' => [['Id' => 'BMC', 'FirmwareVersion' => '1.23']]],
    'Chassis' => ['Members' => [[
        'Id' => 'frame-A',
        'Power' => ['@odata.id' => '/redfish/v1/Watts'],
        'Thermal' => ['@odata.id' => '/redfish/v1/Cooling'],
        'Links' => ['Drives' => [
            ['Id' => 'bay-A', 'FailurePredicted' => false],
            ['@odata.id' => '/redfish/v1/Restricted'],
        ]],
    ]]],
];
$service = new Response(200, [], json_encode($root, JSON_THROW_ON_ERROR));
foreach (['/redfish/v1/', '/redfish/v1/Systems'] as $path) {
    $mock->append($service);
    [$status, $text, $error] = $runCli($path === '/redfish/v1/' ? ['get'] : ['get', $path], $client);
    $check($status === 0 && $error === '' && json_decode($text, true) === $root, 'JSON output');
    $check($mock->getLastRequest()->getUri()->getPath() === $path, 'Selected resource');
}

foreach (['systems' => 'node-A', 'managers' => '1.23', 'chassis' => 'frame-A'] as $command => $expected) {
    $mock->append($service);
    [$status, $text, $error] = $runCli([$command], $client);
    $check($status === 0 && $error === '' && str_contains($text, $expected), $command);
    $check(!str_contains($text, "\e") && substr_count($text, "\n") === 2, 'Safe table output');
}

$mock->append($service, new Response(403));
[$status, $text, $error] = $runCli(['drives'], $client);
$check($status === 1 && str_contains($error, '403'), 'Report partial inventory');
$check(str_contains($text, 'bay-A') && str_contains($text, 'no'), 'Keep readable drives and false values');

$mock->append(new Response(200, [], '{"Systems":{"Members":[]}}'), new Response(200, [], '{}'));
[$status, $text, $error] = $runCli(['systems'], $client);
$check($status === 0 && $error === '' && str_contains($text, 'No items.'), 'Empty collection');
[$status, $text, $error] = $runCli(['systems'], $client);
$check($status === 1 && $text === '' && str_contains($error, 'advertise'), 'Missing collection link');

$mock->append($service, new Response(200, [], file_get_contents(__DIR__ . '/fixtures/I-A.json')));
[$status, $text] = $runCli(['power'], $client);
$check($status === 0 && str_contains($text, '161') && str_contains($text, 'Power Supply Bay 1'), 'Power');
$check($mock->getLastRequest()->getUri()->getPath() === '/redfish/v1/Watts', 'Follow power link');

$mock->append($service, new Response(200, [], '{"Fans":[{"Name":"Fan","Reading":0,"ReadingUnits":"RPM"}]}'));
[$status, $text] = $runCli(['thermal'], $client);
$check($status === 0 && preg_match('/Fan +0 +RPM/', $text), 'Zero reading');

$mock->append(new Response(401, [], 'private response'));
[$status, $text, $error] = $runCli(['systems'], $client);
$check($status === 1 && $text === '' && str_contains($error, 'Authentication failed'), 'Authentication error');
$check(!str_contains($error, 'private response') && !str_contains($error, 'Stack trace'), 'Safe errors');

echo "Console tests passed\n";
