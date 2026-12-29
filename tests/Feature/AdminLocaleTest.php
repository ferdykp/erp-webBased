<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Support\Facades\Route;
use Tests\Support\NonDestructiveDatabase;
use Tests\TestCase;

class AdminLocaleTest extends TestCase
{
    use NonDestructiveDatabase;

    private function admin(): Admin
    {
        return Admin::create(['name' => 'Locale', 'email' => 'locale@example.test', 'password' => bcrypt('x'), 'role' => 'superadmin']);
    }

    public function test_admin_can_switch_between_indonesian_and_english(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->post('/locale', ['locale' => 'id'])->assertRedirect();
        $this->get('/admin/bookings')->assertOk()->assertSee('<html lang="id"', false)
            ->assertSee('Manajemen Pesanan')->assertSee('Terapkan');

        $this->post('/locale', ['locale' => 'en'])->assertRedirect();
        $this->get('/admin/bookings')->assertOk()->assertSee('Order Management')->assertDontSee('Manajemen Pesanan');

        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
    }

    public function test_every_admin_page_renders_in_indonesian(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAs($this->admin(), 'admin')->withSession(['locale' => 'id']);

        foreach (Route::getRoutes() as $route) {
            if (!in_array('GET', $route->methods()) || !str_starts_with($route->uri(), 'admin/')
                || str_contains($route->uri(), '{') || str_contains($route->uri(), 'password')
                || str_contains($route->uri(), 'generate-code') || str_contains($route->uri(), 'get-code-by-date')) {
                continue;
            }
            $this->assertContains($this->get('/'.$route->uri())->status(), [200, 301, 302], $route->uri());
        }
    }

    public function test_customer_portal_follows_the_chosen_language(): void
    {
        $this->post('/locale', ['locale' => 'id']);
        $this->get('/customer/login')->assertOk()->assertSee('<html lang="id"', false)->assertSee('Lupa kata sandi?');
        $this->post('/locale', ['locale' => 'en']);
        $this->get('/customer/login')->assertOk()->assertSee('<html lang="en"', false)->assertSee('Forgot password?');
    }

    public function test_customer_pages_and_validation_messages_render_in_indonesian(): void
    {
        $this->withoutExceptionHandling();
        $user = \App\Models\User::create(['username' => 'id-customer', 'email' => 'id-customer@example.test', 'password' => 'x', 'role' => 'customer']);
        $user->customer()->create(['company_name' => 'PT Uji', 'email' => $user->email, 'profile_completed' => true, 'status' => 'active']);
        $this->actingAs($user, 'customer')->withSession(['locale' => 'id']);
        foreach (['dashboard', 'history', 'profile', 'profile/edit', 'booking/create'] as $path) {
            $this->get('/customer/'.$path)->assertOk()->assertSee('<html lang="id"', false);
        }
        $this->get('/customer/dashboard')->assertSee('Riwayat Anda');
        $booking = \App\Models\Booking::create(['booking_code' => 'ID-PDF', 'booking_type' => 'regular', 'customer_id' => $user->customer->id,
            'user_id' => $user->id, 'status' => 'pending', 'payment_status' => 'unpaid', 'qr_token' => 'qr-id-pdf']);
        $booking->products()->create(['product_name' => 'PDF Product', 'product_type' => 'Food', 'dimension_pack' => '1x1x1',
            'density_gross' => 0.001, 'density_nett' => 0.001, 'quantity' => 1, 'unit' => 'box', 'dmin' => 1, 'dmax' => 2]);
        $this->get('/customer/booking/'.$booking->id.'/print')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->withExceptionHandling();
        $this->post('/admin/login', [])->assertSessionHasErrors(['email' => 'Email wajib diisi.']);
    }

    public function test_error_pages_use_the_default_language_outside_a_session(): void
    {
        config(['app.customer_locale' => 'id']);
        $this->get('/no-such-page')->assertNotFound()->assertSee('Halaman yang Anda cari tidak ada', false)->assertSee('Kembali ke Beranda');
    }

    public function test_official_documents_use_the_document_language(): void
    {
        $user = \App\Models\User::create(['username' => 'doc', 'email' => 'doc@example.test', 'password' => 'x', 'role' => 'customer']);
        $customer = \App\Models\Customer::create(['user_id' => $user->id, 'company_name' => 'Doc Co', 'email' => $user->email, 'profile_completed' => true, 'status' => 'active']);
        $booking = \App\Models\Booking::create(['booking_code' => 'DOC-1', 'booking_type' => 'regular', 'customer_id' => $customer->id,
            'user_id' => $user->id, 'status' => 'pending', 'payment_status' => 'unpaid', 'qr_token' => 'qr-doc', 'arrival_time' => now()]);
        $this->actingAs($this->admin(), 'admin')->withSession(['locale' => 'id']);

        $this->get('/admin/bookings')->assertSee('Manajemen Pesanan');
        $this->get(route('admin.bookings.invoice', $booking->id))->assertOk()
            ->assertSee('GOODS RECEIPT INVOICE')->assertDontSee('INVOICE PENERIMAAN BARANG');
    }
}
