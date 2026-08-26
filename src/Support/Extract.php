<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Support;

use Einvoicing\Invoice;
use Einvoicing\Readers\UblReader;
use Pristavu\Anaf\Contracts\Arrayable;
use RuntimeException;
use ZipArchive;

/**
 * Extract XML invoice and signature from a zip archive.
 */
class Extract implements Arrayable
{
    public string $archive;

    public string $xmlInvoice;

    public string $xmlSignature;

    /**
     * Create an Extract instance using a zip archive path or zip content (zip bytes or base64-encoded zip).
     *
     * @throws RuntimeException
     */
    public function __construct(string $archive)
    {

        $bytes = null;

        if ($this->isReadablePath($archive)) {
            $bytes = file_get_contents($archive);
        } elseif ($this->isBase64Zip($archive)) {
            $bytes = base64_decode($archive, true);
        } elseif ($this->isRawZip($archive)) {
            $bytes = $archive;
        }

        if (! is_string($bytes) || $bytes === '' || ! $this->isRawZip($bytes)) {
            throw new RuntimeException('Archive must be a readable file path, raw ZIP bytes, or base64-encoded ZIP.');
        }

        $this->archive = $bytes;
        $this->unzip();
    }

    /**
     * Create an Extract instance using a zip archive path or zip content (zip bytes or base64-encoded zip).
     *
     * @throws RuntimeException
     */
    public static function from(string $archive): self
    {
        return new self($archive);
    }

    /**
     * Get the XML invoice extracted content.
     */
    public function xmlInvoice(): string
    {
        return $this->xmlInvoice;
    }

    /**
     * Get the DTO invoice object parsed from the XML content.
     */
    public function dtoInvoice(): Invoice
    {
        $reader = new UblReader();

        return $reader->import($this->xmlInvoice());
    }

    /**
     * Get the XML signature extracted content.
     */
    public function signature(): string
    {
        return $this->xmlSignature;
    }

    /**
     * Get the instance as an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'xmlInvoice' => $this->xmlInvoice(),
            'dtoInvoice' => $this->dtoInvoice(),
            'signature' => $this->signature(),
        ];
    }

    /**
     * Unzip the archive and extract XML invoice and signature.
     */
    private function unzip(): void
    {
        $tmp = tmpfile();

        if ($tmp === false) {
            throw new RuntimeException('Unable to create a temporary file for the archive.');
        }

        fwrite($tmp, $this->archive);

        $zip = new ZipArchive();
        $path = stream_get_meta_data($tmp)['uri'] ?? '';
        $result = $zip->open($path, ZipArchive::RDONLY);

        if ($result !== true) {
            fclose($tmp);

            throw new RuntimeException(sprintf('Unable to open the archive (ZipArchive error %s).', $result));
        }

        $invoice = null;
        $signature = null;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if ($name === false) {
                continue;
            }
            if (str_ends_with($name, '/')) {
                continue;
            }
            if (! str_ends_with(mb_strtolower($name), '.xml')) {
                continue;
            }

            $content = $zip->getFromIndex($index);

            if ($content === false) {
                continue;
            }

            if (str_starts_with(basename($name), 'semnatura_')) {
                $signature ??= $content;
            } else {
                $invoice ??= $content;
            }
        }

        $zip->close();
        fclose($tmp);

        if ($invoice === null) {
            throw new RuntimeException('The archive does not contain an XML invoice.');
        }

        if ($signature === null) {
            throw new RuntimeException('The archive does not contain an XML signature (semnatura_*.xml).');
        }

        $this->xmlInvoice = $invoice;
        $this->xmlSignature = $signature;
    }

    /**
     * Check if the given string is a readable file path.
     */
    private function isReadablePath(string $path): bool
    {
        // Limit length to avoid misclassifying large inline content as a path
        return mb_strlen($path) < 2048 && @is_file($path) && @is_readable($path);
    }

    /**
     * Check if the given string is a raw ZIP archive.
     */
    private function isRawZip(string $data): bool
    {
        // ZIP magic header: "PK"
        return str_starts_with($data, 'PK');
    }

    /**
     * Check if the given string is a base64-encoded ZIP archive.
     */
    private function isBase64Zip(string $data): bool
    {
        if ($data === '' || preg_match('/[^A-Za-z0-9+\/=\r\n]/', $data)) {
            return false;
        }
        $decoded = base64_decode($data, true);

        return is_string($decoded) && $this->isRawZip($decoded);
    }
}
