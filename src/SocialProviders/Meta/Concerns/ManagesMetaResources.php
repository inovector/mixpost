<?php

namespace Inovector\Mixpost\SocialProviders\Meta\Concerns;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;

trait ManagesMetaResources
{
    public function getUserAccount(): SocialProviderResponse
    {
        $response = Http::get("$this->apiUrl/$this->apiVersion/me", [
            'fields' => 'id,name',
            'access_token' => $this->getAccessToken()['access_token'],
        ]);

        return $this->buildResponse($response, function () use ($response) {
            $data = $response->json();

            return [
                'id' => $data['id'],
                'name' => $data['name'],
                'username' => '',
                'image' => $this->apiUrl.'/'.$this->apiVersion.'/'.$data['id'].'/picture?normal',
            ];
        });
    }

    public function getAccount(): SocialProviderResponse
    {
        return $this->getUserAccount();
    }

    public function publishPost(string $text, Collection $media, array $params = []): SocialProviderResponse
    {
        return $this->response(SocialProviderResponseStatus::NO_CONTENT, []);
    }

    public function deletePost($id): SocialProviderResponse
    {
        return $this->response(SocialProviderResponseStatus::OK, []);
    }
}
