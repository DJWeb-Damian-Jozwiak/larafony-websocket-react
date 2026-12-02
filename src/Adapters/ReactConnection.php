<?php

declare(strict_types=1);

namespace Larafony\WebSocket\Adapters;

use Larafony\Framework\WebSockets\Contracts\ConnectionContract;
use Larafony\Framework\WebSockets\Protocol\Encoder;
use Larafony\Framework\WebSockets\Protocol\Frame;
use React\Socket\ConnectionInterface;

final class ReactConnection implements ConnectionContract
{
    private bool $connected = true;

    public function __construct(
        private readonly string $id,
        private readonly ConnectionInterface $connection,
        private readonly string $remoteAddress,
    ) {
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function send(string|Frame $data): void
    {
        if (! $this->connected) {
            return;
        }

        $frame = $data instanceof Frame
            ? $data
            : Frame::text($data);

        $encoded = Encoder::encode($frame);

        $this->connection->write($encoded);
    }

    public function close(int $code = 1000, string $reason = ''): void
    {
        if (! $this->connected) {
            return;
        }

        $frame = Frame::close($code, $reason);
        $encoded = Encoder::encode($frame);

        $this->connection->write($encoded);
        $this->connection->end();

        $this->connected = false;
    }

    public function isConnected(): bool
    {
        return $this->connected;
    }

    public function getRemoteAddress(): string
    {
        return $this->remoteAddress;
    }

    public function getReactConnection(): ConnectionInterface
    {
        return $this->connection;
    }

    public function markDisconnected(): void
    {
        $this->connected = false;
    }
}
