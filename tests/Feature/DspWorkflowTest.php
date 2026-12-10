<?php

namespace Tests\Feature;

use App\Livewire\CustomerDirectory;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DspWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_sales_can_register_a_customer_through_the_livewire_directory(): void
    {
        $sales = User::where('email', 'sales@dsp.local')->firstOrFail();

        Livewire::actingAs($sales)->test(CustomerDirectory::class)
            ->call('create')
            ->set('name', 'New Pharmacy')
            ->set('phone', '0800000002')
            ->set('email', 'new@example.test')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'name' => 'New Pharmacy',
            'phone' => '0800000002',
            'salesperson_id' => $sales->id,
        ]);
    }

    public function test_sales_cannot_access_approval_queue(): void
    {
        $sales = User::where('email', 'sales@dsp.local')->firstOrFail();

        $this->actingAs($sales)->get('/approvals')->assertForbidden();
    }

    public function test_order_total_uses_catalog_price_and_manager_approval_is_separate(): void
    {
        $sales = User::where('email', 'sales@dsp.local')->firstOrFail();
        $managerRole = Role::where('name', 'Manager')->firstOrFail();
        $manager = User::factory()->create(['role_id' => $managerRole->id, 'department' => 'Sales']);
        $customer = Customer::where('code', 'CUS-DEMO-001')->firstOrFail();
        $product = Product::create([
            'sku' => 'TEST-PRICE-001',
            'name' => 'Precise price test',
            'unit_price' => '12.34',
            'unit' => 'box',
            'is_active' => true,
        ]);

        $workflow = app(OrderWorkflowService::class);
        $order = $workflow->submit($sales, [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => '1.250']],
        ]);

        $this->assertSame('15.43', $order->total);
        $this->assertSame('12.34', $order->items()->firstOrFail()->unit_price);
        $this->assertSame('15.43', $order->items()->firstOrFail()->line_total);

        try {
            $workflow->decide($sales, $order, 'approved', 'Attempted self-approval');
            $this->fail('Sales should not have approval authority.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $approved = $workflow->decide($manager, $order, 'approved', 'Reviewed');
        $this->assertSame('approved', $approved->status);
        $this->assertDatabaseHas('order_approval_history', [
            'order_id' => $order->id,
            'user_id' => $manager->id,
            'action' => 'approved',
        ]);
    }

    public function test_accounting_cannot_review_an_unapproved_order(): void
    {
        $sales = User::where('email', 'sales@dsp.local')->firstOrFail();
        $accounting = User::factory()->create([
            'role_id' => Role::where('name', 'Accounting')->value('id'),
            'department' => 'Accounting',
        ]);
        $customer = Customer::where('code', 'CUS-DEMO-001')->firstOrFail();
        $product = Product::where('sku', 'DSP-DEMO-001')->firstOrFail();
        $order = app(OrderWorkflowService::class)->submit($sales, [
            'customer_id' => $customer->id,
            'ordered_at' => today()->toDateString(),
            'items' => [['product_id' => $product->id, 'quantity' => '1']],
        ]);

        $this->actingAs($accounting)->get('/accounting')->assertOk();
        $this->actingAs($accounting)->put('/accounting/'.$order->id, [
            'accounting_status' => 'cleared',
        ])->assertForbidden();

        $this->assertSame('pending', $order->fresh()->accounting_status);
    }
}
