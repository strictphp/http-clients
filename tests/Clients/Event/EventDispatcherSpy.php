<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Clients\Event;

use Psr\EventDispatcher\EventDispatcherInterface;

final class EventDispatcherSpy implements EventDispatcherInterface
{
    /**
     * @var list<object>
     */
    public array $events = [];

    public function dispatch(object $event): object
    {
        $this->events[] = $event;

        return $event;
    }
}
