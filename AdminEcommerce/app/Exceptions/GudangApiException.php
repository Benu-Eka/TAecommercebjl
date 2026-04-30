<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GudangApiException extends Exception
{
    /**
     * Render the exception into an HTTP response.
     */
    public function render(Request $request)
    {
        // Jika request berasal dari API atau AJAX, kembalikan response JSON
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan Sinkronisasi Gudang (API) sedang tidak tersedia.',
            ], 503);
        }

        // Return halaman view HTTP 503 khusus Gudang API Down
        return response()->view('errors.503-gudang', [], 503);
    }
}
