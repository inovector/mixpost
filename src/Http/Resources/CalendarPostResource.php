<?php

namespace Inovector\Mixpost\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\PostVersion;
use Inovector\Mixpost\Models\Tag;
use Inovector\Mixpost\Util;

/**
 * A post as a calendar card shows it. The calendar renders every post of a month at once, so what only
 * the composer needs stays out: repeated for each post, it exhausts the memory of a busy month.
 */
class CalendarPostResource extends JsonResource
{
    public static $wrap = null;

    protected const MEDIA_FIELDS = ['id', 'name', 'mime_type', 'url', 'thumb_url', 'is_video'];

    public function toArray($request): array
    {
        $scheduledAt = $this->scheduled_at?->tz(Settings::get('timezone'));

        return [
            'id' => $this->uuid,
            'status' => $this->resource->isScheduleProcessing() ? 'PUBLISHING' : $this->status->name,
            'accounts' => $this->accounts->map(fn (Account $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'provider' => $account->provider,
            ])->all(),
            'versions' => $this->versions->map(fn (PostVersion $version) => [
                'account_id' => $version->account_id,
                'is_original' => $version->is_original,
                'content' => [$this->firstContentItem($version)],
            ])->all(),
            'tags' => $this->tags->map(fn (Tag $tag) => [
                'id' => $tag->id,
                'hex_color' => "#$tag->hex_color",
            ])->all(),
            'scheduled_at' => [
                'date' => $scheduledAt?->toDateString(),
                'time' => $scheduledAt?->format('H:i'),
            ],
        ];
    }

    /**
     * The card shows the first item only.
     */
    protected function firstContentItem(PostVersion $version): array
    {
        $item = ($version->content_with_relations ?? $version->content)[0] ?? [];

        // A file that no longer exists is still a bare id here, which nothing can render.
        $media = array_filter($item['media'] ?? [], fn ($media) => $media instanceof Media);

        return [
            'excerpt' => Str::limit(Util::removeHtmlTags((string) ($item['body'] ?? '')), 50),
            'media' => array_values(array_map(
                fn (Media $media) => Arr::only((new MediaResource($media))->resolve(), self::MEDIA_FIELDS),
                $media
            )),
        ];
    }
}
