<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\Http\Requests\SaveService;
use Inovector\Mixpost\Models\Service;

class ServicesController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Services', [
            'services' => ServiceManager::all(),
            'mastodonServers' => $this->serverApps('mastodon'),
            'pixelfedServers' => $this->serverApps('pixelfed'),
        ]);
    }

    // The apps registered on Mastodon or Pixelfed servers, one per server.
    protected function serverApps(string $provider): array
    {
        return Service::where('name', 'like', "$provider.%")
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'server' => Str::after($service->name, "$provider."),
            ])
            ->all();
    }

    public function update(SaveService $saveService): RedirectResponse
    {
        $saveService->handle();

        return back();
    }
}
