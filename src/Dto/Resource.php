<?php

declare(strict_types=1);

namespace Sunfox\RedfishClient\Dto;

/** One Redfish object. The original fields may contain private inventory data. */
readonly class Resource
{
    public ?string $id;
    public ?string $name;
    public Status $status;
    public ?string $model;
    public ?string $manufacturer;
    public ?string $serialNumber;
    public ?string $firmwareVersion;

    /** @param array<array-key, mixed> $data */
    public function __construct(public string $uri, public array $data)
    {
        $this->id = $this->text('Id') ?? $this->text('MemberId');
        $this->name = $this->text('Name');
        $this->status = new Status(
            $this->text('Status.State'),
            $this->text('Status.Health'),
            $this->text('Status.HealthRollup'),
        );
        $this->model = $this->text('Model');
        $this->manufacturer = $this->text('Manufacturer');
        $this->serialNumber = $this->text('SerialNumber');
        $this->firmwareVersion = $this->text('FirmwareVersion');
    }

    public function value(string $path): mixed
    {
        $value = $this->data;
        foreach (explode('.', $path) as $key) {
            $value = is_array($value) ? ($value[$key] ?? null) : null;
        }
        return $value;
    }

    public function text(string $path): ?string
    {
        $value = $this->value($path);
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function number(string $path): ?float
    {
        $value = $this->value($path);
        return is_numeric($value) ? (float) $value : null;
    }

    public function integer(string $path): ?int
    {
        $value = $this->value($path);
        return is_numeric($value) ? (int) $value : null;
    }

    public function flag(string $path): ?bool
    {
        $value = $this->value($path);
        return is_bool($value) ? $value : null;
    }

    public function link(string $path): ?string
    {
        $value = $this->value($path);
        $uri = is_array($value) ? ($value['@odata.id'] ?? null) : null;
        return is_string($uri) ? $uri : null;
    }

    /** @return list<string> */
    public function links(string $path): array
    {
        $entries = $this->value($path);
        $links = [];
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if (is_array($entry) && is_string($entry['@odata.id'] ?? null)) {
                    $links[] = $entry['@odata.id'];
                }
            }
        }
        return $links;
    }

    /**
     * @template T of Resource
     * @param class-string<T> $type
     * @return list<T>
     */
    protected function group(string $field, string $type): array
    {
        $entries = $this->value($field);
        $items = [];
        if (is_array($entries)) {
            foreach ($entries as $i => $entry) {
                if (is_array($entry)) {
                    $items[] = new $type($this->uri . '#/' . $field . '/' . $i, $entry);
                }
            }
        }
        return $items;
    }
}
