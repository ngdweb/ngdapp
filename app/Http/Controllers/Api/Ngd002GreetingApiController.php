<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ngd002Greeting;

class Ngd002GreetingApiController extends Controller
{
    private function enc(string $url): string
    {
        return str_replace(' ', '%20', $url);
    }

    /**
     * GET /api/ngd002/v1/getGreetings
     * All shown greeting images, newest / last-edited first (descending sort_index),
     * returned as one flat array of image URLs.
     */
    public function getGreetings()
    {
        $base = url('/') . '/upload/ngd002/greeting/';

        $greetings = Ngd002Greeting::where('status', 1)
            ->orderBy('sort_index', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn ($g) => $this->enc($base . rawurlencode($g->image_path)))
            ->values();

        if ($greetings->isEmpty()) {
            return response()->json(['status' => false, 'message' => 'No greetings found', 'data' => []], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Greetings fetched successfully',
            'data'    => $greetings,
        ]);
    }
}
