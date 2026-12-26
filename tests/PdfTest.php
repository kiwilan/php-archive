<?php

use Kiwilan\Archive\Archive;
use Kiwilan\Archive\Enums\ArchiveEnum;
use Kiwilan\Archive\Models\PdfMeta;
use Kiwilan\Archive\Readers\ArchivePdf;

beforeEach(function () {
    recurseRmdir(outputPath());
});

it('can get files', function () {
    $archive = Archive::read(PDF);
    $files = $archive->getFileItems();

    expect($files)->toBeArray();
    expect($files)->toHaveCount($archive->getCount());
});

it('can get content first file', function () {
    $archive = Archive::read(PDF);
    $content = $archive->getContents($archive->getFirst());

    $output = outputPath();
    $file = "{$output}first.jpg";
    stringToImage($content, $file);

    expect($content)->toBeString();
    expect($file)->toBeReadableFile();
})->skip(PHP_OS_FAMILY === 'Windows', 'Skip on Windows');

it('can extract some files', function () {
    $archive = Archive::read(PDF);
    $files = $archive->getFileItems();
    $output = outputPath($archive->getBasename());

    $select = [$files[0], $files[1]];
    $paths = $archive->extract($output, $select);

    expect($paths)->toBeArray();
    expect($paths)->toHaveCount(2);
    expect($paths[0])->toBeString();
    expect($paths[0])->toBeReadableFile();
});

it('can extract files', function () {
    $archive = Archive::read(PDF);
    $paths = $archive->extractAll(outputPath());

    expect($paths)->toBeArray();
    expect($paths)->toBeGreaterThanOrEqual(5);
});

it('can read metadata', function () {
    $archive = Archive::read(PDF);
    $pdf = $archive->getPdf();

    expect($pdf->getTitle())->toBe('Example PDF');
    expect($pdf->getAuthor())->toBe('Ewilan Rivière');
    expect($pdf->getSubject())->toBe('This is an example PDF for php-archive package tests.');
    expect($pdf->getKeywords())->toBe(['test', 'pdf', 'example']);
    expect($pdf->getCreator())->toBe('Kiwilan');
    expect($pdf->getCreationDate())->toBeInstanceOf(DateTime::class);
    expect($pdf->getModDate())->toBeInstanceOf(DateTime::class);
    expect($pdf->getPages())->toBe(4);
    expect($pdf->getKeywords())->toBeArray();
    expect($pdf->toArray())->toBeArray();
    expect($pdf->toJson())->toBeString();
});

it('can read empty pdf', function () {
    $archive = Archive::read(PDF_EMPTY);

    expect($archive)->toBeInstanceOf(ArchivePdf::class);
    expect($archive->getType())->toBe(ArchiveEnum::pdf);
});

it('can read simple pdf', function () {
    $archive = Archive::read(PDF_SIMPLE);

    expect($archive)->toBeInstanceOf(ArchivePdf::class);
    expect($archive->getPdf()->getTitle())->toBeString();
    expect($archive->getType())->toBe(ArchiveEnum::pdf);
});

it('can read pdf with array metadata', function () {
    $pdf = Archive::read(PDF_ARRAY_METADATA)->getPdf();

    expect($pdf->getTitle())->toBe('Indirect title');
    expect($pdf->getAuthor())->toBe('First author');
    expect($pdf->getCreationDate()?->format('Y-m-d H:i:s'))->toBe('2023-01-02 03:04:05');
    expect($pdf->getModDate()?->format('Y-m-d H:i:s'))->toBe('2024-01-02 03:04:05');
    expect($pdf->getPages())->toBe(1);
});

it('can parse metadata dates', function (mixed $value, ?string $creationDate, ?string $modDate) {
    $pdf = PdfMeta::make(['CreationDate' => $value, 'ModDate' => $value]);

    expect($pdf->getCreationDate()?->format('Y-m-d'))->toBe($creationDate);
    expect($pdf->getModDate()?->format('Y-m-d'))->toBe($modDate);
})->with([
    'string' => ['2023-01-02T03:04:05+00:00', '2023-01-02', '2023-01-02'],
    'strings' => [['', '2023-01-02', '2024-01-02', ''], '2023-01-02', '2024-01-02'],
    'DateTime objects' => [[new DateTime('2023-01-02'), new DateTime('2024-01-02')], '2023-01-02', '2024-01-02'],
    'partially invalid' => [['not a date', '2023-01-02', 'D:2023'], '2023-01-02', '2023-01-02'],
    'dictionary' => [['A' => 'x'], null, null],
    'empty array' => [[], null, null],
    'empty string' => ['', null, null],
    'invalid string' => ['not a date', null, null],
]);

it('can parse nested keywords', function () {
    $pdf = PdfMeta::make(['Keywords' => ['test', ['pdf', 'test']]]);

    expect($pdf->getKeywords())->toBe(['test', 'pdf']);
});
