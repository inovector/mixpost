<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Inovector\Mixpost\Http\Resources\MediaResource;
use Inovector\Mixpost\Integrations\Giphy\Giphy;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Services\GiphyService;
use Symfony\Component\HttpFoundation\Response;

class MediaFetchGifsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        if (! GiphyService::getConfiguration('client_id')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $items = (new Giphy)->gifs((string) $request->query('keyword', ''), (int) $request->query('page', 1));

        $media = collect($items)->map(function ($item) {
            $media = new Media([
                'name' => $item['title'],
                'mime_type' => 'image/gif',
                'disk' => 'external_media',
                'path' => $item['images']['original']['url'],
                'conversions' => [
                    [
                        'disk' => 'stock',
                        'name' => 'thumb',
                        'path' => $item['images']['fixed_height']['url'],
                    ],
                ],
            ]);

            $media->setAttribute('id', $item['id']);
            $media->setAttribute('credit_url', $item['url'] ?? '');
            $media->setAttribute('download_data', 'false');

            return $media;
        });

        $nextPage = intval($request->get('page', 1)) + 1;

        return MediaResource::collection($media)->additional([
            'links' => [
                'next' => "?page=$nextPage",
            ],
        ]);
    }
}
