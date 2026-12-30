<?php

namespace App\Http\Controllers\Account;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController
{
    public function index(Request $request): View
    {
        return view('account.index', [
            'user' => $request->user(),
        ]);
    }
}
