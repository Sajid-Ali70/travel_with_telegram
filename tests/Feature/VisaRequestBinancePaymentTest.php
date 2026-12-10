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
                'enabled_payment_methods' => ['bank_transfer', 'binance_pay'],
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

        $this->post(route('travel.verify'), [
            'lookup_type' => 'reference',
            'lookup_value' => $reference,
        ])
            ->assertOk()
            ->assertSee('applicantPaymentMethod')
            ->assertSee('Select Payment Method')
            ->assertSee('Bank Transfer')
            ->assertSee('Binance Pay')
            ->assertSee('USD 85.00');
    }

    public function test_admin_can_enable_only_bank_transfer(): void
    {
        $visaRequestId = DB::table('app_visa_requests')->insertGetId([
            'reference_number' => 'BNK-' . Str::upper(Str::random(20)),
            'first_name' => 'Bank',
            'last_name' => 'Only Test',
            'status' => 'Visa Application Submitted',
            'issued_visa_document' => 'existing-approval-letter.pdf',
            'binance_pay_id' => 'old-binance-id',
            'binance_qr_code' => '/uploads/binance/old-qr.png',
            'binance_pay_fee' => '90.00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_logged_in' => true])
            ->postJson(route('admin.requests.update_status'), [
                'id' => $visaRequestId,
                'status' => 'Visa Approved from Embassy',
                'approval_agent_name' => 'Test Agent',
                'approval_agent_contact_number' => '123456789',
                'enabled_payment_methods' => ['bank_transfer'],
                'visa_fee' => '75.00',
                'visa_fee_currency' => 'EUR',
                'bank_name' => 'Example Bank',
                'account_number' => '123-456',
                'account_holder_name' => 'Travel Agency',
            ])
            ->assertOk();

        $this->assertDatabaseHas('app_visa_requests', [
            'id' => $visaRequestId,
            'bank_name' => 'Example Bank',
            'binance_pay_id' => null,
            'binance_qr_code' => null,
            'binance_pay_fee' => null,
        ]);
    }

    public function test_admin_can_enable_only_binance_pay(): void
    {
        $reference = 'BNO-' . Str::upper(Str::random(20));
        $visaRequestId = DB::table('app_visa_requests')->insertGetId([
            'reference_number' => $reference,
            'first_name' => 'Binance',
            'last_name' => 'Only Test',
            'status' => 'Visa Application Submitted',
            'issued_visa_document' => 'existing-approval-letter.pdf',
            'bank_name' => 'Old Bank',
            'account_number' => 'old-account',
            'account_holder_name' => 'Old Holder',
            'visa_fee' => '75.00',
            'visa_fee_currency' => 'EUR',
            'binance_qr_code' => '/uploads/binance/existing-qr.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_logged_in' => true])
            ->postJson(route('admin.requests.update_status'), [
                'id' => $visaRequestId,
                'status' => 'Visa Approved from Embassy',
                'approval_agent_name' => 'Test Agent',
                'approval_agent_contact_number' => '123456789',
                'enabled_payment_methods' => ['binance_pay'],
                'binance_pay_fee' => '85.00',
                'binance_pay_id' => '123456789',
            ])
            ->assertOk();

        $this->assertDatabaseHas('app_visa_requests', [
            'id' => $visaRequestId,
            'bank_name' => null,
            'account_number' => null,
            'account_holder_name' => null,
            'visa_fee' => null,
            'visa_fee_currency' => null,
            'binance_pay_fee' => '85.00',
            'binance_pay_id' => '123456789',
            'payment_method' => 'binance_pay',
        ]);

        $this->post(route('travel.verify'), [
            'lookup_type' => 'reference',
            'lookup_value' => $reference,
        ])
            ->assertOk()
            ->assertSee('applicantPaymentMethod')
            ->assertSee('Binance Pay')
            ->assertSee('USD 85.00')
            ->assertDontSee('value="bank_transfer"');
    }
}
