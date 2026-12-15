<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class StatementPdfService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function download(string $view, array $data, string $filename): Response
    {
        ini_set('memory_limit', '512M');

        return Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  string|array<int, float|int>  $paper
     */
    public function stream(
        string $view,
        array $data,
        string $filename,
        string|array $paper = 'a4',
        string $orientation = 'portrait',
    ): Response {
        ini_set('memory_limit', '512M');

        return Pdf::loadView($view, $data)
            ->setPaper($paper, $orientation)
            ->stream($filename);
    }
}
