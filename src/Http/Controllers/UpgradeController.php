<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Util;

class UpgradeController extends Controller
{
    public function __invoke(): Response
    {
        $connection = Config::get('database.default');
        $disk = Util::config('disk');

        return Inertia::render('Upgrade', [
            'environment' => file_exists('/.dockerenv') ? 'docker' : 'manual',
            'moving' => [
                'accounts' => DB::table('mixpost_accounts')->count(),
                'posts' => DB::table('mixpost_posts')->count(),
                'media' => DB::table('mixpost_media')->count(),
                'users' => DB::table('users')->count(),
                'services' => DB::table('mixpost_services')->count(),
            ],
            'install' => [
                'base_path' => base_path(),
                'database' => Config::get("database.connections.$connection.database"),
                'media_on_local_disk' => Config::get("filesystems.disks.$disk.driver") === 'local',
            ],
            // Pro serves the Bluesky sign-in details from the root of the domain, Lite under the callback path.
            'bluesky_needs_reconnect' => Util::callbackPath() !== ''
                && DB::table('mixpost_accounts')->where('provider', 'bluesky')->exists(),
        ]);
    }
}
