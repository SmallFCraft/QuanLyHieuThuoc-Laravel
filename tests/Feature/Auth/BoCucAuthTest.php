<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoCucAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_chi_dang_nhap_va_dang_ky_hien_thi_khung_anh(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="auth-visual"', false)
                ->assertSee('auth-pharmacy.webp')
                ->assertSee('name="_token"', false);
        }

        foreach (['/forgot-password', '/reset-password/example-token'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('class="auth-visual"', false);
        }
    }

    public function test_loi_dang_nhap_giu_email_nhung_khong_lo_mat_khau(): void
    {
        $this->from('/login')->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'never-render-this-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->get('/login')
            ->assertOk()
            ->assertSee('value="missing@example.com"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('id="email-error"', false)
            ->assertDontSee('never-render-this-password');
    }
}
