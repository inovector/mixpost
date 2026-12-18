<?php

namespace Inovector\Mixpost\Enums;

use Inovector\Mixpost\Concerns\Enum\EnumHandyMethods;

enum FacebookInsightType: int
{
    use EnumHandyMethods;

    case PAGE_ENGAGED_USERS = 1;
    case PAGE_POST_ENGAGEMENTS = 2;
    case PAGE_POSTS_IMPRESSIONS = 3; // Facebook removed this metric, kept for the insights already stored
    case PAGE_MEDIA_VIEW = 4;
}
