<?php

namespace Tests\Feature;

use App\Models\{Admin, Booking, Customer, ProductionLine, User};
use Tests\Support\NonDestructiveDatabase;
use Tests\TestCase;

class FinishPageTest extends TestCase
{
    use NonDestructiveDatabase;

    public function test_finish_page_renders_a_done_batch_without_a_qa_record(): void
    {
        $user = User::create(['username' => 'fin', 'email' => 'fin@example.test', 'password' => 'x', 'role' => 'customer']);
        $customer = Customer::create(['user_id' => $user->id, 'company_name' => 'Finish Co', 'email' => $user->email, 'profile_completed' => true, 'status' => 'active']);
        $booking = Booking::create(['booking_code' => 'FIN-1', 'booking_type' => 'regular', 'customer_id' => $customer->id, 'user_id' => $user->id,
            'status' => 'completed', 'payment_status' => 'unpaid', 'qr_token' => 'qr-fin', 'arrival_time' => now()]);
        $booking->products()->create(['product_name' => 'Finish Product', 'product_type' => 'Food', 'dimension_pack' => '1x1x1',
            'density_gross' => 0.1, 'density_nett' => 0.1, 'quantity' => 5, 'unit' => 'box', 'dmin' => 1, 'dmax' => 5]);
        $booking->batches()->create(['batch_number' => 1, 'quantity' => 5, 'unit' => 'box', 'status' => 'done',
            'production_line_id' => ProductionLine::create(['name' => 'Line'])->id]);

        $this->actingAs(Admin::create(['name' => 'Fin', 'email' => 'fin-admin@example.test', 'password' => bcrypt('x'), 'role' => 'superadmin']), 'admin');
        $this->get('/admin/production/finish')->assertOk()->assertSee('FIN-1');
    }
}
