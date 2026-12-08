<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiLayoutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_layout_renders_existing_navigation_for_authenticated_users(): void
    {
        $user = User::factory()->create([
            'name' => 'Ayu FamilyHub',
        ]);

        $response = $this->actingAs($user)
            ->view('layouts.app');

        $response->assertSee('Lewati ke konten');
        $response->assertSee('Dashboard');
        $response->assertSee('Ayu FamilyHub');
        $response->assertSee('action="'.route('logout').'"', false);
        $response->assertDontSee('Kalender');
        $response->assertDontSee('Tagihan');
    }

    public function test_app_layout_shows_finance_navigation_when_a_family_is_available(): void
    {
        $user = User::factory()->create();
        $family = Family::factory()->create();

        $response = $this->actingAs($user)
            ->view('layouts.app', compact('family'));

        $response->assertSee('Keuangan');
        $response->assertSee(route('families.finance.index', $family), false);
    }

    public function test_auth_layout_renders_brand_and_login_route(): void
    {
        $response = $this->view('layouts.auth');

        $response->assertSee('FamilyHub');
        $response->assertSee(route('login'), false);
    }

    public function test_login_page_uses_auth_layout_and_preserves_login_form(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('id="main-content"', false);
        $response->assertSee('action="'.route('login').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="remember"', false);
        $response->assertSee(route('register'), false);
    }

    public function test_register_page_uses_auth_layout_and_preserves_registration_form(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('id="main-content"', false);
        $response->assertSee('action="'.route('register').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
        $response->assertSee(route('login'), false);
    }
}
