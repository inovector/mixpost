<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Builders\PostQuery;
use Inovector\Mixpost\Http\Requests\Calendar;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Http\Resources\CalendarPostResource;
use Inovector\Mixpost\Http\Resources\TagResource;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Models\Tag;
use Inovector\Mixpost\Support\EagerLoadPostVersionsMedia;

class CalendarController extends Controller
{
    public function index(Calendar $request): Response
    {
        $request->handle();

        // The query string hands these back as strings; the front end matches them against the
        // integer ids of the accounts and tags it renders, so they have to return as integers.
        $accountIds = Arr::map(Arr::wrap($request->get('accounts', [])), 'intval');
        $tagIds = Arr::map(Arr::wrap($request->get('tags', [])), 'intval');

        return Inertia::render('Calendar', [
            'accounts' => fn () => AccountResource::collection(Account::oldest()->get())->resolve(),
            'tags' => fn () => TagResource::collection(Tag::latest()->get())->resolve(),
            'posts' => function () use ($request) {
                $posts = PostQuery::apply($request)
                    ->with([
                        'accounts:id,name,provider',
                        'versions:id,post_id,account_id,is_original,content',
                    ])
                    ->oldest('scheduled_at')
                    ->get();

                EagerLoadPostVersionsMedia::apply($posts);

                // Resolved here: Inertia turns a resource into JSON and back to read it, which holds
                // the whole month in memory three times over.
                return ['data' => CalendarPostResource::collection($posts)->resolve($request)];
            },
            'type' => $request->type(),
            'selected_date' => $request->selectedDate(),
            'filter' => [
                'keyword' => $request->get('keyword', ''),
                'status' => $request->get('status'),
                'tags' => $tagIds,
                'accounts' => $accountIds,
            ],
        ]);
    }
}
