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

    public function test_dang_nhap_va_dang_ky_co_lien_ket_ve_trang_chu(): void
    {
        foreach (['/login', '/register'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="auth-home"', false)
                ->assertSee('aria-label="' . __('messages.auth.home') . '"', false)
                ->assertSee(route('trang-chu'), false)
                ->assertSee(__('messages.auth.home'), false);
        }
    }

    public function test_slogan_cot_anh_luan_chuyen_qua_cac_cap_va_doc_duoc_khi_tat_js(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-auth-rotator', false)
            // Tất cả cặp đều nằm trong DOM: tắt JS vẫn đọc được, và screen reader
            // nghe một bản tĩnh riêng thay vì hai câu chồng nhau.
            ->assertSee(__('messages.auth.visual.pairs.0.headline'), false)
            ->assertSee(__('messages.auth.visual.pairs.1.headline'), false)
            ->assertSee(__('messages.auth.visual.pairs.2.headline'), false)
            ->assertSee('auth-visual-rotator-sr', false);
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
