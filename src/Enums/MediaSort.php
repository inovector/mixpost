<?php

namespace Inovector\Mixpost\Enums;

use Illuminate\Database\Eloquent\Builder;

enum MediaSort: string
{
    case NEWEST = 'newest';
    case OLDEST = 'oldest';
    case NAME = 'name';
    case SIZE = 'size';

    /**
     * Every order ends on the id, so records sharing a value never straddle a page boundary and
     * turn up twice while the library is paged through.
     */
    public function apply(Builder $query): Builder
    {
        return match ($this) {
            self::NEWEST => $query->latest()->latest('id'),
            self::OLDEST => $query->oldest()->oldest('id'),
            self::NAME => $query->orderBy('name')->latest('id'),
            self::SIZE => $query->orderByDesc('size')->latest('id'),
        };
    }
}
