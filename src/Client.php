<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Drive;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Exception\AccessDeniedException;
use Sunfox\RedfishClient\Exception\RedfishException;
use Sunfox\RedfishClient\Http\Discovery;
use Sunfox\RedfishClient\Http\Transport;
use Sunfox\RedfishClient\Resource\Chassis;
use Sunfox\RedfishClient\Resource\ComputerSystem;
use Sunfox\RedfishClient\Resource\Manager;

final readonly class Client
{
    private Transport $transport;

    public function __construct(
        string $baseUrl,
        string $username,
        #[\SensitiveParameter] string $password,
        ClientInterface $httpClient,
        RequestFactoryInterface $requestFactory,
    ) {
        $this->transport = new Transport($baseUrl, $username, $password, $httpClient, $requestFactory);
    }

    public function getServiceRoot(): Resource
    {
        return $this->getResource('/redfish/v1/');
    }

    public function getResource(string $uri): Resource
    {
        return $this->transport->get($uri);
    }

    /** @return Collection<ComputerSystem> */
    public function getSystems(): Collection
    {
        return (new Discovery($this->transport))->collect(ComputerSystem::class, [['Systems']]);
    }

    /** Numeric Redfish Id, independent of collection order. */
    public function getSystem(?int $id = null): ComputerSystem
    {
        return $this->selectSystem($this->getServiceRoot(), $id);
    }

    private function selectSystem(Resource $root, ?int $id = null): ComputerSystem
    {
        $systems = (new Discovery($this->transport))->collect(ComputerSystem::class, [['Systems']], $root);
        if ($id !== null) {
            foreach ($systems as $system) {
                if ($system->id === (string) $id) {
                    return $system;
                }
            }
        } elseif (count($systems) > 0) {
            $manager = $root->link('Links.ManagerProvidingService');
            if ($manager !== null && count($systems) > 1) {
                $local = $this->managedSystem($manager, $systems);
                if ($local !== null) {
                    return $local;
                }
            }
            return $systems->items[0];
        }

        if (in_array(403, $systems->errors, true)) {
            throw new AccessDeniedException('Cannot read the requested system', 403);
        }
        throw new RedfishException('System unavailable', array_values($systems->errors)[0] ?? 404);
    }

    /** @param Collection<ComputerSystem> $systems */
    private function managedSystem(string $manager, Collection $systems): ?ComputerSystem
    {
        $local = $this->transport->localPath($manager);
        foreach ($systems as $system) {
            foreach ($system->links('Links.ManagedBy') as $owner) {
                if ($this->transport->localPath($owner) === $local) {
                    return $system;
                }
            }
        }

        // Some BMCs expose the association only in the reverse direction.
        try {
            $links = $this->getResource($local)->links('Links.ManagerForServers');
        } catch (RedfishException $e) {
            if (in_array($e->getCode(), [403, 404], true)) {
                return null;
            }
            throw $e;
        }
        foreach ($links as $link) {
            $uri = $this->transport->localPath($link);
            foreach ($systems as $system) {
                if ($system->uri === $uri) {
                    return $system;
                }
            }
        }
        return null;
    }

    public function getChassis(): Chassis
    {
        $root = $this->getServiceRoot();
        if ($root->value('Systems') !== null) {
            try {
                $system = $this->selectSystem($root);
            } catch (RedfishException $e) {
                if (!in_array($e->getCode(), [403, 404], true)) {
                    throw $e;
                }
                $system = null;
            }
            if ($system !== null && $system->value('Links.Chassis') !== null) {
                $linked = $system->getAllChassis();
                if ($linked->items !== [] || $linked->errors !== []) {
                    return $this->mainChassis($linked);
                }
            }
        }

        $all = (new Discovery($this->transport))->collect(Chassis::class, [['Chassis']], $root);
        return $this->mainChassis($all);
    }

    /** @param Collection<Chassis> $frames */
    private function mainChassis(Collection $frames): Chassis
    {
        $candidates = [];
        $instrumented = [];
        foreach ($frames as $frame) {
            if (in_array($frame->chassisType, ['Enclosure', 'StorageEnclosure'], true)) {
                continue;
            }
            $candidates[] = $frame;
            if ($frame->link('Power') !== null || $frame->link('Thermal') !== null) {
                $instrumented[] = $frame;
            }
        }
        if (count($instrumented) === 1) {
            return $instrumented[0];
        }
        if (count($candidates) === 1) {
            return $candidates[0];
        }
        if (count($candidates) > 1) {
            throw new RedfishException('Ambiguous main chassis. Inspect getAllChassis().');
        }
        if (in_array(403, $frames->errors, true)) {
            throw new AccessDeniedException('Cannot read the main chassis', 403);
        }
        throw new RedfishException('Main chassis unavailable', array_values($frames->errors)[0] ?? 404);
    }

    /** @return Collection<Chassis> */
    public function getAllChassis(): Collection
    {
        return (new Discovery($this->transport))->collect(Chassis::class, [['Chassis']]);
    }

    /** @return Collection<Manager> */
    public function getManagers(): Collection
    {
        return (new Discovery($this->transport))->collect(Manager::class, [['Managers']]);
    }

    /** @return Collection<Resource> */
    public function getFirmwareInventory(): Collection
    {
        return (new Discovery($this->transport))->collect(Resource::class, [['UpdateService', 'FirmwareInventory']]);
    }

    /** @return Collection<Drive> */
    public function getDrives(): Collection
    {
        return (new Discovery($this->transport))->collect(Drive::class, [
            ['Chassis', ['Links.Drives', 'Drives']],
            ['Systems', 'Storage', ['Drives', 'Links.Drives']],
        ]);
    }
}
