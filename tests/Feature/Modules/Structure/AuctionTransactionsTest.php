<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Structure;

use App\Modules\Structure\Auction\Application\UseCases\CancelLot;
use App\Modules\Structure\Auction\Application\UseCases\CancelOrder;
use App\Modules\Structure\Auction\Application\UseCases\CreateLot;
use App\Modules\Structure\Auction\Application\UseCases\FulfillOrder;
use App\Modules\Structure\Auction\Application\UseCases\TakeClaim;
use App\Modules\Structure\Auction\Domain\Models\Auction;
use App\Modules\Structure\Auction\Domain\Models\AuctionClaim;
use App\Modules\Structure\Auction\Domain\Models\AuctionOrder;
use App\Modules\Structure\Infrastructure\Persistence\Models\Structure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesInventoryFixture;
use Tests\TestCase;

final class AuctionTransactionsTest extends TestCase
{
    use CreatesInventoryFixture;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->markTestSkipped('SQLite :memory: required.');
        }

        $this->createInventoryTables();
        (require database_path('migrations/2026_03_26_000001_create_auction_orders_table.php'))->up();
        Schema::table('share_items', fn (Blueprint $table) => $table->boolean('is_auction_sellable')->default(true));
        Schema::table('items', fn (Blueprint $table) => $table->integer('quiver_arrow_count')->default(0));
        Schema::create('auction_histories', function (Blueprint $table): void {
            $table->id();
            foreach (['buy_user_id', 'sell_user_id', 'structure_id', 'item_id', 'count', 'price'] as $column) {
                $table->unsignedBigInteger($column);
            }
            $table->timestamps();
        });
        Schema::create('auctions', function (Blueprint $table): void {
            $table->id();
            foreach (['user_id', 'structure_id', 'item_id', 'count', 'price'] as $column) {
                $table->unsignedBigInteger($column);
            }
            $table->boolean('is_anonymous')->default(false);
            $table->timestamps();
        });
        $this->seedInventoryFixture();
        DB::table('structures')->whereIn('id', [2, 3])->update(['location_id' => 1, 'type' => Structure::TYPE_AUCTION]);
    }

    public function test_partial_sale_creates_distinct_item_and_claim_can_be_taken_once(): void
    {
        $auction = Structure::findOrFail(2);
        DB::table('items')->where('id', 1)->update(['count_use' => 3, 'expires_at' => now()->addDay()]);
        $order = AuctionOrder::create(['user_id' => 2, 'structure_id' => 2, 'share_item_id' => 1, 'count' => 7, 'price' => 10]);

        $this->assertTrue(app(FulfillOrder::class)->execute($this->economyUser(), $auction, $order->id, 7)->ok);
        $claim = AuctionClaim::query()->sole();
        $this->assertNotSame(1, $claim->item_id);
        $this->assertDatabaseHas('backpacks', ['user_id' => 1, 'item_id' => 1, 'count' => 3]);
        $this->assertDatabaseHas('items', ['id' => $claim->item_id, 'count_use' => 3]);
        $this->assertEquals(DB::table('items')->where('id', 1)->value('expires_at'), $claim->item->getRawOriginal('expires_at'));

        $action = app(TakeClaim::class);
        $buyer = $this->economyUser(2);
        $this->assertFalse($action->execute($buyer, Structure::findOrFail(3), $claim->id)->ok);
        $this->assertTrue($action->execute($buyer, $auction, $claim->id)->ok);
        $this->assertFalse($action->execute($buyer, $auction, $claim->id)->ok);
        $this->assertDatabaseHas('backpacks', ['user_id' => 2, 'item_id' => $claim->item_id, 'count' => 7]);
    }

    public function test_cancelling_lot_and_order_checks_the_auction_and_refunds_only_once(): void
    {
        $auction = Structure::findOrFail(2);
        $otherAuction = Structure::findOrFail(3);
        $user = $this->economyUser();
        $this->assertTrue(app(CreateLot::class)->execute($user, $auction, 1, 7, 20, false)->ok);
        $lot = Auction::query()->sole();
        $this->assertNotSame(1, $lot->item_id);

        $action = app(CancelLot::class);
        $this->assertFalse($action->execute($user, $otherAuction, $lot->id)->ok);
        $this->assertTrue($action->execute($user, $auction, $lot->id)->ok);
        $this->assertFalse($action->execute($user, $auction, $lot->id)->ok);
        $this->assertDatabaseHas('backpacks', ['user_id' => 1, 'item_id' => 1, 'count' => 10]);

        $order = AuctionOrder::create(['user_id' => 1, 'structure_id' => 2, 'share_item_id' => 1, 'count' => 2, 'price' => 15]);
        $balance = $this->economyUser()->money;
        $action = app(CancelOrder::class);
        $this->assertFalse($action->execute($user, $otherAuction, $order->id)->ok);
        $this->assertTrue($action->execute($user, $auction, $order->id)->ok);
        $this->assertFalse($action->execute($user, $auction, $order->id)->ok);
        $this->assertEquals($balance + 30, $this->economyUser()->money);
    }
}
