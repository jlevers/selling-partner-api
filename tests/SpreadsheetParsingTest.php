<?php

declare(strict_types=1);

namespace SellingPartnerApi\Tests;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SellingPartnerApi\Seller\ReportsV20210630\Responses\ReportDocument;
use ValueError;

class SpreadsheetParsingTest extends TestCase
{
    // Tab-separated, no quote enclosure
    private const TSV = 'GET_MERCHANT_LISTINGS_ALL_DATA';

    // Tab-separated, with double-quote enclosure
    private const TSV_QUOTED = 'GET_LEDGER_DETAIL_VIEW_DATA';

    // Comma-separated, no quote enclosure
    private const CSV = 'GET_CSV_MFN_PRIME_RETURNS_REPORT';

    // XLSX
    private const XLSX = 'FEE_DISCOUNTS_REPORT';

    private function parse(string $documentType, string $body, string $contentType = 'text/plain; charset=UTF-8'): mixed
    {
        $client = new HttpClient([
            'handler' => HandlerStack::create(new MockHandler([
                new Response(200, ['Content-Type' => $contentType], $body),
            ])),
        ]);

        $document = new ReportDocument('TEST_ID', 'https://test.com/document');

        return $document->download($documentType, true, null, $client);
    }

    public static function delimitedProvider(): array
    {
        return [
            'basic' => [self::TSV, "a\tb\n1\t2\n3\t4\n", [['a' => '1', 'b' => '2'], ['a' => '3', 'b' => '4']]],
            'comma separated' => [self::CSV, "a,b\n1,2\n", [['a' => '1', 'b' => '2']]],
            'no trailing newline' => [self::TSV, "a\tb\n1\t2", [['a' => '1', 'b' => '2']]],
            'CRLF line endings' => [self::TSV, "a\tb\r\n1\t2\r\n", [['a' => '1', 'b' => '2']]],
            'blank lines are skipped' => [self::TSV, "\na\tb\n\n1\t2\n\n\n3\t4\n\n", [['a' => '1', 'b' => '2'], ['a' => '3', 'b' => '4']]],
            'empty fields are kept' => [self::TSV, "a\tb\tc\n\t\t\n1\t\t3\n", [['a' => '', 'b' => '', 'c' => ''], ['a' => '1', 'b' => '', 'c' => '3']]],
            'repeated header rows are skipped' => [self::TSV, "a\tb\n1\t2\na\tb\n3\t4\n", [['a' => '1', 'b' => '2'], ['a' => '3', 'b' => '4']]],
            'quotes are literal without enclosure' => [self::TSV, "a\tb\n5\" widget\t\"x\"\n", [['a' => '5" widget', 'b' => '"x"']]],
            'backslashes are literal' => [self::TSV, "a\tb\nC:\\dir\\\t\\\"q\n", [['a' => 'C:\\dir\\', 'b' => '\\"q']]],
            'formula-like values stay strings' => [self::TSV, "a\tb\n=SUM(1)\t+1\n", [['a' => '=SUM(1)', 'b' => '+1']]],
            'trailing delimiter makes an empty column' => [self::TSV, "a\tb\t\n1\t2\t\n", [['a' => '1', 'b' => '2', '' => '']]],
            'header only' => [self::TSV, "a\tb\n", []],
            'quoted fields with enclosure' => [self::TSV_QUOTED, "a\tb\n\"x\ty\"\t\"say \"\"hi\"\"\"\n", [['a' => "x\ty", 'b' => 'say "hi"']]],
            'multiline quoted field with enclosure' => [self::TSV_QUOTED, "a\tb\n\"line1\nline2\"\tz\n", [['a' => "line1\nline2", 'b' => 'z']]],
            // Previously the BOM ended up in the first header key, and the header row was returned as data
            'UTF-8 BOM is stripped' => [self::TSV, "\xEF\xBB\xBFa\tb\n1\t2\n", [['a' => '1', 'b' => '2']]],
            // Previously threw "Call to a member function toArray() on null"
            'empty document' => [self::TSV, '', []],
        ];
    }

    #[DataProvider('delimitedProvider')]
    public function test_parses_delimited_documents(string $documentType, string $body, array $expected): void
    {
        $this->assertSame($expected, $this->parse($documentType, $body));
    }

    public function test_row_with_wrong_number_of_columns_throws(): void
    {
        $this->expectException(ValueError::class);
        $this->parse(self::TSV, "a\tb\tc\n1\t2\n");
    }

    public function test_parses_xlsx_with_inline_strings(): void
    {
        $data = $this->parse(self::XLSX, file_get_contents(__DIR__.'/MockData/InlineStrings.xlsx'));

        $this->assertSame([
            [
                'sku' => 'ABC-123',
                'qty' => 5,
                'fee' => -1.25,
                'start date' => '2026-03-15 00:00:00',
                'updated at' => '2026-03-15 13:45:30',
                'note' => 'Größe "XL" 5\'',
            ],
            [
                'sku' => '00123',
                'qty' => 0,
                'fee' => 1234567.5,
                'start date' => '',
                'updated at' => '',
                'note' => '',
            ],
            [
                'sku' => 'DEF-456',
                'qty' => 10,
                'fee' => 2,
                'start date' => 'n/a',
                'updated at' => 'n/a',
                'note' => '=not a formula',
            ],
        ], $data);
    }

    public function test_parses_xlsx_with_shared_strings_and_gaps(): void
    {
        // Shared strings, built-in date format 14, a missing cell (B3) and a missing row (4)
        $data = $this->parse(self::XLSX, file_get_contents(__DIR__.'/MockData/SharedStrings.xlsx'));

        $this->assertSame([
            ['ASIN' => 'B000TEST01', 'Discount' => 0.15, 'Effective date' => '2026-03-15 00:00:00'],
            ['ASIN' => ' padded ', 'Discount' => '', 'Effective date' => '2026-03-16 00:00:00'],
            ['ASIN' => 'rich text', 'Discount' => 3, 'Effective date' => 'B000TEST01'],
        ], $data);
    }

    public function test_invalid_xlsx_throws(): void
    {
        $this->expectException(RuntimeException::class);
        $this->parse(self::XLSX, 'this is not a zip file');
    }
}
