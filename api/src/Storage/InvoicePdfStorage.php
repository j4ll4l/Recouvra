<?php

declare(strict_types=1);

namespace App\Storage;

use App\Entity\Invoice;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\HttpFoundation\File\File;

/**
 * Stores invoice PDFs outside public/, under a random name. The path is never exposed.
 */
final readonly class InvoicePdfStorage
{
    public function __construct(private FilesystemOperator $invoicesStorage)
    {
    }

    /**
     * Saves the file and returns its random path (used by extractions, before the invoice exists).
     */
    public function save(File $file): string
    {
        $path = bin2hex(random_bytes(16)).'.pdf';

        $stream = fopen($file->getPathname(), 'r');
        if (false === $stream) {
            throw new \RuntimeException('Cannot read uploaded file.');
        }

        try {
            $this->invoicesStorage->writeStream($path, $stream);
        } finally {
            fclose($stream);
        }

        return $path;
    }

    public function store(Invoice $invoice, File $file): void
    {
        $previous = $invoice->getPdfPath();
        $invoice->setPdfPath($this->save($file));

        if (null !== $previous && $this->invoicesStorage->fileExists($previous)) {
            $this->invoicesStorage->delete($previous);
        }
    }

    public function read(Invoice $invoice): string
    {
        return $this->readPath((string) $invoice->getPdfPath());
    }

    public function readPath(string $path): string
    {
        return $this->invoicesStorage->read($path);
    }
}
