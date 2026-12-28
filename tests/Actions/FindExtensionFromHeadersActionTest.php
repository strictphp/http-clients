<?php declare(strict_types=1);

namespace StrictPhp\HttpClients\Tests\Actions;

use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrictPhp\HttpClients\Actions\FindExtensionFromHeadersAction;

final class FindExtensionFromHeadersActionTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, string}>
     */
    public static function provideExtensionIsFound(): array
    {
        return [
            'json' => [['application/json; charset=utf-8'], 'json'],
            'html' => [['TEXT/HTML'], 'html'],
            'pdf' => [['application/pdf'], 'pdf'],
            'xml' => [['application/xml'], 'xml'],
            'first known wins' => [['image/png', 'text/xml'], 'xml'],
            'unknown' => [['image/png'], 'txt'],
            'missing' => [[], 'txt'],
        ];
    }

    /**
     * @param list<string> $contentTypes
     */
    #[DataProvider('provideExtensionIsFound')]
    public function testExtensionIsFound(array $contentTypes, string $expected): void
    {
        $headers = [];

        if ($contentTypes !== []) {
            $headers['Content-Type'] = $contentTypes;
        }

        $response = new Response(200, $headers);

        self::assertSame($expected, (new FindExtensionFromHeadersAction())->execute($response));
    }
}
