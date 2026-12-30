<?php

namespace Tests\Feature\Storefront;

use App\Mail\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_validates_and_queues_message(): void
    {
        Mail::fake();
        config(['mail.contact_address' => 'admin@example.test']);

        $this->get('/contact')->assertOk()->assertSee('Hubungi Kami');

        $this->post('/contact', ['name' => '', 'email' => 'salah', 'subject' => '', 'message' => ''])
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->post('/contact', [
            'name' => 'Siti', 'email' => 'siti@example.test',
            'subject' => 'Tanya ukuran', 'message' => 'Apakah masih ada?',
        ])->assertRedirect('/contact')->assertSessionHas('status');

        Mail::assertQueued(ContactMessage::class, fn (ContactMessage $mail) => $mail->senderEmail === 'siti@example.test' && $mail->hasTo('admin@example.test'));
    }

    public function test_contact_submissions_are_rate_limited(): void
    {
        Mail::fake();
        $payload = ['name' => 'Siti', 'email' => 'siti@example.test', 'subject' => 'Halo', 'message' => 'Pesan'];

        for ($i = 0; $i < 3; $i++) {
            $this->post('/contact', $payload)->assertRedirect();
        }

        $this->post('/contact', $payload)->assertStatus(429);
    }
}
