<?php

declare(strict_types=1);

namespace Larafony\WebSocket\Tests\Engine;

use Larafony\Framework\WebSockets\Contracts\EngineContract;
use Larafony\WebSocket\Engine\ReactEngine;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use React\EventLoop\Loop;

#[CoversClass(ReactEngine::class)]
final class ReactEngineTest extends TestCase
{
    public function testImplementsEngineContract(): void
    {
        $engine = new ReactEngine();

        $this->assertInstanceOf(EngineContract::class, $engine);
    }

    public function testCanBeInstantiatedWithCustomLoop(): void
    {
        $loop = Loop::get();
        $engine = new ReactEngine($loop);

        $this->assertSame($loop, $engine->getLoop());
    }

    public function testAcceptsConnectionHandler(): void
    {
        $engine = new ReactEngine();
        $called = false;

        $engine->onConnection(function () use (&$called): void {
            $called = true;
        });

        $this->assertFalse($called);
    }

    public function testAcceptsDataHandler(): void
    {
        $engine = new ReactEngine();

        $engine->onData(function (): void {
        });

        $this->assertInstanceOf(ReactEngine::class, $engine);
    }

    public function testAcceptsCloseHandler(): void
    {
        $engine = new ReactEngine();

        $engine->onClose(function (): void {
        });

        $this->assertInstanceOf(ReactEngine::class, $engine);
    }

    public function testAcceptsErrorHandler(): void
    {
        $engine = new ReactEngine();

        $engine->onError(function (): void {
        });

        $this->assertInstanceOf(ReactEngine::class, $engine);
    }

    public function testStopCanBeCalledBeforeRun(): void
    {
        $engine = new ReactEngine();

        $engine->stop();

        $this->assertInstanceOf(ReactEngine::class, $engine);
    }
}
