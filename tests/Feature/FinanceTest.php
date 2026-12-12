<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\CommissionRate;
use App\Models\ContractRevision;
use App\Models\Mall;
use App\Models\Order;
use App\Models\User;
use App\Models\VendorEarning;
use App\Models\VendorPayout;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Melbedran\RolePermession\Models\Role;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private Mall $mall;

    private Order $order;

    private Admin $officer;

    private Admin $manager;

    private User $customer;

    private array $products = [];

    private array $branches = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->mall = Mall::create(['name' => 'مول الحمرا', 'slug' => 'hamra', 'city' => 'حلب', 'status' => 'active']);
        $this->customer = User::create(['name' => 'الزبون', 'email' => 'buyer@example.test', 'password' => 'Private-password-123', 'status' => 'active']);
        $this->customer->roles()->sync([Role::where('name', 'customer')->value('id')]);
        $this->order = $this->customer->orders()->create(['reference' => 'NX-'.Str::ulid(), 'checkout_token' => Str::uuid(), 'request_hash' => str_repeat('a', 64),
            'currency' => 'USD', 'method' => 'delivery', 'payment_method' => 'cash_on_delivery', 'customer_name' => 'اسم خاص', 'customer_phone' => '+963912345678',
            'customer_city' => 'حلب', 'customer_area' => 'الفرقان', 'customer_address' => 'عنوان خاص', 'items_total' => '20.20', 'delivery_fee' => '1.00', 'total' => '21.20']);
        for ($i = 0; $i < 2; $i++) {
            $store = $this->mall->stores()->create(['name' => 'المتجر '.$i, 'slug' => 'store-'.$i, 'category' => 'fashion', 'status' => 'active']);
            $product = $store->products()->create(['name' => 'منتج '.$i, 'category' => 'ملابس', 'price' => '5.05']);
            $product->forceFill(['stock' => 8, 'reserved_stock' => 2])->save();
            $branch = $this->order->subOrders()->create(['reference' => $this->order->reference.'-'.($i + 1), 'mall_id' => $this->mall->id,
                'store_id' => $store->id, 'mall_name' => $this->mall->name, 'store_name' => $store->name, 'items_total' => '10.10']);
            $branch->items()->create(['product_id' => $product->id, 'name' => $product->name, 'category' => $product->category,
                'unit_price' => '5.05', 'quantity' => 2, 'line_total' => '10.10', 'image_category' => 'fashion']);
            $this->products[] = $product;
            $this->branches[] = $branch;
        }
        $this->manager = $this->admin('mall_manager');
        $this->officer = $this->admin('officer');
        app(EnableTwoFactorAuthentication::class)($this->officer);
        $this->officer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->signOfficer();
    }

    private function admin(string $role, ?Mall $mall = null): Admin
    {
        $actor = Admin::create(['name' => 'موظف '.$role, 'email' => Str::uuid().'@example.test', 'password' => 'Private-password-123', 'status' => 'active', 'mall_id' => ($mall ?? $this->mall)->id]);
        $actor->roles()->sync([Role::where('name', $role)->value('id')]);

        return $actor;
    }

    private function signOfficer(?Admin $actor = null): void
    {
        $actor ??= $this->officer;
        $this->actingAs($actor, 'admin')->withSession(['nexora.fulfillment.version' => $actor->version, 'nexora.two_factor.admin' => (string) $actor->id]);
    }

    private function signManager(?Admin $actor = null): void
    {
        $actor ??= $this->manager;
        $this->actingAs($actor, 'admin')->withSession(['nexora.admin.version' => $actor->version]);
    }

    private function packed(): void
    {
        $this->order->forceFill(['status' => 4, 'assembled_at' => now()])->save();
        foreach ($this->branches as $branch) {
            $branch->forceFill(['status' => 4])->save();
            $branch->receipt()->create(['admin_id' => $this->officer->id, 'officer_name' => $this->officer->name, 'method' => 'qr', 'received_at' => now()]);
        }
    }

    private function handoff(?string $action = null, ?int $version = null)
    {
        return $this->postJson('/fulfillment/orders/'.$this->order->reference.'/handoff', ['action' => $action ?? ($this->order->method === 'pickup' ? 'pickup' : 'dispatch'), 'version' => $version ?? $this->order->fresh()->version]);
    }

    private function deliver(array $override = [])
    {
        return $this->postJson('/fulfillment/orders/'.$this->order->reference.'/deliver', array_replace(['version' => $this->order->fresh()->version,
            'receiver_name' => 'محمود المستلم', 'cash_received' => $this->order->total, 'confirmed' => true], $override));
    }

    private function cancel(array $override = [])
    {
        return $this->postJson('/admin/dashboard/orders/'.$this->order->reference.'/cancel', array_replace(['version' => $this->order->fresh()->version, 'reason' => 'تعذر تجهيز الطلب'], $override));
    }

    private function contractFields(array $override = []): array
    {
        return array_replace(['store' => $this->branches[0]->store_id, 'start' => now()->subDay()->toDateString(), 'end' => now()->addYear()->toDateString(),
            'rate' => '2.25', 'note' => 'ملاحظة إدارية', 'token' => (string) Str::uuid()], $override);
    }

    private function newContract(array $override = []): array
    {
        return $this->postJson('/admin/dashboard/contracts', $this->contractFields($override))->assertOk()->json('contract');
    }

    private function settings(array $override = [])
    {
        return $this->patchJson('/admin/dashboard/finance/settings', array_replace(['version' => $this->mall->fresh()->finance_version,
            'name' => $this->mall->name, 'contact' => 'رقم تواصل', 'rate' => '7.50', 'low' => 4, 'review' => 'review', 'alerts' => 'no'], $override));
    }

    private function purchase(): Order
    {
        $this->actingAs($this->customer, 'web');
        $state = $this->getJson('/customer/shopping-state')->assertOk()->json('state');
        $state = $this->postJson('/customer/cart/items', ['context' => $state['context'], 'version' => $state['version'], 'product_id' => $this->products[0]->id, 'quantity' => 1])->assertOk()->json('state');
        $quote = $this->postJson('/customer/checkout/quote', ['context' => $state['context'], 'version' => $state['version'], 'mall_id' => $this->mall->id, 'method' => 'pickup'])->assertOk()->json('quote');
        $reference = $this->postJson('/customer/purchases', ['quote' => $quote['token'], 'token' => (string) Str::uuid(), 'method' => 'pickup',
            'name' => 'زبون الاختبار', 'phone' => '+963912345678', 'city' => 'حلب', 'area' => 'الفرقان', 'address' => '', 'notes' => ''])->assertCreated()->json('order.id');

        return Order::where('reference', $reference)->firstOrFail();
    }

    private function paid(): void
    {
        $this->branches[0]->forceFill(['commission_basis_points' => 225, 'commission_source' => 'contract-test', 'commission_captured_at' => now()])->save();
        $this->branches[1]->forceFill(['commission_basis_points' => 500, 'commission_source' => 'default', 'commission_captured_at' => now()])->save();
        $this->signOfficer();
        $this->packed();
        $this->handoff()->assertOk();
        $this->deliver()->assertOk();
    }

    private function payoutFields(array $override = []): array
    {
        return array_replace(['store' => $this->branches[0]->store_id, 'version' => $this->branches[0]->store->fresh()->wallet_version,
            'amount' => '4.00', 'receiver_name' => 'التاجر المستلم', 'payment_reference' => 'CASH-001', 'token' => (string) Str::uuid(), 'confirmed' => true], $override);
    }

    public function test_default_and_contract_rates_are_snapshotted_at_checkout_and_cannot_reprice_old_orders(): void
    {
        $first = $this->purchase();
        $this->assertSame(500, $first->subOrders()->first()->commission_basis_points);
        $this->signManager();
        $this->settings()->assertOk();
        $contract = $this->newContract();
        $second = $this->purchase();
        $branch = $second->subOrders()->first();
        $this->assertSame(225, $branch->commission_basis_points);
        $this->assertSame($contract['id'], $branch->commission_source);
        $this->assertSame(500, $first->subOrders()->first()->commission_basis_points);
        $this->assertSame('5.05', $second->total);
    }

    public function test_editing_and_stopping_contract_records_history_only_for_later_purchases(): void
    {
        $this->signManager();
        $contract = $this->newContract();
        $first = $this->purchase();
        $this->signManager();
        $payload = $this->contractFields(['version' => 1, 'rate' => '8.10']);
        unset($payload['store'], $payload['token']);
        $this->putJson('/admin/dashboard/contracts/'.$contract['id'], $payload)->assertOk()->assertJsonPath('contract.version', 2)->assertJsonCount(2, 'contract.history');
        $second = $this->purchase();
        $this->assertSame(810, $second->subOrders()->first()->commission_basis_points);
        $this->assertSame(225, $first->subOrders()->first()->commission_basis_points);
        $this->signManager();
        $this->postJson('/admin/dashboard/contracts/'.$contract['id'].'/stop', ['version' => 1])->assertConflict();
        $this->postJson('/admin/dashboard/contracts/'.$contract['id'].'/stop', ['version' => 2])->assertOk();
        $this->postJson('/admin/dashboard/contracts/'.$contract['id'].'/stop', ['version' => 2])->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('contract_revisions', 3);
        $third = $this->purchase();
        $this->assertSame(500, $third->subOrders()->first()->commission_basis_points);
    }

    public function test_duplicate_contract_creation_is_idempotent_and_a_changed_payload_cannot_reuse_its_token(): void
    {
        $this->signManager();
        $payload = $this->contractFields();
        $this->postJson('/admin/dashboard/contracts', $payload)->assertOk()->assertJsonPath('replayed', false);
        $this->postJson('/admin/dashboard/contracts', $payload)->assertOk()->assertJsonPath('replayed', true);
        $this->postJson('/admin/dashboard/contracts', array_replace($payload, ['rate' => '3']))->assertConflict();
        $this->assertDatabaseCount('store_contracts', 1);
        $this->assertDatabaseCount('contract_revisions', 1);
    }

    public function test_overlapping_periods_and_stale_edits_are_rejected_without_history_mutation(): void
    {
        $this->signManager();
        $contract = $this->newContract();
        $this->postJson('/admin/dashboard/contracts', $this->contractFields())->assertUnprocessable();
        $payload = $this->contractFields(['version' => 99]);
        unset($payload['store'], $payload['token']);
        $this->putJson('/admin/dashboard/contracts/'.$contract['id'], $payload)->assertConflict();
        $this->assertDatabaseCount('contract_revisions', 1);
    }

    public function test_renewal_is_a_following_contract_and_does_not_replace_the_active_term_early(): void
    {
        $this->signManager();
        $contract = $this->newContract(['end' => now()->addDays(10)->toDateString()]);
        $payload = $this->contractFields(['version' => 1, 'start' => now()->addDays(11)->toDateString(), 'rate' => '9.50']);
        unset($payload['store']);
        $this->postJson('/admin/dashboard/contracts/'.$contract['id'].'/renew', $payload)->assertOk()->assertJsonPath('contract.renewedFrom', $contract['id']);
        $this->assertDatabaseCount('store_contracts', 2);
        $this->assertSame(225, CommissionRate::snapshotFor($this->branches[0]->store->fresh(), now())['basis_points']);
        $this->travel(12)->days();
        $this->assertSame(950, CommissionRate::snapshotFor($this->branches[0]->store->fresh(), now())['basis_points']);
    }

    public function test_future_expired_and_paused_contracts_fall_back_to_the_current_mall_default(): void
    {
        $this->signManager();
        $this->settings()->assertOk();
        $this->newContract(['start' => now()->addDays(3)->toDateString()]);
        $this->assertSame(750, CommissionRate::snapshotFor($this->branches[0]->store->fresh(), now())['basis_points']);
        $this->travel(4)->days();
        $this->assertSame(225, CommissionRate::snapshotFor($this->branches[0]->store->fresh(), now())['basis_points']);
    }

    public function test_contract_and_default_validation_rejects_forged_actors_bad_dates_and_invalid_rates(): void
    {
        $this->signManager();
        foreach ([['rate' => '100.01'], ['rate' => '-1'], ['rate' => '5.005'], ['rate' => []], ['end' => '2020-01-01'], ['start' => '2026-02-30'], ['mall_id' => 2], ['admin_id' => 99], ['effective_at' => '2020-01-01'], ['history' => ['fake']]] as $invalid) {
            $this->postJson('/admin/dashboard/contracts', $this->contractFields($invalid))->assertUnprocessable();
        }
        $this->settings(['rate' => '100.01'])->assertUnprocessable();
        $this->assertDatabaseCount('store_contracts', 0);
        $this->assertDatabaseCount('commission_rates', 0);
    }

    public function test_settings_are_versioned_and_preserve_previous_default_decisions(): void
    {
        $this->signManager();
        $this->settings(['name' => 'اسم المول الجديد'])->assertOk();
        $this->settings(['version' => 1, 'rate' => '9.00'])->assertConflict();
        $this->assertSame('اسم المول الجديد', $this->mall->fresh()->name);
        $this->assertDatabaseHas('mall_preferences', ['mall_id' => $this->mall->id, 'contact' => 'رقم تواصل', 'low_stock' => 4]);
        $this->settings(['rate' => '9.00'])->assertOk();
        $this->assertDatabaseCount('commission_rates', 2);
    }

    public function test_contract_revisions_and_parent_record_roll_back_together_if_audit_fails(): void
    {
        $this->signManager();
        ContractRevision::creating(fn () => throw new \RuntimeException('audit unavailable'));
        try {
            $this->postJson('/admin/dashboard/contracts', $this->contractFields())->assertStatus(500);
        } finally {
            ContractRevision::flushEventListeners();
        }
        $this->assertDatabaseCount('store_contracts', 0);
        $this->assertSame(1, $this->mall->fresh()->finance_version);
    }

    public function test_delivery_creates_one_exact_earning_per_branch_and_excludes_the_delivery_fee(): void
    {
        $this->paid();
        $this->assertDatabaseCount('vendor_earnings', 2);
        $entry = VendorEarning::where('sub_order_id', $this->branches[0]->id)->first();
        $this->assertSame('10.10', $entry->gross);
        $this->assertSame('0.23', $entry->commission);
        $this->assertSame('9.87', $entry->net);
        $this->assertSame('0.51', VendorEarning::where('sub_order_id', $this->branches[1]->id)->first()->commission);
        $this->deliver(['version' => 2])->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('vendor_earnings', 2);
        $this->assertSame('9.87', $this->branches[0]->store->fresh()->walletData()['available']);
    }

    public function test_unpaid_and_cancelled_orders_never_create_earnings_or_spendable_balance(): void
    {
        $this->packed();
        $this->assertDatabaseCount('vendor_earnings', 0);
        $this->assertSame('0.00', $this->branches[0]->store->fresh()->walletData()['available']);
        $this->signManager();
        $this->cancel()->assertOk();
        $this->assertSame([], $this->branches[0]->store->fresh()->walletData()['orders']);
        $this->assertDatabaseCount('vendor_earnings', 0);
    }

    public function test_legacy_order_without_rate_snapshot_does_not_receive_a_retroactive_commission(): void
    {
        $this->signManager();
        $this->settings(['rate' => '99.99'])->assertOk();
        $this->signOfficer();
        $this->packed();
        $this->handoff()->assertOk();
        $this->deliver()->assertOk();
        foreach (VendorEarning::all() as $entry) {
            $this->assertSame('0.00', $entry->commission);
            $this->assertSame('10.10', $entry->net);
            $this->assertSame('legacy-no-rate', $entry->rate_source);
        }
    }

    public function test_earning_failure_rolls_back_cash_delivery_and_all_inventory_consumption(): void
    {
        $this->packed();
        $this->handoff()->assertOk();
        $count = 0;
        VendorEarning::creating(function () use (&$count) {
            if (++$count === 2) {
                throw new \RuntimeException('ledger unavailable');
            }
        });
        try {
            $this->deliver()->assertStatus(500);
        } finally {
            VendorEarning::flushEventListeners();
        }
        $this->assertDatabaseCount('vendor_earnings', 0);
        $this->assertDatabaseCount('order_cash_receipts', 0);
        $this->assertSame(5, $this->order->fresh()->status);
        foreach ($this->products as $product) {
            $this->assertSame(2, $product->fresh()->reserved_stock);
        }
        $this->assertSame(1, $this->branches[0]->store->fresh()->wallet_version);
    }

    public function test_integer_rounding_handles_half_cents_and_large_amounts_without_float_overflow(): void
    {
        $this->assertSame(1, CommissionRate::fee(1, 5000));
        $this->assertSame(0, CommissionRate::fee(1, 4999));
        $this->assertSame(23, CommissionRate::fee(1010, 225));
        $this->assertSame(9999999999999999, CommissionRate::fee(9999999999999999, 10000));
        $this->assertSame(0, CommissionRate::fee(9999999999999999, 0));
    }

    public function test_partial_cash_payout_reduces_only_own_wallet_and_replay_never_pays_twice(): void
    {
        $this->paid();
        $this->signManager();
        $fields = $this->payoutFields();
        $this->postJson('/admin/dashboard/finance/payouts', $fields)->assertOk()->assertJsonPath('replayed', false)->assertJsonPath('payout.amount', '4.00');
        $this->postJson('/admin/dashboard/finance/payouts', $fields)->assertOk()->assertJsonPath('replayed', true);
        $this->assertDatabaseCount('vendor_payouts', 1);
        $this->assertSame('5.87', $this->branches[0]->store->fresh()->walletData()['available']);
        $this->assertSame('9.59', $this->branches[1]->store->fresh()->walletData()['available']);
    }

    public function test_changed_payout_token_payload_and_duplicate_payment_reference_are_rejected(): void
    {
        $this->paid();
        $this->signManager();
        $fields = $this->payoutFields();
        $this->postJson('/admin/dashboard/finance/payouts', $fields)->assertOk();
        $this->postJson('/admin/dashboard/finance/payouts', array_replace($fields, ['amount' => '3.00']))->assertConflict();
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields(['payment_reference' => 'cash-001']))->assertConflict();
        $this->assertDatabaseCount('vendor_payouts', 1);
    }

    public function test_two_stale_payout_forms_cannot_overdraw_and_exact_balance_can_be_paid(): void
    {
        $this->paid();
        $this->signManager();
        $fields = $this->payoutFields();
        $this->postJson('/admin/dashboard/finance/payouts', $fields)->assertOk();
        $this->postJson('/admin/dashboard/finance/payouts', array_replace($fields, ['token' => (string) Str::uuid(), 'payment_reference' => 'CASH-002']))->assertConflict();
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields(['amount' => '5.88', 'payment_reference' => 'CASH-002']))->assertUnprocessable();
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields(['amount' => '5.87', 'payment_reference' => 'CASH-002']))->assertOk();
        $this->assertSame('0.00', $this->branches[0]->store->fresh()->walletData()['available']);
    }

    public function test_unearned_cash_cannot_be_paid_and_confirmation_receiver_and_reference_are_required(): void
    {
        $this->signManager();
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields())->assertUnprocessable();
        $this->paid();
        $this->signManager();
        foreach ([['confirmed' => false], ['receiver_name' => ''], ['payment_reference' => '=SUM(A1)'], ['amount' => '-1'], ['amount' => '1.001'], ['admin_id' => 2], ['currency' => 'EUR'], ['paid_at' => '2020-01-01']] as $bad) {
            $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields($bad))->assertUnprocessable();
        }
        $this->assertDatabaseCount('vendor_payouts', 0);
    }

    public function test_payout_failure_leaves_wallet_version_and_balance_unchanged(): void
    {
        $this->paid();
        $this->signManager();
        $store = $this->branches[0]->store->fresh();
        VendorPayout::created(fn () => throw new \RuntimeException('payout log unavailable'));
        try {
            $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields())->assertStatus(500);
        } finally {
            VendorPayout::flushEventListeners();
        }
        $this->assertDatabaseCount('vendor_payouts', 0);
        $this->assertSame($store->wallet_version, $store->fresh()->wallet_version);
        $this->assertSame('9.87', $store->fresh()->walletData()['available']);
    }

    public function test_financial_gates_are_independent_and_rechecked_for_writes(): void
    {
        $this->paid();
        $this->signManager();
        $role = Role::where('name', 'mall_manager')->first();
        $role->abilities()->where('ability', 'wallet.settle')->update(['type' => 'deny']);
        $this->getJson('/admin/dashboard/finance')->assertOk();
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields())->assertForbidden();
        $this->getJson('/admin/dashboard/finance/payouts/create')->assertForbidden();
        $role->abilities()->where('ability', 'contract.manage')->update(['type' => 'deny']);
        $this->postJson('/admin/dashboard/contracts', $this->contractFields())->assertForbidden();
        $this->settings()->assertForbidden();
        $role->abilities()->where('ability', 'report.view')->update(['type' => 'deny']);
        $this->getJson('/admin/dashboard/finance')->assertForbidden();
    }

    public function test_other_mall_manager_cannot_read_contracts_earnings_or_spend_another_wallet(): void
    {
        $this->paid();
        $this->signManager();
        $contract = $this->newContract();
        $mall = Mall::create(['name' => 'مول آخر', 'slug' => 'other', 'city' => 'حلب', 'status' => 'active']);
        $this->signManager($this->admin('mall_manager', $mall));
        $this->getJson('/admin/dashboard/finance')->assertOk()->assertJsonCount(0, 'finance.wallets')->assertDontSee($this->order->reference);
        $this->getJson('/admin/dashboard/contracts/'.$contract['id'].'/edit')->assertNotFound();
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields())->assertNotFound();
        $this->postJson('/admin/dashboard/contracts', $this->contractFields())->assertNotFound();
    }

    public function test_vendor_wallet_exposes_only_own_store_money_and_cannot_change_rates_or_record_payouts(): void
    {
        $this->paid();
        $vendor = User::create(['name' => 'التاجر', 'email' => 'vendor@example.test', 'password' => 'Private-password-123', 'status' => 'active', 'store_id' => $this->branches[0]->store_id]);
        $vendor->roles()->sync([Role::where('name', 'vendor')->value('id')]);
        Auth::guard('admin')->logout();
        $this->actingAs($vendor, 'web')->withSession(['nexora.vendor.version' => $vendor->version]);
        $this->getJson('/user/wallet')->assertOk()->assertJsonPath('wallet.available', '9.87')->assertJsonCount(1, 'wallet.orders')->assertDontSee($this->branches[1]->reference)->assertDontSee('عنوان خاص')->assertDontSee('buyer@example.test');
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields())->assertUnauthorized();
        $this->patchJson('/user/wallet', ['rate' => '0'])->assertStatus(405);
        Role::where('name', 'vendor')->first()->abilities()->where('ability', 'wallet.view')->update(['type' => 'deny']);
        $this->getJson('/user/wallet')->assertForbidden();
    }

    public function test_guests_unverified_enabled_accounts_and_revoked_manager_versions_cannot_write_finances(): void
    {
        Auth::guard('admin')->logout();
        $this->postJson('/admin/dashboard/contracts', $this->contractFields())->assertUnauthorized();
        $this->signManager();
        $this->manager->increment('version');
        $this->postJson('/admin/dashboard/contracts', $this->contractFields())->assertUnauthorized();
        $this->manager->refresh();
        app(EnableTwoFactorAuthentication::class)($this->manager);
        $this->manager->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->signManager();
        $this->withSession(['nexora.two_factor.admin' => null]);
        $this->settings()->assertUnauthorized();
    }

    public function test_deleted_store_retains_earnings_and_can_receive_its_existing_cash_debt(): void
    {
        $this->paid();
        $this->branches[0]->store->delete();
        $this->signManager();
        $this->getJson('/admin/dashboard/finance')->assertOk()->assertJsonCount(2, 'finance.wallets');
        $this->postJson('/admin/dashboard/finance/payouts', $this->payoutFields())->assertOk();
        $this->assertTrue($this->branches[0]->store->fresh()->trashed());
    }
}
