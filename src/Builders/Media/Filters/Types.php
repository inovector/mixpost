<?php

namespace Inovector\Mixpost\Builders\Media\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Inovector\Mixpost\Contracts\Filter;

class Types implements Filter
{
    public const TYPES = ['image', 'gif', 'video'];

    // Lite stores no type of its own, so a type is read from the MIME type: a GIF is an image to
    // the browser, but a type of its own in the library.
    public static function apply(Builder $builder, $value): Builder
    {
        $types = array_values(array_intersect(Arr::wrap($value), self::TYPES));

        if (! $types) {
            return $builder;
        }

        return $builder->where(function (Builder $query) use ($types) {
            foreach ($types as $type) {
                match ($type) {
                    'image' => $query->orWhere(function (Builder $query) {
                        $query->where('mime_type', 'LIKE', 'image/%')->where('mime_type', '!=', 'image/gif');
                    }),
                    'gif' => $query->orWhere('mime_type', 'image/gif'),
                    'video' => $query->orWhere('mime_type', 'LIKE', 'video/%'),
                };
            }
        });
    }
}
