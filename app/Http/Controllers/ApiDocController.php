<?php

namespace App\Http\Controllers;

use App\Support\AppContext;

class ApiDocController extends Controller
{
    public function index()
    {
        $app  = AppContext::code() ?: 'ngd001';
        $base = rtrim(url('/'), '/') . '/api/' . $app;

        // Each app documents only the endpoints it actually exposes.
        // ngd002 has no milestone module, so only its two real APIs are listed.
        if ($app === 'ngd002') {
            $endpoints = [
                [
                    'no'          => 1,
                    'title'       => 'Get Category',
                    'method'      => 'GET',
                    'url'         => $base . '/v1/getCategory',
                    'params'      => [],
                    'description' => 'Returns every active category that has frames, in descending (newest-first) order, each with its image URL and up to 5 preview frames.',
                ],
                [
                    'no'          => 2,
                    'title'       => 'Get Frames By Category Id',
                    'method'      => 'POST',
                    'url'         => $base . '/v1/getFramesByCategoryId',
                    'params'      => [
                        ['name' => 'category_id', 'required' => true],
                    ],
                    'description' => 'Returns the category\'s shown frames in descending order, each with a thumbnail URL, the paid/free flag, and either a zip URL (has_zip = 1, front/back blank) or front &amp; back image URLs (has_zip = 0, zip blank).',
                ],
                [
                    'no'          => 3,
                    'title'       => 'Get Greetings',
                    'method'      => 'GET',
                    'url'         => $base . '/v1/getGreetings',
                    'params'      => [],
                    'description' => 'Returns every shown greeting image (webp), newest / last-edited first, each with its full image URL.',
                ],
                [
                    'no'          => 4,
                    'title'       => 'Get Frame Category (Collage)',
                    'method'      => 'GET',
                    'url'         => $base . '/v1/get_frame_category',
                    'params'      => [],
                    'description' => 'Collage frames: active categories (newest first), each with up to 5 preview frames (first 2 free, then paid), each frame carrying url, type, image_input_count and thumbnail URLs.',
                ],
                [
                    'no'          => 5,
                    'title'       => 'Get Frame By Category Id (Collage)',
                    'method'      => 'POST',
                    'url'         => $base . '/v1/get_frame_by_category_id',
                    'params'      => [
                        ['name' => 'category_id', 'required' => true],
                    ],
                    'description' => 'Collage frames: all frames of the given active category, each with url, url_full_url, type (free/pro), image_input_count, and frame_thumbnail URLs.',
                ],
                [
                    'no'          => 6,
                    'title'       => 'Get Video Category',
                    'method'      => 'GET',
                    'url'         => $base . '/v1/getVideoCategory',
                    'params'      => [],
                    'description' => 'Video templates: every active category in descending (newest-first) order, each with id, name, thumbnail_full_url and its related templates (newest / last-edited first) — each template carrying the paid flag and thumbnail_full_url, zip_full_url and preview_video_full_url.',
                ],
                [
                    'no'          => 7,
                    'title'       => 'Get Video Templates By Category Id',
                    'method'      => 'POST',
                    'url'         => $base . '/v1/getVideoTemplatesByCategoryId',
                    'params'      => [
                        ['name' => 'category_id', 'required' => true],
                    ],
                    'description' => 'Video templates: all templates of the given active category, newest / last-edited first, each with id, paid flag and thumbnail_full_url, zip_full_url and preview_video_full_url.',
                ],
            ];
        } else {
            $endpoints = [
                [
                    'no'          => 1,
                    'title'       => 'Get Frame Categories',
                    'method'      => 'GET',
                    'url'         => $base . '/v1/getFrameCategories',
                    'params'      => [],
                    'description' => 'Returns every active category that has frames, newest first, each with its first 5 frames (ordered by frame_index).',
                ],
                [
                    'no'          => 2,
                    'title'       => 'Get Frames By Category Id',
                    'method'      => 'POST',
                    'url'         => $base . '/v1/getFramesByCategoryId',
                    'params'      => [
                        ['name' => 'category_id', 'required' => true],
                    ],
                    'description' => 'Returns all frames of the given category, ordered by frame_index, split into parallel "frame" and "thumbnail" URL arrays.',
                ],
                [
                    'no'          => 3,
                    'title'       => 'Get Monthly Frames (Milestone)',
                    'method'      => 'POST',
                    'url'         => $base . '/v1/getMonthlyFrameByCategoryId',
                    'params'      => [
                        ['name' => 'category_id', 'required' => true],
                    ],
                    'description' => 'Milestone frames for one gender (category_id = 1 Boy Month Collection, 2 Girl Month Collection), grouped month-wise with parallel "frame" and "thumbnail" arrays per month.',
                ],
            ];
        }

        // API documentation grouped into sections (matches the card layout).
        $groups = [
            [
                'label' => 'v1',
                'badge' => 'primary',
                'endpoints' => $endpoints,
            ],
        ];

        // Every endpoint is protected by the Bearer token.
        $token = (string) config('services.api_token');

        return view('api-docs', compact('groups', 'token', 'base'));
    }
}
