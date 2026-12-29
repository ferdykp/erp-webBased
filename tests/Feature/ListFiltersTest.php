<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Support\ListFilters;
use Illuminate\Http\Request;
use Tests\Support\NonDestructiveDatabase;
use Tests\TestCase;

class ListFiltersTest extends TestCase
{
    use NonDestructiveDatabase;

    public function test_search_escapes_wildcards_and_dates_ignore_invalid_values(): void
    {
        Admin::create(['name' => '100% Ops', 'email' => 'pct@example.test', 'password' => bcrypt('x'), 'role' => 'manager']);
        Admin::create(['name' => '100 Ops', 'email' => 'plain@example.test', 'password' => bcrypt('x'), 'role' => 'production']);

        $names = fn (array $query) => ListFilters::dates(
            ListFilters::search(Admin::query(), ListFilters::term(Request::create('/', 'GET', $query)), ['name']),
            Request::create('/', 'GET', $query)
        )->pluck('name')->all();

        $this->assertSame(['100% Ops'], $names(['search' => '100%']));
        $this->assertCount(2, $names(['search' => '100', 'from' => '2026-02-31', 'to' => 'not-a-date']));
        $this->assertSame([], $names(['search' => '100', 'from' => now()->addDay()->toDateString()]));
        $this->assertCount(1, ListFilters::exact(Admin::query(), 'manager', ['manager'], 'role')->get());
        $this->assertCount(2, ListFilters::exact(Admin::query(), 'superadmin;--', ['manager'], 'role')->get());
        $this->assertCount(2, ListFilters::exact(Admin::query(), ['manager'], ['manager'], 'role')->get());
    }

    public function test_every_list_page_renders_with_filters_applied(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAs(Admin::create(['name' => 'Lists', 'email' => 'lists@example.test',
            'password' => bcrypt('x'), 'role' => 'superadmin']), 'admin');
        $filters = ['search' => 'a%_', 'status' => 'completed', 'from' => '2020-01-01', 'to' => '2030-12-31'];

        // One populated row per list so row markup renders too.
        $line = \App\Models\ProductionLine::create(['name' => 'Line One']);
        $user = \App\Models\User::create(['username' => 'rows', 'email' => 'rows@example.test', 'password' => 'x', 'role' => 'customer']);
        $customer = \App\Models\Customer::create(['user_id' => $user->id, 'company_name' => 'Rows Co', 'email' => $user->email, 'profile_completed' => true, 'status' => 'active']);
        $booking = \App\Models\Booking::create(['booking_code' => 'ROW-1', 'booking_type' => 'regular', 'customer_id' => $customer->id,
            'user_id' => $user->id, 'status' => 'approved', 'payment_status' => 'unpaid', 'qr_token' => 'qr-row', 'arrival_time' => now()]);
        $booking->products()->create(['product_name' => 'Row Product', 'product_type' => 'Food', 'quantity' => 10, 'unit' => 'box',
            'dmin' => 1, 'dmax' => 5, 'dimension_pack' => '10x20x30', 'density_gross' => 0.001, 'density_nett' => 0.001]);
        $booking->batches()->create(['batch_number' => 1, 'quantity' => 10, 'unit' => 'box', 'status' => 'waiting', 'production_line_id' => $line->id]);
        \App\Models\ProductTest::create(['test_code' => 'PT-ROW', 'sample_name' => 'Row Sample', 'status' => 'parameter_pending', 'production_line_id' => $line->id]);
        \App\Models\Porter::create(['name' => 'Row Porter', 'is_active' => true]);
        \App\Models\WarehousePic::create(['name' => 'Row PIC', 'email' => 'pic@example.test', 'is_active' => true]);

        foreach ([
            '/admin/bookings' => 'ROW-1', '/admin/product-testing' => 'PT-ROW',
            '/admin/customerList' => 'Rows Co', '/admin/porters' => 'Row Porter', '/admin/warehouse-pics' => 'Row PIC',
            '/admin/production-lines' => 'Line One', '/admin/dosimeter' => 'ROW-1',
            '/admin/business' => 'Rows Co',
        ] as $path => $text) {
            $this->get($path)->assertOk()->assertSee($text);
            $this->get($path.'?search='.urlencode($text))->assertOk()->assertSee($text);
        }

        foreach ([
            '/admin/bookings' => ['view' => 'progress'],
            '/admin/product-testing' => ['line' => '1'],
            '/admin/customerList' => ['profile' => 'complete'],
            '/admin/porters' => ['status' => 'active'],
            '/admin/warehouse-pics' => ['status' => 'inactive'],
            '/admin/profile/list' => ['role' => 'manager'],
            '/admin/production-lines' => [],
            '/admin/dosimeter' => [],
            '/admin/ebeam-weekly' => [],
            '/admin/trash' => ['type' => Admin::class],
            '/admin/operational-audit' => ['subject' => 'x'],
            '/admin/business' => ['status' => 'active'],
        ] as $path => $extra) {
            $this->get($path.'?'.http_build_query($extra + $filters))
                ->assertOk()->assertSee('data-list-table', false)->assertSee('data-list-filters', false);
        }
    }

    public function test_superseded_list_urls_redirect_to_their_replacement(): void
    {
        $this->actingAs(Admin::create(['name' => 'Old links', 'email' => 'old@example.test',
            'password' => bcrypt('x'), 'role' => 'superadmin']), 'admin');
        $this->get('/admin/orders?search=ROW')->assertRedirect(route('admin.bookings', ['search' => 'ROW']));
        foreach (['/admin/production', '/admin/production/batch-queue', '/admin/production/offline'] as $old) {
            $this->get($old)->assertRedirect(route('admin.workspace.production-board'));
        }
    }

    public function test_customer_lists_render_with_filters_applied(): void
    {
        $this->withoutExceptionHandling();
        $user = \App\Models\User::create(['username' => 'lists', 'email' => 'lists-customer@example.test',
            'password' => 'x', 'role' => 'customer']);
        $user->customer()->create(['company_name' => 'Lists Co', 'email' => $user->email,
            'profile_completed' => true, 'status' => 'active']);
        $this->actingAs($user, 'customer');

        $booking = \App\Models\Booking::create(['booking_code' => 'CUST-1', 'booking_type' => 'regular', 'customer_id' => $user->customer->id,
            'user_id' => $user->id, 'status' => 'pending', 'payment_status' => 'unpaid', 'qr_token' => 'qr-cust', 'arrival_time' => now()]);
        $booking->products()->create(['product_name' => 'Summary Product', 'product_type' => 'Food', 'dimension_pack' => '1x1x1', 'density_gross' => 0.001, 'density_nett' => 0.001, 'quantity' => 4, 'unit' => 'box', 'dmin' => 1, 'dmax' => 2]);
        // Read-only summary (not the order wizard) with progress reached so far.
        $this->get('/customer/booking/'.$booking->id)->assertOk()
            ->assertSee(['CUST-1', 'Summary Product', 'Goods Received', 'Order progress'])
            ->assertDontSee('Verify & Payment');
        $this->get('/customer/dashboard')->assertSee('Goods Received');

        foreach (['/customer/dashboard', '/customer/history'] as $path) {
            $this->get($path.'?search=x&status=pending&from=2020-01-01&to=2030-12-31')
                ->assertOk()->assertSee('data-list-table', false);
        }
    }
}
