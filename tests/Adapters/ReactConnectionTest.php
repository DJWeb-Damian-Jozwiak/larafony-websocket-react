<?php

declare(strict_types=1);

namespace Larafony\WebSocket\Tests\Adapters;

use Larafony\Framework\WebSockets\Contracts\ConnectionContract;
use Larafony\Framework\WebSockets\Protocol\Frame;
use Larafony\WebSocket\Adapters\ReactConnection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use React\Socket\ConnectionInterface;

#[CoversClass(ReactConnection::class)]
final class ReactConnectionTest extends TestCase
{
    public function testImplementsConnectionContract(): void
    {
        $reactConn = $this->createStub(ConnectionInterface::class);
        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');

        $this->assertInstanceOf(ConnectionContract::class, $connection);
    }

    public function testReturnsId(): void
    {
        $reactConn = $this->createStub(ConnectionInterface::class);
        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');

        $this->assertSame('test-id', $connection->getId());
    }

    public function testReturnsRemoteAddress(): void
    {
        $reactConn = $this->createStub(ConnectionInterface::class);
        $connection = new ReactConnection('test-id', $reactConn, '192.168.1.1:12345');

        $this->assertSame('192.168.1.1:12345', $connection->getRemoteAddress());
    }

    public function testIsConnectedInitially(): void
    {
        $reactConn = $this->createStub(ConnectionInterface::class);
        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');

        $this->assertTrue($connection->isConnected());
    }

    public function testMarkDisconnectedChangesState(): void
    {
        $reactConn = $this->createStub(ConnectionInterface::class);
        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');

        $connection->markDisconnected();

        $this->assertFalse($connection->isConnected());
    }

    public function testReturnsReactConnection(): void
    {
        $reactConn = $this->createStub(ConnectionInterface::class);
        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');

        $this->assertSame($reactConn, $connection->getReactConnection());
    }

    public function testSendWritesToReactConnection(): void
    {
        $reactConn = $this->createMock(ConnectionInterface::class);
        $reactConn->expects($this->once())->method('write');

        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');
        $connection->send('test message');
    }

    public function testSendDoesNothingWhenDisconnected(): void
    {
        $reactConn = $this->createMock(ConnectionInterface::class);
        $reactConn->expects($this->never())->method('write');

        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');
        $connection->markDisconnected();
        $connection->send('test');
    }

    public function testSendAcceptsFrame(): void
    {
        $reactConn = $this->createMock(ConnectionInterface::class);
        $reactConn->expects($this->once())->method('write');

        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');
        $connection->send(Frame::text('test'));
    }

    public function testCloseSendsCloseFrameAndEnds(): void
    {
        $reactConn = $this->createMock(ConnectionInterface::class);
        $reactConn->expects($this->once())->method('write');
        $reactConn->expects($this->once())->method('end');

        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');
        $connection->close(1000, 'Normal closure');

        $this->assertFalse($connection->isConnected());
    }

    public function testCloseDoesNothingWhenAlreadyDisconnected(): void
    {
        $reactConn = $this->createMock(ConnectionInterface::class);
        $reactConn->expects($this->never())->method('write');
        $reactConn->expects($this->never())->method('end');

        $connection = new ReactConnection('test-id', $reactConn, '127.0.0.1:8080');
        $connection->markDisconnected();
        $connection->close();
    }
}
