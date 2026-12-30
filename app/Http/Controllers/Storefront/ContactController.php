<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Requests\Storefront\StoreContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactController
{
    public function show(): View
    {
        return view('storefront.contact');
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Mail::to(config('mail.contact_address'))->queue(new ContactMessage(
            $data['name'],
            $data['email'],
            $data['subject'],
            $data['message'],
        ));

        return redirect()
            ->route('contact.show')
            ->with('status', 'Pesan berhasil dikirim.');
    }
}
