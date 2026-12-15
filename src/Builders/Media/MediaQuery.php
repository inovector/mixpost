<?php

namespace Inovector\Mixpost\Builders\Media;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inovector\Mixpost\Builders\Media\Filters\Keyword;
use Inovector\Mixpost\Builders\Media\Filters\Types;
use Inovector\Mixpost\Enums\MediaSort;
use Inovector\Mixpost\Models\Media;

class MediaQuery
{
    public static function apply(Request $request): Builder
    {
        $query = Media::query();

        if ($request->filled('type')) {
            $query = Types::apply($query, $request->get('type'));
        }

        if ($request->filled('keyword') && is_string($request->get('keyword'))) {
            $query = Keyword::apply($query, $request->get('keyword'));
        }

        return static::sort($request)->apply($query);
    }

    protected static function sort(Request $request): MediaSort
    {
        $sort = $request->get('sort');

        if (! is_string($sort)) {
            return MediaSort::NEWEST;
        }

        return MediaSort::tryFrom($sort) ?? MediaSort::NEWEST;
    }
}
