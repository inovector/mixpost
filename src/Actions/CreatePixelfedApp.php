<?php

namespace Inovector\Mixpost\Actions;

use Exception;
use Illuminate\Support\Facades\Http;

class CreatePixelfedApp
{
    public function __invoke(string $serverName): array
    {
        $serverName = self::normalizeServer($serverName);

        $serviceName = "pixelfed.$serverName";

        try {
            $configuration = Http::post("https://$serverName/api/v1/apps", [
                'client_name' => config('app.name'),
                'redirect_uris' => route('mixpost.callbackSocialProvider', ['provider' => 'pixelfed']),
                'scopes' => 'read write',
            ])->json();

            if (! is_array($configuration) || empty($configuration['client_id'])) {
                return [
                    'error' => $configuration['error'] ?? 'This Pixelfed server is not responding or does not exist.',
                ];
            }

            (new UpdateOrCreateService)(
                name: $serviceName,
                configuration: $configuration,
                active: true
            );

            return $configuration;
        } catch (Exception $exception) {
            return [
                'error' => 'This Pixelfed server is not responding or does not exist.',
            ];
        }
    }

    public static function normalizeServer(string $serverName): string
    {
        $serverName = trim($serverName);
        $serverName = preg_replace('#^https?://#i', '', $serverName);

        return explode('/', $serverName)[0];
    }
}
