<?php

namespace Tests\Feature\Http\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_to_arabic_translates_later_validation_messages(): void
    {
        $this->from(route('login'))->get(route('locale.switch', 'ar'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email' => 'حقل البريد الإلكتروني مطلوب.']);
    }

    public function test_switching_to_english_translates_later_validation_messages(): void
    {
        $this->withSession(['locale' => 'ar'])->get(route('locale.switch', 'en'));

        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['email' => 'The email field is required.']);
    }

    public function test_unsupported_locale_returns_404(): void
    {
        $this->get('/locale/fr')->assertNotFound();
    }
}
