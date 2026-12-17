<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Console;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Psr7\HttpFactory;
use RuntimeException;
use Sunfox\RedfishClient\Client;
use Symfony\Component\Dotenv\Dotenv;

/** @internal */
final class ClientFactory
{
    public static function fromEnvironment(): Client
    {
        $url = getenv('REDFISH_URL');
        $username = getenv('REDFISH_USERNAME');
        $password = getenv('REDFISH_PASSWORD');
        if (($url === false || $username === false || $password === false) && is_file('.env')) {
            try {
                $contents = @file_get_contents('.env');
                if ($contents === false) {
                    throw new RuntimeException();
                }
                $values = new Dotenv()->parse($contents);
            } catch (\Throwable) {
                throw new RuntimeException('Cannot read .env. Check its permissions and syntax.');
            }

            $url = $url === false ? ($values['REDFISH_URL'] ?? false) : $url;
            $username = $username === false ? ($values['REDFISH_USERNAME'] ?? false) : $username;
            $password = $password === false ? ($values['REDFISH_PASSWORD'] ?? false) : $password;
        }

        if (
            !is_string($url) || $url === ''
            || !is_string($username) || $username === ''
            || !is_string($password) || $password === ''
        ) {
            throw new RuntimeException('Set REDFISH_URL, REDFISH_USERNAME and REDFISH_PASSWORD in your shell or .env.');
        }

        $http = new HttpClient(['allow_redirects' => false, 'connect_timeout' => 5, 'timeout' => 20]);
        try {
            if (!str_starts_with(strtolower($url), 'https://')) {
                throw new \InvalidArgumentException();
            }
            return new Client($url, $username, $password, $http, new HttpFactory());
        } catch (\InvalidArgumentException) {
            throw new RuntimeException('Set REDFISH_URL to an HTTPS origin such as https://bmc.example.org.');
        }
    }
}
