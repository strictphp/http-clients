<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Actions;

use GuzzleHttp\Psr7\NoSeekStream;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Actions\StreamAction;
use StrictPhp\HttpClients\Filesystem\Wrappers\File;

final class StreamActionTest extends TestCase
{
    private const TempFile = __DIR__ . '/../temp/stream-action.txt';

    protected function setUp(): void
    {
        @unlink(self::TempFile);
    }

    public function testSeekableStreamIsWrittenByBufferAndRewound(): void
    {
        $stream = Utils::streamFor('lorem ipsum');

        (new StreamAction())->execute($stream, new File(self::TempFile), 3);

        self::assertSame('lorem ipsum', file_get_contents(self::TempFile));
        self::assertSame(0, $stream->tell());
    }

    public function testNonSeekableStreamIsWrittenAtOnce(): void
    {
        $stream = new NoSeekStream(Utils::streamFor('lorem ipsum'));

        (new StreamAction())->execute($stream, new File(self::TempFile));

        self::assertSame('lorem ipsum', file_get_contents(self::TempFile));
    }
}
