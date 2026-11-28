<?php

namespace App\Http\Controllers;

use App\Services\UserDataExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataExportController extends Controller
{
    public function __invoke(Request $request, UserDataExportService $exports): StreamedResponse
    {
        $path = $exports->build($request->user());
        $name = Str::slug($request->user()->name) ?: 'member';

        return response()->streamDownload(function () use ($path): void {
            $handle = null;

            try {
                $handle = fopen($path, 'rb');
                if ($handle === false) {
                    throw new RuntimeException('Could not read the data export.');
                }

                while (! feof($handle)) {
                    $chunk = fread($handle, 8192);
                    if ($chunk === false) {
                        throw new RuntimeException('Could not read the data export.');
                    }
                    echo $chunk;
                }
            } finally {
                if (is_resource($handle)) {
                    fclose($handle);
                }
                unlink($path);
            }
        }, "movieapp-data-{$name}-".now()->format('Y-m-d').'.zip', [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
