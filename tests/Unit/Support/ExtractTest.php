<?php

declare(strict_types=1);

use Pristavu\Anaf\Support\Extract;

it('can extract files from zip archive inputs', function (string $archive): void {

    $extract = Extract::from($archive);

    expect($extract->xmlInvoice())->toBeString()
        ->and($extract->signature())->toBeString()
        ->and($extract->dtoInvoice())->toBeInstanceOf(Einvoicing\Invoice::class)
        ->and($extract->toArray())->toBeArray();

})->with([
    'path' => __DIR__.'/../../Fixtures/Efactura/123456789.zip',
    'content' => file_get_contents(__DIR__.'/../../Fixtures/Efactura/123456789.zip'),
    'base64' => base64_encode(file_get_contents(__DIR__.'/../../Fixtures/Efactura/123456789.zip')),
]);

it('throws exception for invalid zip archive', function (string $archive): void {
    Extract::from($archive);
})->with([
    'not-valid-zip' => 'not-a-valid-zip-archive',
    'not-valid-base64' => base64_encode('not-a-valid-zip-archive'),
    'corrupted' => __DIR__.'/../../Fixtures/Efactura/corrupted.zip',
])
    ->throws(RuntimeException::class, 'Archive must be a readable file path, raw ZIP bytes, or base64-encoded ZIP.');

it('throws exception when archive has no invoice', function (): void {
    $zip = new ZipArchive();
    $path = tempnam(sys_get_temp_dir(), 'anaf');
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('semnatura_1.xml', '<sig/>');
    $zip->close();

    Extract::from($path);
})->throws(RuntimeException::class, 'The archive does not contain an XML invoice.');

it('throws exception when archive has no signature', function (): void {
    $zip = new ZipArchive();
    $path = tempnam(sys_get_temp_dir(), 'anaf');
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('1.xml', '<Invoice/>');
    $zip->close();

    Extract::from($path);
})->throws(RuntimeException::class, 'The archive does not contain an XML signature (semnatura_*.xml).');

it('ignores non-xml entries and directories', function (): void {
    $zip = new ZipArchive();
    $path = tempnam(sys_get_temp_dir(), 'anaf');
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addEmptyDir('dir');
    $zip->addFromString('readme.txt', 'ignored');
    $zip->addFromString('dir/semnatura_1.xml', '<sig/>');
    $zip->addFromString('dir/1.xml', '<Invoice/>');
    $zip->close();

    $extract = Extract::from($path);

    expect($extract->xmlInvoice())->toBe('<Invoice/>')
        ->and($extract->signature())->toBe('<sig/>');
});

it('throws exception for truncated zip bytes', function (): void {
    Extract::from('PK'.str_repeat("\0", 30));
})->throws(RuntimeException::class, 'Unable to open the archive');
