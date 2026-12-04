<?php

namespace Tests\Feature;

use App\Mail\RecordActivityMail;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LowStockNotificationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Isolate inventory dependencies from unrelated MySQL-only legacy migrations.
        foreach (['0001_01_01_000000_create_users_table.php', '2026_06_20_000001_create_wims_tables.php', '2026_08_21_000001_create_access_neighbourhood_and_monthly_fee_tables.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        Schema::table('inventory_items', fn ($table) => $table->string('brand')->nullable());
        Mail::fake();
    }

    public function test_threshold_crossing_targets_only_active_inventory_personnel_and_rearms_after_restock(): void
    {
        $actor = User::factory()->create(['role' => 'admin']);
        $recipient = User::factory()->create(['role' => 'inventory']);
        User::factory()->create(['role' => 'inventory', 'is_active' => false]);
        User::factory()->create(['role' => 'inventory', 'email' => 'invalid']);
        User::factory()->create(['role' => 'homeowner']);
        $id = DB::table('inventory_items')->insertGetId([
            'sku' => 'CEM-0001', 'name' => 'Cement', 'unit' => 'bags', 'quantity' => 12, 'reorder_level' => 10,
        ]);
        $transact = fn ($type, $quantity) => app(StockService::class)->transact([
            'item_id' => $id, 'transaction_type' => $type, 'quantity' => $quantity,
        ], $actor->id);
        $transact('issue', 2);
        Mail::assertNothingQueued();
        $transact('adjust_out', 1);
        Mail::assertQueued(RecordActivityMail::class, 1);
        Mail::assertQueued(RecordActivityMail::class, fn ($mail) => $mail->hasTo($recipient->email)
            && $mail->details['Current stock'] === '9.00 bags' && $mail->afterCommit === true
            && str_contains($mail->render(), 'arrange replenishment'));
        $transact('issue', 2);
        $transact('return', 1);
        Mail::assertQueued(RecordActivityMail::class, 1);
        $transact('receive', 2);
        $transact('issue', 1);
        Mail::assertQueued(RecordActivityMail::class, 2);
        $this->assertDatabaseHas('inventory_items', ['id' => $id, 'quantity' => 9]);
    }

    public function test_new_item_below_minimum_notifies_but_zero_minimum_does_not(): void
    {
        $user = User::factory()->create(['role' => 'inventory']);
        $category = DB::table('categories')->insertGetId(['type' => 'inventory', 'name' => 'Cement']);
        $payload = ['name' => 'Cement', 'brand' => 'Test', 'category_id' => $category, 'unit' => 'bags', 'reorder_level' => 10, 'unit_cost' => 100];
        $this->actingAs($user)->post(route('inventory.items.store', [], false), $payload)->assertSessionHasNoErrors();
        Mail::assertQueued(RecordActivityMail::class, 1);
        $payload['reorder_level'] = 0;
        $this->post(route('inventory.items.store', [], false), $payload)->assertSessionHasNoErrors();
        Mail::assertQueued(RecordActivityMail::class, 1);
    }
}

