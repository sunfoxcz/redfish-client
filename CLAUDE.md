# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

PHP client library for IPMI/Redfish API communication. Requires PHP 8.4+ and uses Guzzle HTTP client.

## Commands

```bash
# Install dependencies
composer install

# Code style check (PSR-12)
vendor/bin/phpcs src/

# Fix code style issues
vendor/bin/phpcbf src/

# Static analysis (level max)
vendor/bin/phpstan analyse
```

## Architecture

The library follows a simple DTO-based architecture:

- **Client** (`src/Client.php`) - Main entry point. Wraps GuzzleHttp to make authenticated requests to Redfish API endpoints. All public methods return typed DTOs or enums.

- **DTOs** (`src/Dto/`) - Readonly data classes with `fromArray()` factory methods for parsing Redfish JSON responses:
  - `PowerConsumption` - Power usage metrics from `/Chassis/1/Power`
  - `SystemInfo` - Server hardware info from `/Systems/1`

- **Enums** (`src/Enum/`) - Typed enumerations:
  - `PowerState` - Server power states (On, Off, PoweringOn, PoweringOff, Unknown)

- **Exceptions** (`src/Exception/`) - Hierarchy: `RedfishException` (base) → `ConnectionException`, `AuthenticationException`

## Redfish API Endpoints

The client uses standard Redfish v1 endpoints:
- `/redfish/v1/Systems/1` - System info and power state
- `/redfish/v1/Chassis/1/Power` - Power consumption data
