<?php

declare(strict_types=1);

namespace SellingPartnerApi\Traits;

use Generator;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Psr7\Header;
use GuzzleHttp\Psr7\InflateStream;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use SellingPartnerApi\Enums\ContentType;
use Shuchkin\SimpleXLSX;
use SimpleXMLElement;
use ValueError;

trait DownloadsDocument
{
    protected static string $defaultEncoding = 'UTF-8';

    protected ?string $encoding;

    protected array $documentTypeInfo;

    public function download(
        ?string $documentType = null,
        bool $postProcess = true,
        ?string $encoding = null,
        ?Client $client = null,
    ): array|string|SimpleXMLElement {
        if (! $documentType && $postProcess) {
            throw new InvalidArgumentException(
                'Document type is required to parse document data. Either pass $documentType or set $postProcess to false'
            );
        }

        $client = $client ?? new Client;

        if ($documentType) {
            $this->documentTypeInfo = static::documentTypeInfo($documentType);
        }

        try {
            $response = $client->request('GET', $this->url, ['stream' => true]);
        } catch (ClientException $e) {
            $response = $e->getResponse();
            if ($response->getStatusCode() === 404) {
                throw new RuntimeException("Document not found ({$response->getStatusCode()}): {$response->getBody()}");
            } else {
                throw $e;
            }
        }

        $rawContents = $response->getBody()->getContents();
        $contents = $rawContents;

        if ($this->compressionAlgorithm === 'GZIP') {
            $contents = gzdecode($rawContents);
        }

        if (! $postProcess) {
            return $contents;
        }

        $this->encoding = $encoding;
        $contentType = $this->documentTypeInfo['contentType'];
        // Document encodings depend on the target marketplace. English-language documents are
        // typically ISO-8859-1 encoded, which messes up the data when we read it directly via
        // SimpleXML or as a plain TAB/CSV, but the original encoding is required to parse XLSX
        // and PDF documents.
        if (! ($contentType === ContentType::XLSX || $contentType === ContentType::PDF)) {
            // Amazon can start every line of a flat file with a UTF-8 BOM. Remove it before
            // converting, so it doesn't end up in the parsed headers and values.
            if ($contentType === ContentType::CSV || $contentType === ContentType::TAB) {
                $contents = preg_replace('/^(\xEF\xBB\xBF)+/m', '', $contents);
            }

            $contents = mb_convert_encoding(
                $contents,
                static::$defaultEncoding,
                $this->detectEncoding($contents, $response) ?? mb_internal_encoding()
            );
            // Encoding is now $defaultEncoding
            $this->encoding = static::$defaultEncoding;
        }

        return $this->parseDocument($contents);
    }

    /**
     * Downloads the document data as a stream.
     *
     * @return StreamInterface The raw (unencrypted) document stream.
     */
    public function downloadStream(?Client $client = null): StreamInterface
    {
        $client = $client ?? new Client;
        try {
            $response = $client->request('GET', $this->url, ['stream' => true]);
        } catch (ClientException $e) {
            $response = $e->getResponse();
            if ($response->getStatusCode() === 404) {
                throw new RuntimeException(
                    "Document not found ({$response->getStatusCode()}): {$response->getBody()}"
                );
            }
            throw $e;
        }

        $stream = $response->getBody();
        if (strtolower((string) $this->compressionAlgorithm) === 'gzip') {
            $stream = new InflateStream($stream);
        }

        return $stream;
    }

    protected function parseDocument(string $contents): mixed
    {
        switch ($this->documentTypeInfo['contentType']) {
            case ContentType::JSON:
                return json_decode($contents, true);
            case ContentType::PDF:
            case ContentType::PLAIN:
                return $contents;
            case ContentType::XML:
                return new SimpleXMLElement($contents);
            case ContentType::CSV:
            case ContentType::TAB:
            case ContentType::XLSX:
                return $this->parseSpreadsheet($contents);
        }
    }

    protected function parseSpreadsheet(string $contents): array
    {
        $rows = $this->documentTypeInfo['contentType'] === ContentType::XLSX
            ? $this->readXlsxRows($contents)
            : $this->readDelimitedRows($contents);

        $header = null;
        $data = [];
        foreach ($rows as $row) {
            if ($header === null) {
                $header = $row;

                continue;
            }
            // Some documents repeat the header row partway through
            if ($row === $header) {
                continue;
            }
            $data[] = array_combine($header, $row);
        }

        return $data;
    }

    /**
     * Reads the rows of a CSV or TSV document. By this point, download() has removed any UTF-8
     * BOMs and converted the contents to UTF-8.
     *
     * @return Generator<int, array<int, string>>
     */
    protected function readDelimitedRows(string $contents): Generator
    {
        $delimiter = $this->documentTypeInfo['contentType'] === ContentType::TAB ? "\t" : ',';

        // Amazon doesn't use enclosure characters, and fgetcsv() requires one, so we use a
        // bizarre character to avoid recognizing double quotes as enclosures.
        // Thanks @gregordonsky (https://github.com/gregordonsky) for the idea!
        // There are a couple kinds of reports that use normal double-quote enclosures, so we
        // need to check if this report type is one of them before setting the enclosure char.
        $enclosure = $this->documentTypeInfo['quoteEnclosure'] ? '"' : chr(0);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        try {
            while (($row = fgetcsv($stream, null, $delimiter, $enclosure, '')) !== false) {
                // fgetcsv() returns [null] for blank lines
                if ($row === [null]) {
                    continue;
                }
                yield $row;
            }
        } finally {
            fclose($stream);
        }
    }

    /**
     * Reads the rows of the first sheet of an XLSX document. Numbers are returned as ints or
     * floats, dates as 'Y-m-d H:i:s' strings, and empty cells as empty strings.
     *
     * @return Generator<int, array<int, string|int|float|bool>>
     */
    protected function readXlsxRows(string $contents): Generator
    {
        $xlsx = SimpleXLSX::parseData($contents);
        if (! $xlsx) {
            throw new RuntimeException('Unable to parse XLSX document: '.SimpleXLSX::parseError());
        }

        // There are no multi-sheet documents
        foreach ($xlsx->readRows(0) as $row) {
            // Rows that are missing from the sheet are returned as rows of empty strings
            if (array_filter($row, fn ($cell) => $cell !== '') === []) {
                continue;
            }
            yield $row;
        }
    }

    protected static function documentTypeInfo(string $documentTypeName): array
    {
        $documentTypeInfo = null;

        // Check feeds first because the file is smaller
        $feedTypes = json_decode(file_get_contents(RESOURCE_DIR.'/feeds.json'), true);
        if (isset($feedTypes[$documentTypeName])) {
            $documentTypeInfo = [
                'name' => $documentTypeName,
                'contentType' => ContentType::from($feedTypes[$documentTypeName]),
                'quoteEnclosure' => false,
            ];
        }

        if (! $documentTypeInfo) {
            $reportTypes = json_decode(file_get_contents(RESOURCE_DIR.'/reports.json'), true);
            if (isset($reportTypes[$documentTypeName])) {
                $documentTypeInfo = $reportTypes[$documentTypeName];
                $documentTypeInfo['name'] = $documentTypeName;
                $documentTypeInfo['contentType'] = ContentType::from($documentTypeInfo['contentType']);
            }
        }

        if (! $documentTypeInfo) {
            throw new InvalidArgumentException("Unknown document type '$documentTypeName'");
        }

        return $documentTypeInfo;
    }

    /**
     * Returns the encoding of the document contents, or null if it can't be detected.
     */
    protected function detectEncoding(string $contents, ResponseInterface $response): ?string
    {
        // If the encoding is not supported, default to system default encoding
        if ($this->encoding) {
            return static::isSupportedEncoding($this->encoding) ? $this->encoding : static::$defaultEncoding;
        }

        // If encoding is not provided try to automatically detect the encoding from the HTTP response
        // In some reports, japanese encoding is not sent in the response header,
        // so need to be forced as an option
        $encodings = [static::$defaultEncoding, 'CP932'];
        if ($response->hasHeader('Content-Type')) {
            $parsed = Header::parse($response->getHeader('Content-Type'));

            foreach ($parsed as $header) {
                if ($header['charset'] ?? null) {
                    // Some reports are reporting 'Cp1252' encoding in the header,
                    // while they really are 'ISO-8859-1'.
                    $headerEncoding = str_replace('Cp1252', 'ISO-8859-1', $header['charset']);
                    if (static::isSupportedEncoding($headerEncoding)) {
                        array_unshift($encodings, $headerEncoding);
                    }
                    break;
                }
            }
        }

        return mb_detect_encoding($contents, $encodings, true) ?: null;
    }

    /**
     * Whether mbstring supports the given encoding, by any of its names or aliases.
     */
    protected static function isSupportedEncoding(string $encoding): bool
    {
        try {
            mb_encoding_aliases($encoding);

            return true;
        } catch (ValueError) {
            return false;
        }
    }
}
