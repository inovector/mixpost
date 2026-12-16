<?php

namespace Inovector\Mixpost\SocialProviders\Pixelfed\Concerns;

use Closure;
use Illuminate\Http\Client\Response;
use Inovector\Mixpost\Enums\SocialProviderResponseStatus;
use Inovector\Mixpost\Support\SocialProviderResponse;

trait UsesResponseBuilder
{
    /**
     * @param  $response  Response
     */
    public function buildResponse($response, ?Closure $okResult = null): SocialProviderResponse
    {
        if (in_array($response->status(), [200, 201, 202])) {
            return $this->response(
                SocialProviderResponseStatus::OK,
                $okResult ? $okResult() : ($response->json() ?? []),
            );
        }

        if ($response->status() === 429) {
            $retryAfter = 5 * 60;

            return $this->response(
                SocialProviderResponseStatus::EXCEEDED_RATE_LIMIT,
                $this->rateLimitExceedContext($retryAfter),
                true,
                $retryAfter
            );
        }

        if ($response->status() === 401) {
            return $this->response(
                SocialProviderResponseStatus::UNAUTHORIZED,
                ['access_token_expired']
            );
        }

        return $this->response(
            SocialProviderResponseStatus::ERROR,
            $response->json() ?? []
        );
    }
}
