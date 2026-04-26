<?php

/**
 * This file is part of the reliforp/reli-prof package.
 *
 * (c) sji <sji@sj-i.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Reli\Sidecar\Client;

final class SidecarClientResponse
{
    /**
     * @readonly
     * @var string
     */
    public $status;
    /**
     * @readonly
     * @var int|null
     */
    public $protocol_version;
    /**
     * @readonly
     * @var string|null
     */
    public $path;
    /**
     * @readonly
     * @var int|null
     */
    public $bytes;
    /**
     * @var list<string>
     * @readonly
     */
    public $trace = [];
    /**
     * @var array<string, mixed>|null
     * @readonly
     */
    public $error_context;
    /**
     * @var array<string, int>|null
     * @readonly
     */
    public $memory_stats;
    /**
     * @readonly
     * @var string|null
     */
    public $message;
    /**
     * Maximum protocol version this client understands.
     * When the server's protocol_version exceeds this, the response
     * may be missing fields or have incompatible semantics.
     */
    const MAX_SUPPORTED_PROTOCOL_VERSION = 1;

    /**
     * @param list<string> $trace
     * @param array<string, mixed>|null $error_context
     * @param array<string, int>|null $memory_stats heap stats and RSS at snapshot time
     */
    public function __construct(string $status, int $protocol_version = null, string $path = null, int $bytes = null, array $trace = [], array $error_context = null, array $memory_stats = null, string $message = null)
    {
        $this->status = $status;
        $this->protocol_version = $protocol_version;
        $this->path = $path;
        $this->bytes = $bytes;
        $this->trace = $trace;
        $this->error_context = $error_context;
        $this->memory_stats = $memory_stats;
        $this->message = $message;
    }

    public function isOk(): bool
    {
        return $this->status === 'ok';
    }

    /**
     * Whether this response came from a server with a compatible protocol version.
     *
     * Returns true if the server's version is within the range this client
     * understands, or if the server didn't send a version (pre-versioning server).
     */
    public function isCompatible(): bool
    {
        if ($this->protocol_version === null) {
            return true;
        }
        return $this->protocol_version <= self::MAX_SUPPORTED_PROTOCOL_VERSION;
    }

    public static function fromJson(string $json)
    {
        $data = json_decode($json, true);
        if (!is_array($data) || !isset($data['status']) || !is_string($data['status'])) {
            return null;
        }
        /** @var list<string> $trace */
        $trace = isset($data['trace']) && is_array($data['trace'])
            ? array_values(array_filter($data['trace'], 'is_string'))
            : [];
        /** @var array<string, mixed>|null $error_context */
        $error_context = isset($data['error_context']) && is_array($data['error_context'])
            ? $data['error_context']
            : null;
        /** @var array<string, int>|null $memory_stats */
        $memory_stats = isset($data['memory_stats']) && is_array($data['memory_stats'])
            ? $data['memory_stats']
            : null;

        return new self(
            $data['status'],
            isset($data['protocol_version']) && is_int($data['protocol_version'])
                ? $data['protocol_version']
                : null,
            isset($data['path']) && is_string($data['path']) ? $data['path'] : null,
            isset($data['bytes']) && is_int($data['bytes']) ? $data['bytes'] : null,
            $trace,
            $error_context,
            $memory_stats,
            isset($data['message']) && is_string($data['message']) ? $data['message'] : null
        );
    }
}
