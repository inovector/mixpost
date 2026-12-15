<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Routing\Controller;
use Inovector\Mixpost\Http\Requests\UpdatePostScheduledAt;
use Inovector\Mixpost\Http\Resources\PostResource;

class UpdatePostScheduledAtController extends Controller
{
    public function __invoke(UpdatePostScheduledAt $request): PostResource
    {
        return new PostResource($request->handle());
    }
}
