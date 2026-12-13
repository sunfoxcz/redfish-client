<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Http;

use Sunfox\RedfishClient\Collection\Collection;
use Sunfox\RedfishClient\Dto\Resource;
use Sunfox\RedfishClient\Exception\ConnectionException;
use Sunfox\RedfishClient\Exception\RedfishException;
use Sunfox\RedfishClient\Resource\LinkedResource;

/** @internal A single traversal. Never retain sensor readings between calls. */
final class Discovery
{
    /** @var array<string, true> */
    private array $visited = [];

    /** @var array<string, int> */
    private array $errors = [];

    private bool $advertised = false;

    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * @template T of Resource
     * @param class-string<T> $type
     * @param list<non-empty-list<string|non-empty-list<string>>> $routes
     * @return Collection<T>
     */
    public function collect(string $type, array $routes, ?Resource $from = null): Collection
    {
        $from ??= $this->transport->get('/redfish/v1/');
        $items = [];
        foreach ($routes as $route) {
            $parents = [$from];
            foreach ($route as $index => $step) {
                $next = [];
                foreach ($parents as $parent) {
                    foreach ((array) $step as $key) {
                        $links = $parent->value($key);
                        if (!is_array($links)) {
                            continue;
                        }
                        if ($index === array_key_last($route)) {
                            $this->advertised = true;
                        }
                        foreach (array_is_list($links) ? $links : [$links] as $i => $link) {
                            $fallback = $parent->uri . '#/' . $key . '/' . $i;
                            foreach ($this->expand($link, $fallback) as $child) {
                                $next[$child->uri] = $child;
                            }
                        }
                    }
                }
                $parents = array_values($next);
            }
            foreach ($parents as $resource) {
                $items[$resource->uri] = is_a($type, LinkedResource::class, true)
                    ? $this->bind($type, $resource)
                    : new $type($resource->uri, $resource->data);
            }
        }

        return new Collection(array_values($items), $this->errors, $this->advertised);
    }

    /**
     * @template L of LinkedResource
     * @param class-string<L> $type
     * @return L
     */
    private function bind(string $type, Resource $resource): LinkedResource
    {
        return new $type($resource, $this->transport);
    }

    private function read(string $uri): ?Resource
    {
        try {
            $uri = $this->transport->localPath($uri);
        } catch (RedfishException) {
            $this->errors[$uri] = 0;
            return null;
        }
        if (isset($this->visited[$uri])) {
            return null;
        }
        $this->visited[$uri] = true;
        try {
            return $this->transport->get($uri);
        } catch (RedfishException $e) {
            if ($e instanceof ConnectionException || in_array($e->getCode(), [401, 429], true)) {
                throw $e;
            }
            $this->errors[$uri] = $e->getCode();
            return null;
        }
    }

    /** @return iterable<Resource> */
    private function expand(mixed $link, string $fallback): iterable
    {
        if (!is_array($link) || $link === []) {
            $this->errors[$fallback] = 0;
            return;
        }
        $uri = $link['@odata.id'] ?? null;
        // Log entries and expanded collection members can already contain the complete object.
        $inline = isset($link['Id']) || isset($link['MemberId']) || isset($link['Members']);
        if ($inline) {
            $page = new Resource(is_string($uri) ? $uri : $fallback, $link);
        } elseif (is_string($uri)) {
            $page = $this->read($uri);
        } else {
            $this->errors[$fallback] = 0;
            return;
        }
        $visited = [];
        while ($page !== null) {
            $members = $page->value('Members');
            if (!is_array($members)) {
                yield $page;
                return;
            }
            $visited[$page->uri] = true;
            foreach ($members as $i => $member) {
                $key = $page->uri . '#/Members/' . $i;
                if (!is_array($member)) {
                    $this->errors[$key] = 0;
                    continue;
                }
                $id = $member['@odata.id'] ?? null;
                if (isset($member['Id']) || isset($member['MemberId'])) {
                    yield new Resource(is_string($id) ? $id : $key, $member);
                } elseif (is_string($id)) {
                    $child = $this->read($id);
                    if ($child !== null) {
                        yield $child;
                    }
                } else {
                    $this->errors[$key] = 0;
                }
            }
            $next = $page->data['Members@odata.nextLink'] ?? $page->data['@odata.nextLink'] ?? null;
            if (!is_string($next) || $next === '') {
                return;
            }
            if (str_starts_with($next, '?')) {
                $next = explode('?', $page->uri)[0] . $next;
            }
            if (isset($visited[$next]) || count($visited) >= 100) {
                $this->errors[$next] = 0;
                return;
            }
            $page = $this->read($next);
        }
    }
}
