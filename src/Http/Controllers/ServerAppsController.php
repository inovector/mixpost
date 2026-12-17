<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inovector\Mixpost\Actions\CreateMastodonApp;
use Inovector\Mixpost\Actions\CreatePixelfedApp;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Service;

// The apps Mixpost registers on each Mastodon or Pixelfed server when an account from it is connected.
class ServerAppsController extends Controller
{
    public function destroy(Request $request, string $provider): RedirectResponse
    {
        $service = $this->service($request, $provider);

        // One by one, so the cached configuration is forgotten along with the row.
        $service->delete();

        $this->unauthorizeAccounts($provider, $request->input('server'));

        return redirect()->back();
    }

    public function recreate(Request $request, string $provider): JsonResponse
    {
        $this->service($request, $provider);

        $server = $request->input('server');

        $action = $provider === 'pixelfed' ? new CreatePixelfedApp : new CreateMastodonApp;

        $result = $action($server);

        if (isset($result['error'])) {
            return response()->json(['error' => $result['error']], 422);
        }

        // The tokens were issued to the old app, so the accounts have to authorize the new one.
        $this->unauthorizeAccounts($provider, $server);

        return response()->json(['success' => true]);
    }

    protected function service(Request $request, string $provider): Service
    {
        $request->validate([
            'server' => ['required', 'string', 'max:255'],
        ]);

        return Service::where('name', "$provider.{$request->input('server')}")->firstOrFail();
    }

    protected function unauthorizeAccounts(string $provider, string $server): void
    {
        Account::where('provider', $provider)
            ->where('data->server', $server)
            ->where('authorized', true)
            ->each(fn (Account $account) => $account->setUnauthorized());
    }
}
