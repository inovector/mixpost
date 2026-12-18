<?php

namespace Inovector\Mixpost\Actions;

use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Inovector\Mixpost\Jobs\AccountPublishPostJob;
use Inovector\Mixpost\Models\Post;

class PublishPost
{
    public function __invoke(Post $post): void
    {
        if ($post->isScheduleProcessing()) {
            return;
        }

        $post->resetPublishResults();
        $post->setScheduleProcessing();

        $jobs = $post->accounts->map(function ($account) use ($post) {
            return new AccountPublishPostJob($account, $post);
        });

        Bus::batch($jobs)
            ->allowFailures()
            ->finally(function (Batch $batch) use ($post) {
                // A job that died may not have recorded its error yet.
                if ($batch->hasFailures() || $post->hasErrors()) {
                    $post->setFailed();

                    return;
                }

                $post->setPublished();
            })
            ->onQueue('publish-post')
            ->dispatch();
    }
}
