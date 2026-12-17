<?php

namespace Inovector\Mixpost\Builders\Media\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Inovector\Mixpost\Contracts\Filter;

class Keyword implements Filter
{
    public static function apply(Builder $builder, $value): Builder
    {
        return $builder->where('name', 'LIKE', '%'.Str::lower($value).'%');
    }
}
