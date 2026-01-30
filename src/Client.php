<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use Sunfox\RedfishClient\Dto\PowerConsumption;
use Sunfox\RedfishClient\Enum\PowerState;
use Sunfox\RedfishClient\Dto\SystemInfo;
use Sunfox\RedfishClient\Exception\AuthenticationException;
use Sunfox\RedfishClient\Exception\ConnectionException;
use Sunfox\RedfishClient\Exception\RedfishException;

class Client
{
    private GuzzleClient $httpClient;

    public function __construct(
        string $baseUrl,
        string $username,
        string $password,
        float $timeout = 3.0,
        bool $verifySsl = false,
    ) {
        $this->httpClient = new GuzzleClient([
            'base_uri' => rtrim($baseUrl, '/') . '/redfish/v1/',
            'timeout' => $timeout,
            'verify' => $verifySsl,
            'auth' => [$username, $password],
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
        ]);
    }

    /**
     * @throws RedfishException
     */
    public function getPowerState(): PowerState
    {
        $data = $this->request('Systems/1');

        $powerState = $data['PowerState'] ?? 'Unknown';

        return PowerState::fromString(is_string($powerState) ? $powerState : 'Unknown');
    }

    /**
     * @throws RedfishException
     */
    public function getPowerConsumption(): PowerConsumption
    {
        $data = $this->request('Chassis/1/Power');

        return PowerConsumption::fromArray($data);
    }

    /**
     * @throws RedfishException
     */
    public function getSystemInfo(): SystemInfo
    {
        $data = $this->request('Systems/1');

        return SystemInfo::fromArray($data);
    }

    public function isReachable(): bool
    {
        try {
            $this->request('Systems/1');
            return true;
        } catch (RedfishException) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     * @throws RedfishException
     */
    private function request(string $endpoint): array
    {
        try {
            $response = $this->httpClient->get($endpoint);
            $statusCode = $response->getStatusCode();

            if ($statusCode === 401 || $statusCode === 403) {
                throw new AuthenticationException('Authentication failed');
            }

            if ($statusCode !== 200) {
                throw new RedfishException("Unexpected status code: {$statusCode}");
            }

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            if (!is_array($data)) {
                throw new RedfishException('Invalid JSON response');
            }

            /** @var array<string, mixed> $data */
            return $data;
        } catch (ConnectException $e) {
            throw new ConnectionException('Failed to connect to Redfish API: ' . $e->getMessage(), 0, $e);
        } catch (GuzzleException $e) {
            if ($e->getCode() === 401 || $e->getCode() === 403) {
                throw new AuthenticationException('Authentication failed', 0, $e);
            }
            throw new RedfishException('Redfish API error: ' . $e->getMessage(), 0, $e);
        }
    }
}
