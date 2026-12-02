<?php

declare(strict_types=1);

namespace Larafony\WebSocket;

use Larafony\Framework\Config\Contracts\ConfigContract;
use Larafony\Framework\Container\Contracts\ContainerContract;
use Larafony\Framework\Container\ServiceProvider;
use Larafony\Framework\WebSockets\Contracts\EngineContract;
use Larafony\Framework\WebSockets\Contracts\ServerContract;
use Larafony\Framework\WebSockets\Server;
use Larafony\WebSocket\Engine\ReactEngine;

class ReactWebSocketServiceProvider extends ServiceProvider
{
    /**
     * @return array<string, class-string>
     */
    public function providers(): array
    {
        return [
            EngineContract::class => ReactEngine::class,
        ];
    }

    public function boot(ContainerContract $container): void
    {
        parent::boot($container);

        $config = $container->get(ConfigContract::class);

        $host = $config->get('websocket.host', '0.0.0.0');
        $port = (int) $config->get('websocket.port', 8080);

        $engine = new ReactEngine();
        $server = new Server($engine, $host, $port);

        $this->registerDefaultHandlers($server);

        $container->set(EngineContract::class, $engine);
        $container->set(ReactEngine::class, $engine);
        $container->set(ServerContract::class, $server);
        $container->set(Server::class, $server);
    }

    protected function registerDefaultHandlers(ServerContract $server): void
    {
    }
}
