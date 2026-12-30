<?php

namespace App\Http\Controllers\Storefront;

use Illuminate\View\View;

class PolicyPageController
{
    public function show(string $slug): View
    {
        $page = config("policies.{$slug}");

        abort_unless(is_array($page) && isset($page['title'], $page['body']), 404);

        return view('storefront.policies.show', [
            'title' => $page['title'],
            'body' => $page['body'],
        ]);
    }
}
