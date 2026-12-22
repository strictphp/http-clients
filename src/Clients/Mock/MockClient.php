<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Clients\Mock;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use StrictPhp\HttpClients\Helpers\Response;

/**
 * @phpstan-import-type inputType from Response
 */
final readonly class MockClient implements ClientInterface
{
    private TestQueue $queue;

    /**
     * Every response is returned only once, in the order of the queue.
     *
     * @param inputType|list<inputType>|TestQueue $content pass TestQueue to add responses later
     */
    public function __construct(mixed $content)
    {
        if ($content instanceof TestQueue) {
            $this->queue = $content;
        } elseif (is_array($content)) {
            /** @var list<inputType> $content */
            $this->queue = new TestQueue($content);
        } else {
            $this->queue = new TestQueue([$content]);
        }
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        return Response::fromContent($this->queue->first(), $request);
    }
}
