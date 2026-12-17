<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Console;

use Composer\InstalledVersions;
use Nette\CommandLine\Ansi;
use Nette\CommandLine\Attributes as Cli;
use Nette\CommandLine\Command;
use Nette\CommandLine\Console;
use Nette\CommandLine\Runner;
use Sunfox\RedfishClient\Client;
use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Resource;

/** @internal */
final readonly class Application
{
    public function __construct(
        private Console $out = new Console(),
        private Console $err = new Console(STDERR),
        private ?Client $client = null,
    ) {
    }

    /** @param list<string>|null $argv */
    public function run(?array $argv = null): int
    {
        $program = new Command('redfish-client', commandRequired: true);
        $program->addSection('Commands')->addCommandsFrom($this);
        $program->addSection('Examples')->addText(<<<'HELP'
              redfish-client systems
              redfish-client power
              redfish-client get /redfish/v1/Systems
            HELP);
        $program->addSection('Connection')->addText(<<<'HELP'
              Set REDFISH_URL (https://bmc.example.org), REDFISH_USERNAME and
              REDFISH_PASSWORD in your shell or in .env in the current directory.
            HELP);

        $runner = new Runner(
            $program,
            title: static fn (Console $out) => $out->color('aqua', 'Redfish Client'),
            version: InstalledVersions::getPrettyVersion('sunfoxcz/redfish-client'),
            colorFlag: true,
            helpWhenEmpty: true,
            errorExitCode: 1,
            out: $this->out,
            err: $this->err,
        );

        return $runner->run($argv);
    }

    #[Cli\Command('Show a Redfish resource as JSON, defaulting to the service root')]
    public function get(
        #[Cli\Argument('Resource under /redfish/v1/ on the configured BMC', name: 'URI')]
        string $uri = '/redfish/v1/',
    ): void {
        $resource = $this->client()->getResource($uri);
        $this->out->writeLine(json_encode(
            (object) $resource->data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    }

    #[Cli\Command('List systems with power state, health, CPU count and memory')]
    public function systems(): int
    {
        $systems = $this->client()->getSystems();
        $rows = [];
        foreach ($systems as $system) {
            $rows[] = [
                $system->id, $system->rawPowerState, $system->status->rawHealth,
                $system->processorCount, $system->totalMemoryGiB, $system->model ?? $system->name,
            ];
        }
        return $this->inventory($systems, ['ID', 'Power', 'Health', 'CPUs', 'RAM (GiB)', 'Model'], $rows);
    }

    #[Cli\Command('List all chassis and enclosures')]
    public function chassis(): int
    {
        $frames = $this->client()->getAllChassis();
        $rows = [];
        foreach ($frames as $frame) {
            $rows[] = [$frame->id, $frame->chassisType, $frame->status->rawHealth, $frame->model ?? $frame->name];
        }
        return $this->inventory($frames, ['ID', 'Type', 'Health', 'Model'], $rows);
    }

    #[Cli\Command('List management controllers and firmware versions')]
    public function managers(): int
    {
        $managers = $this->client()->getManagers();
        $rows = [];
        foreach ($managers as $manager) {
            $rows[] = [$manager->id, $manager->firmwareVersion, $manager->status->rawHealth, $manager->name];
        }
        return $this->inventory($managers, ['ID', 'Firmware', 'Health', 'Name'], $rows);
    }

    #[Cli\Command('List drives and failure indicators across chassis and storage controllers')]
    public function drives(): int
    {
        $drives = $this->client()->getDrives();
        $rows = [];
        foreach ($drives as $drive) {
            $rows[] = [
                $drive->id, $drive->status->rawHealth, $drive->statusIndicator,
                $drive->failurePredicted, $drive->model ?? $drive->name,
            ];
        }
        return $this->inventory($drives, ['ID', 'Health', 'Indicator', 'Failure predicted', 'Model'], $rows);
    }

    #[Cli\Command('Show power consumption and supplies for the main chassis')]
    public function power(): void
    {
        $power = $this->client()->getChassis()->getPower();
        $rows = [];
        foreach ($power->controls as $control) {
            $rows[] = [
                $control->name ?? $control->id, $control->currentWatts, $control->minWatts,
                $control->averageWatts, $control->maxWatts, $control->intervalMinutes,
            ];
        }
        $this->table(['Control', 'Now (W)', 'Min (W)', 'Avg (W)', 'Max (W)', 'Interval (min)'], $rows);

        $rows = [];
        foreach ($power->supplies as $supply) {
            $rows[] = [
                $supply->name ?? $supply->id, $supply->status->rawHealth, $supply->inputWatts,
                $supply->outputWatts, $supply->lastPowerOutputWatts,
            ];
        }
        $this->out->writeLine();
        $this->table(['Supply', 'Health', 'Input (W)', 'Output (W)', 'Last output (W)'], $rows);
    }

    #[Cli\Command('Show temperatures and fans for the main chassis')]
    public function thermal(): void
    {
        $thermal = $this->client()->getChassis()->getThermal();
        $rows = [];
        foreach ([...$thermal->temperatures, ...$thermal->fans] as $sensor) {
            $rows[] = [
                $sensor->name ?? $sensor->id, $sensor->reading, $sensor->readingUnits,
                $sensor->status->rawState, $sensor->status->rawHealth,
            ];
        }
        $this->table(['Sensor', 'Reading', 'Unit', 'State', 'Health'], $rows);
    }

    private function client(): Client
    {
        return $this->client ?? ClientFactory::fromEnvironment();
    }

    /**
     * @param Collection<covariant Resource> $collection
     * @param list<string> $headers
     * @param list<list<scalar|null>> $rows
     */
    private function inventory(Collection $collection, array $headers, array $rows): int
    {
        if ($rows !== [] || $collection->advertised) {
            $this->table($headers, $rows);
        }
        if ($collection->errors !== []) {
            foreach (array_count_values($collection->errors) as $code => $count) {
                $reason = $code === 0 ? 'invalid link or response' : "HTTP $code";
                $this->err->writeLine("Incomplete inventory. Unreadable resources ($reason)  $count", 'yellow');
            }
            return 1;
        }
        if (!$collection->advertised) {
            $this->err->writeLine('The service did not advertise this collection.', 'yellow');
            return 1;
        }
        return 0;
    }

    /**
     * @param list<string> $headers
     * @param list<list<scalar|null>> $rows
     */
    private function table(array $headers, array $rows): void
    {
        $widths = array_map(Ansi::measure(...), $headers);
        $lines = [$headers];
        foreach ($rows as $row) {
            $line = [];
            foreach ($row as $i => $value) {
                $text = match ($value) {
                    null => '-',
                    true => 'yes',
                    false => 'no',
                    default => (string) preg_replace('/\p{Cc}+/u', ' ', (string) $value),
                };
                $line[] = $text;
                $widths[$i] = max($widths[$i], Ansi::measure($text));
            }
            $lines[] = $line;
        }

        foreach ($lines as $index => $line) {
            $cells = array_map(Ansi::pad(...), $line, $widths);
            $this->out->writeLine(rtrim(implode('  ', $cells)), $index === 0 ? 'aqua' : null);
        }
        if ($rows === []) {
            $this->out->writeLine('No items.');
        }
    }
}
