# Larafony ReactPHP WebSocket Bridge

This package provides WebSocket server integration between Larafony Framework and [ReactPHP](https://reactphp.org/) - the event-driven, non-blocking I/O library.

## Installation

```bash
composer require larafony/websocket-react
```

## Usage

Register the service provider in your `bootstrap.php`:

```php
use Larafony\WebSocket\ServiceProviders\WebSocketServiceProvider;

$app->withServiceProviders([
    WebSocketServiceProvider::class
]);
```

### Configuration

Create `config/websocket.php`:

```php
return [
    'host' => env('WS_HOST', '0.0.0.0'),
    'port' => env('WS_PORT', 8080),

    'ssl' => [
        'enabled' => env('WS_SSL', false),
        'cert' => env('WS_SSL_CERT'),
        'key' => env('WS_SSL_KEY'),
    ],

    'ping_interval' => 30,
    'max_connections' => 1000,
];
```

### Starting the Server

```bash
php bin/larafony websocket:start
```

### Creating Handlers

```php
use Larafony\WebSocket\Handlers\WebSocketHandler;
use Larafony\WebSocket\Connection;
use Larafony\WebSocket\Message;

class ChatHandler extends WebSocketHandler
{
    public function onConnect(Connection $connection): void
    {
        echo "Client connected: {$connection->getId()}\n";

        // Send welcome message
        $connection->send('Welcome to the chat!');
    }

    public function onMessage(Connection $connection, Message $message): void
    {
        $data = $message->getPayload();

        // Broadcast to all connections
        $this->broadcast("User {$connection->getId()}: {$data}");
    }

    public function onClose(Connection $connection): void
    {
        echo "Client disconnected: {$connection->getId()}\n";
    }

    public function onError(Connection $connection, \Throwable $error): void
    {
        echo "Error: {$error->getMessage()}\n";
        $connection->close();
    }
}
```

### Rooms/Channels

```php
use Larafony\WebSocket\Room;

class ChatHandler extends WebSocketHandler
{
    public function onMessage(Connection $connection, Message $message): void
    {
        $data = json_decode($message->getPayload(), true);

        switch ($data['action']) {
            case 'join':
                $this->joinRoom($connection, $data['room']);
                $this->broadcastToRoom($data['room'], "{$connection->getId()} joined");
                break;

            case 'message':
                $this->broadcastToRoom($data['room'], $data['text']);
                break;

            case 'leave':
                $this->leaveRoom($connection, $data['room']);
                break;
        }
    }
}
```

### Client-Side JavaScript

```javascript
const ws = new WebSocket('ws://localhost:8080');

ws.onopen = () => {
    console.log('Connected');
    ws.send(JSON.stringify({
        action: 'join',
        room: 'general'
    }));
};

ws.onmessage = (event) => {
    console.log('Received:', event.data);
};

ws.onclose = () => {
    console.log('Disconnected');
};

// Send message
function sendMessage(text) {
    ws.send(JSON.stringify({
        action: 'message',
        room: 'general',
        text: text
    }));
}
```

### Authentication

```php
use Larafony\WebSocket\Middleware\AuthMiddleware;

class AuthenticatedHandler extends WebSocketHandler
{
    public function onConnect(Connection $connection): void
    {
        // Get auth token from query params
        $token = $connection->getRequest()->getQueryParam('token');

        if (!$this->validateToken($token)) {
            $connection->send(json_encode(['error' => 'Unauthorized']));
            $connection->close();
            return;
        }

        $connection->setUser($this->getUserFromToken($token));
    }
}
```

## Features

- **Event-driven** - Non-blocking I/O with ReactPHP
- **Rooms/Channels** - Group connections for targeted broadcasts
- **Middleware** - Authentication, rate limiting, logging
- **Binary messages** - Support for binary data transfer
- **SSL/TLS** - Secure WebSocket connections (wss://)
- **Ping/Pong** - Built-in connection health monitoring

## Why use this bridge?

While Larafony includes a basic WebSocket implementation, ReactPHP offers:

- Battle-tested async I/O
- High performance and scalability
- Rich ecosystem of async components
- Promise-based API
- Timer and periodic tasks

## Learn How It's Built - From Scratch

Interested in **how Larafony is built step by step?**

Check out my full PHP 8.5 course, where I explain everything from architecture to implementation - no magic, just clean code.

Get it now at [masterphp.eu](https://masterphp.eu)

## License

MIT License. Larafony-ws is open-sourced software licensed under the [MIT license](https://opensource.org/license/MIT).
