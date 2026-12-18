<?php

namespace Inovector\Mixpost\Actions;

use Illuminate\Http\Client\ConnectionException;
use Inovector\Mixpost\Concerns\UsesSocialProviderManager;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Support\PostContentParser;
use Inovector\Mixpost\Support\SocialProviderResponse;

class AccountPublishPost
{
    use UsesSocialProviderManager;

    public function __invoke(Account $account, Post $post): SocialProviderResponse
    {
        $parser = new PostContentParser($account, $post);

        $content = $parser->getVersionContent();

        if (empty($content)) {
            $errors = ['This account version has no content.'];

            $post->insertErrors($account, $errors);

            return new SocialProviderResponse(SocialProviderResponseStatus::ERROR, $errors);
        }

        try {
            $response = $this->connectProvider($account)->publishPost(
                text: $parser->formatBody($content[0]['body']),
                media: $parser->formatMedia($content[0]['media']),
                params: array_merge($parser->getVersionOptions(), ['resume' => $post->publishState($account)])
            );
        } catch (ConnectionException) {
            $response = new SocialProviderResponse(SocialProviderResponseStatus::ERROR, ['The connection to the social network was lost.']);
        }

        // Also kept when the account is rate limited, so the media already uploaded is not sent again.
        if ($response->resumeState()) {
            $post->storePublishState($account, $response->resumeState());
        }

        if ($response->isPending()) {
            return $response;
        }

        if ($response->hasError()) {
            $post->insertErrors($account, $response->context());

            return $response;
        }

        $post->insertProviderData($account, $response);

        return $response;
    }
}
