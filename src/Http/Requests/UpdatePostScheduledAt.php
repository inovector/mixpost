<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Util;

class UpdatePostScheduledAt extends FormRequest
{
    public Post $post;

    public function rules(): array
    {
        return [
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ];
    }

    public function withValidator($validator): void
    {
        $this->post = Post::firstOrFailByUuid($this->route('post'));

        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->post->isInHistory()) {
                $validator->errors()->add('in_history', 'in_history');

                return;
            }

            if ($this->post->isScheduleProcessing()) {
                $validator->errors()->add('publishing', 'publishing');

                return;
            }

            // A draft is never picked up for publishing, so it may be parked on any date. A scheduled
            // post moved behind the clock would go out on the next run, which is never what moving
            // it was meant to do.
            if ($this->post->isScheduled() && $this->scheduledAtInUtc()->lt(Carbon::now('UTC')->startOfMinute())) {
                $validator->errors()->add('date', 'The selected date and time is in the past.');
            }
        });
    }

    public function handle(): Post
    {
        $this->post->setScheduled(
            datetime: $this->scheduledAtInUtc(),
            status: null,
        );

        return $this->post;
    }

    protected function scheduledAtInUtc(): Carbon
    {
        return Util::convertTimeToUTC("{$this->input('date')} {$this->input('time')}");
    }
}
