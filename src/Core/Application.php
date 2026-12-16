<?php
namespace Tunacan\Core;

use DI\Container;
use Tunacan\Http\Request;
use Tunacan\Http\Response;
use Tunacan\Route\RouteNotFoundException;

class Application extends Container
{
    private ?RequestHandlerInterface $handler = null;

    public function __construct(...$args)
    {
        parent::__construct(...$args);
        try {
            $this->handler = $this->get(RequestHandlerInterface::class);
        } catch (\Throwable $e) {
            static::fail($e);
        }
    }

    public function run()
    {
        if ($this->handler === null) {
            return;
        }
        try {
            $this->handler->handle($this->get(Request::class), $this->get(Response::class));
        } catch (RouteNotFoundException $e) {
            http_response_code(404);
            echo 'Not Found';
        } catch (\Throwable $e) {
            static::fail($e);
        }
    }

    public static function fail(\Throwable $e): void
    {
        error_log((string)$e);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo '에러 발생(' . htmlspecialchars($e->getMessage(), ENT_QUOTES) . ')';
    }
}
