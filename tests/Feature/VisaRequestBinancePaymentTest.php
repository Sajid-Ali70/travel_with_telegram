<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class VisaRequestBinancePaymentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_approval_saves_both_payment_methods(): void
    {
        $this->withSession(['admin_logged_in' => true])
            ->postJson(route('admin.requests.update_status'), [])
            ->assertUnprocessable();

        $reference = 'BIN-' . Str::upper(Str::random(20));
        $visaRequestId = DB::table('app_visa_requests')->insertGetId([
            'reference_number' => $reference,
            'first_name' => 'Binance',
            'last_name' => 'Payment Test',
            'status' => 'Visa Application Submitted',
            'issued_visa_document' => 'existing-approval-letter.pdf',
            'binance_qr_code' => '/uploads/binance/test-qr.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_logged_in' => true])
            ->postJson(route('admin.requests.update_status'), [
                'id' => $visaRequestId,
                'status' => 'Visa Approved from Embassy',
                'approval_agent_name' => 'Test Agent',
                'approval_agent_contact_number' => '123456789',
                'visa_fee' => '75.00',
                'visa_fee_currency' => 'EUR',
                'bank_name' => 'Example Bank',
                'account_number' => '123-456',
                'account_holder_name' => 'Travel Agency',
                'binance_pay_fee' => '85.00',
                'binance_pay_id' => '123456789',
            ])
            ->assertOk()
            ->assertJson(['message' => 'Status updated']);

        $this->assertDatabaseHas('app_visa_requests', [
            'id' => $visaRequestId,
            'visa_fee_currency' => 'EUR',
            'bank_name' => 'Example Bank',
            'account_number' => '123-456',
            'account_holder_name' => 'Travel Agency',
            'binance_pay_fee' => '85.00',
            'binance_pay_id' => '123456789',
            'binance_qr_code' => '/uploads/binance/test-qr.png',
        ]);

        $this->get(route('travel.apply.success', $visaRequestId))
            ->assertOk()
            ->assertSee('successPaymentMethod')
            ->assertSee('Select Payment Method')
            ->assertSee('Bank Transfer')
            ->assertSee('Binance Pay')
            ->assertSee('USD 85.00');
    }
}
