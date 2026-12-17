<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\PrivateKey;

class GenerateBlueskyPrivateKeyController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'private_key' => PrivateKey::create()->privateB64(),
        ]);
    }
}
