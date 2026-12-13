<?php

declare(strict_types=1);

use Sunfox\RedfishClient\Dto\Power;
use Sunfox\RedfishClient\Enum\State;

require dirname(__DIR__) . '/vendor/autoload.php';

$check = static function (bool $ok, string $test): void {
    if (!$ok) {
        throw new RuntimeException($test);
    }
};

foreach (['I-A', 'I-B', 'II-A', 'II-B'] as $name) {
    $data = json_decode(file_get_contents(__DIR__ . "/fixtures/$name.json"), true, flags: JSON_THROW_ON_ERROR);
    $report = new Power($data['@odata.id'], $data);
    $reports[$name] = $report;
    $check(count($report->controls) === 1 && count($report->supplies) === 2, 'BigTwin counts');
    $control = $report->controls[0];
    $expected = $data['PowerControl'][0];
    $check($control->currentWatts === (float) $expected['PowerConsumedWatts'], 'Current watts');
    $check($control->averageWatts === (float) $expected['PowerMetrics']['AverageConsumedWatts'], 'Average watts');
    $check($control->minWatts === (float) $expected['PowerMetrics']['MinConsumedWatts'], 'Minimum watts');
    $check($control->maxWatts === (float) $expected['PowerMetrics']['MaxConsumedWatts'], 'Maximum watts');
    $check($control->intervalMinutes === 5.0 && count($control->relatedItems) === 2, 'Scope and interval');
}
$check($reports['I-A']->controls[0]->currentWatts === 161.0, 'First node');
$check($reports['I-B']->controls[0]->currentWatts === 154.0, 'Second node');
$check($reports['I-A']->supplies == $reports['I-B']->supplies, 'Two common power supplies');
$check($reports['I-A']->supplies[0]->inputWatts === 230.0, 'AC');
$check($reports['I-A']->supplies[0]->outputWatts === 213.0, 'DC');
$check($reports['II-B']->controls[0]->currentWatts === 0.0, 'Zero power');
$check($reports['II-B']->supplies[0]->status->state === State::Absent, 'Standby');
$check($reports['II-B']->supplies[0]->inputWatts === null, 'No PSU reading');

// Synthetic standalone server and alternative ordering.
$system = ['MemberId' => 'system', 'PowerConsumedWatts' => 130];
$other = ['MemberId' => 'other', 'PowerConsumedWatts' => null];
foreach ([[$system], [$other, $system], [$system, $other]] as $entries) {
    $report = new Power('/test', ['PowerControl' => $entries]);
    $check(count($report->controls) === count($entries), 'All controls');
    foreach ($report->controls as $control) {
        $expected = $control->memberId === 'system' ? 130.0 : null;
        $check($control->currentWatts === $expected, 'Identity over array order');
        $check($control->relatedItems === [] && $control->intervalMinutes === null, 'Unknown scope');
    }
}
$check((new Power('/test', []))->controls === [], 'Unavailable measurement');
echo "Power report tests passed\n";
