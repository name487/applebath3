<?php

namespace App\Http\Controllers;

use App\Support\Catalogue;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CatalogueController extends Controller
{
    /**
     * Serve the catalogue as JavaScript. Pages link to it with ?v=<version>, so a matching
     * version can be cached for a long time; any other request must check again.
     */
    public function script(Request $request): Response
    {
        $cacheControl = $request->query('v') === Catalogue::version()
            ? 'public, max-age=31536000, immutable'
            : 'no-cache';

        return response(Catalogue::script(), 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => $cacheControl,
        ]);
    }
}
