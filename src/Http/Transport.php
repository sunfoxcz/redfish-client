<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Exception\AccessDeniedException;
use Sunfox\RedfishClient\Exception\AuthenticationException;
use Sunfox\RedfishClient\Exception\ConnectionException;
use Sunfox\RedfishClient\Exception\RedfishException;

/** @internal */
final readonly class Transport
{
    private string $origin;
    private string $authorization;

    public function __construct(
        string $baseUrl,
        string $username,
        #[\SensitiveParameter] string $password,
        private ClientInterface $httpClient,
        private RequestFactoryInterface $requestFactory,
    ) {
        $base = $requestFactory->createRequest('GET', $baseUrl)->getUri();
        if (
            !in_array($base->getScheme(), ['http', 'https'], true) || $base->getHost() === ''
            || $base->getUserInfo() !== '' || trim($base->getPath(), '/') !== ''
            || $base->getFragment() !== '' || $base->getQuery() !== ''
        ) {
            throw new \InvalidArgumentException('Expected an HTTP(S) origin without a path or credentials.');
        }
        $this->origin = $base->getScheme() . '://' . $base->getAuthority();
        $this->authorization = 'Basic ' . base64_encode($username . ':' . $password);
    }

    /** @return array{origin: string} */
    public function __debugInfo(): array
    {
        return ['origin' => $this->origin];
    }

    public function localPath(string $link): string
    {
        if (str_starts_with($link, $this->origin . '/')) {
            $link = substr($link, strlen($this->origin));
        }
        $path = explode('?', $link, 2)[0];
        if (
            !str_starts_with($path, '/redfish/v1/')
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)|%(?:2f|5c|25|2e)~i', $path)
            || str_contains($link, '\\') || preg_match('/[#\x00-\x20]/', $link)
        ) {
            throw new RedfishException('Invalid Redfish URI');
        }
        return $link;
    }

    public function get(string $link): Resource
    {
        $uri = $this->localPath($link);
        try {
            $request = $this->requestFactory->createRequest('GET', $this->origin . $uri)
                ->withHeader('Accept', 'application/json')
                ->withHeader('Authorization', $this->authorization);
            $response = $this->httpClient->sendRequest($request);
        } catch (NetworkExceptionInterface $e) {
            throw new ConnectionException('Failed to connect to Redfish API', 0, $e);
        } catch (ClientExceptionInterface | \InvalidArgumentException $e) {
            throw new RedfishException('Redfish transport error', 0, $e);
        }

        $code = $response->getStatusCode();
        match ($code) {
            200 => null,
            401 => throw new AuthenticationException('Authentication failed', $code),
            403 => throw new AccessDeniedException('Redfish access denied', $code),
            default => throw new RedfishException("Unexpected HTTP status code {$code}", $code),
        };
        $body = (string) $response->getBody();
        $data = json_decode($body, true, flags: JSON_BIGINT_AS_STRING);
        if (!is_array($data) || !str_starts_with(ltrim($body), '{')) {
            throw new RedfishException('Invalid JSON response');
        }
        return new Resource($uri, $data);
    }
}
