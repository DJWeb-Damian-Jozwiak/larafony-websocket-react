<?php

declare(strict_types=1);

namespace Larafony\WebSocket\Engine;

use Closure;
use Larafony\Framework\WebSockets\Contracts\EngineContract;
use Larafony\WebSocket\Adapters\ReactConnection;
use React\EventLoop\Loop;
use React\EventLoop\LoopInterface;
use React\Socket\ConnectionInterface;
use React\Socket\SocketServer;
use SplObjectStorage;
use Throwable;

final class ReactEngine implements EngineContract
{
    private ?SocketServer $server = null;

    private LoopInterface $loop;

    /** @var SplObjectStorage<ConnectionInterface, ReactConnection> */
    private SplObjectStorage $connections;

    private ?Closure $onConnection = null;

    private ?Closure $onData = null;

    private ?Closure $onClose = null;

    private ?Closure $onError = null;

    public function __construct(?LoopInterface $loop = null)
    {
        $this->loop = $loop ?? Loop::get();
        $this->connections = new SplObjectStorage();
    }

    public function listen(string $host, int $port): void
    {
        $server = new SocketServer(
            "{$host}:{$port}",
            [],
            $this->loop
        );
        $this->server = $server;

        $server->on('connection', function (ConnectionInterface $connection): void {
            $this->handleConnection($connection);
        });

        $server->on('error', function (Throwable $e): void {
            if ($this->onError !== null) {
                ($this->onError)(null, $e);
            }
        });
    }

    public function onConnection(Closure $handler): void
    {
        $this->onConnection = $handler;
    }

    public function onData(Closure $handler): void
    {
        $this->onData = $handler;
    }

    public function onClose(Closure $handler): void
    {
        $this->onClose = $handler;
    }

    public function onError(Closure $handler): void
    {
        $this->onError = $handler;
    }

    public function run(): void
    {
        $this->loop->run();
    }

    public function stop(): void
    {
        foreach ($this->connections as $reactConnection) {
            $wrapped = $this->connections[$reactConnection];
            $wrapped->close();
        }

        $this->connections = new SplObjectStorage();

        if ($this->server !== null) {
            $this->server->close();
            $this->server = null;
        }

        $this->loop->stop();
    }

    public function getLoop(): LoopInterface
    {
        return $this->loop;
    }

    private function handleConnection(ConnectionInterface $connection): void
    {
        $remoteAddress = $connection->getRemoteAddress() ?? 'unknown';

        $wrapped = new ReactConnection(
            id: $this->generateConnectionId(),
            connection: $connection,
            remoteAddress: $remoteAddress,
        );

        $this->connections[$connection] = $wrapped;

        if ($this->onConnection !== null) {
            try {
                ($this->onConnection)($wrapped);
            } catch (Throwable $e) {
                $this->handleError($wrapped, $e);
            }
        }

        $connection->on('data', function (string $data) use ($wrapped): void {
            $this->handleData($wrapped, $data);
        });

        $connection->on('close', function () use ($connection, $wrapped): void {
            $this->handleClose($connection, $wrapped);
        });

        $connection->on('error', function (Throwable $e) use ($wrapped): void {
            $this->handleError($wrapped, $e);
        });
    }

    private function handleData(ReactConnection $connection, string $data): void
    {
        if ($this->onData === null) {
            return;
        }

        try {
            ($this->onData)($connection, $data);
        } catch (Throwable $e) {
            $this->handleError($connection, $e);
        }
    }

    private function handleClose(ConnectionInterface $reactConnection, ReactConnection $wrapped): void
    {
        $wrapped->markDisconnected();

        if ($this->onClose !== null) {
            try {
                ($this->onClose)($wrapped);
            } catch (Throwable $e) {
                $this->handleError($wrapped, $e);
            }
        }

        if ($this->connections->offsetExists($reactConnection)) {
            $this->connections->offsetUnset($reactConnection);
        }
    }

    private function handleError(ReactConnection $connection, Throwable $e): void
    {
        if ($this->onError !== null) {
            ($this->onError)($connection, $e);
        }
    }

    private function generateConnectionId(): string
    {
        return bin2hex(random_bytes(16));
    }
}
