<?php

namespace Tests\Feature\Review;

use App\Models\CustomerEntity;
use App\Models\Review;
use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Modules\Review\Enums\ReviewStatus;
use Modules\Review\Services\ReviewService;
use Tests\TestCase;

class ReviewTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;
    private CustomerEntity $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->storeId = SysStore::query()->create([
            'code' => 'default',
            'code_order' => 'D',
            'host' => 'localhost',
            'store_name' => 'Loja Teste',
            'layout' => '1column',
            'is_default' => true,
        ])->store_id;

        $this->customer = CustomerEntity::query()->create([
            'customer_name' => 'Cliente Review',
            'customer_email' => 'review-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);

        // Entidades de review (product/brand) - garante que existam
        foreach (['product', 'brand'] as $code) {
            if (!DB::table('review_entity')->where('entity_code', $code)->exists()) {
                DB::table('review_entity')->insert(['entity_code' => $code]);
            }
        }
    }

    private function service(): ReviewService
    {
        return app(ReviewService::class);
    }

    /**
     * Cria um pedido do cliente com o produto informado
     */
    private function createPurchase(int $productId): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            $orderId = DB::table('sales_orders')->insertGetId([
                'store_id' => $this->storeId,
                'store_code' => 'D',
                'status_type' => 'processing',
                'status_label' => 'Processando',
                'status_code' => 'processing',
                'payment_method' => 'pix',
                'payment_description' => 'Pix',
                'base_discount_amount' => 0,
                'base_subtotal' => 10,
                'base_grand_total' => 10,
                'canal' => 'web',
                'remote_ip' => '127.0.0.1',
                'base_shipping_amount' => 0,
            ]);

            DB::table('sales_order_customer')->insert([
                'order_id' => $orderId,
                'customer_id' => $this->customer->customer_id,
            ]);

            DB::table('sales_order_item')->insert([
                'order_id' => $orderId,
                'product_id' => $productId,
                'product_sku' => 'SKU-' . $productId,
                'product_name' => 'Produto ' . $productId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function reviewPayload(int $productId = 101, array $overrides = []): array
    {
        return array_merge([
            'entity' => 'product',
            'entity_pk_value' => $productId,
            'customer_id' => $this->customer->customer_id,
            'store_id' => $this->storeId,
            'nickname' => 'Cliente Review',
            'title' => 'Muito bom',
            'detail' => 'Produto excelente',
            'rating' => 5,
        ], $overrides);
    }

    public function test_requires_purchase(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service()->createReview($this->reviewPayload(productId: 999));
    }

    public function test_creates_pending_review_after_purchase(): void
    {
        $this->createPurchase(101);

        $review = $this->service()->createReview($this->reviewPayload(101));

        $this->assertSame(ReviewStatus::PENDING->value, $review->status_id);
        $this->assertSame(101, $review->entity_pk_value);
        $this->assertSame($this->customer->customer_id, $review->customer_id);
        $this->assertSame(0, $review->likes_count);
    }

    public function test_limits_two_reviews_per_customer(): void
    {
        $this->createPurchase(102);

        $this->service()->createReview($this->reviewPayload(102));
        $this->service()->createReview($this->reviewPayload(102, ['rating' => 3]));

        $this->expectException(\InvalidArgumentException::class);

        $this->service()->createReview($this->reviewPayload(102, ['rating' => 1]));
    }

    public function test_toggle_like_updates_counter(): void
    {
        $this->createPurchase(103);
        $review = $this->service()->createReview($this->reviewPayload(103));

        $result = $this->service()->toggleLike($review->review_id, $this->customer->customer_id);

        $this->assertTrue($result['liked']);
        $this->assertSame(1, $result['likes_count']);
        $this->assertSame(1, $review->fresh()->likes_count);

        $result = $this->service()->toggleLike($review->review_id, $this->customer->customer_id);

        $this->assertFalse($result['liked']);
        $this->assertSame(0, $result['likes_count']);
        $this->assertSame(0, $review->fresh()->likes_count);
    }

    public function test_moderate_and_average_rating(): void
    {
        $this->createPurchase(104);

        $reviewA = $this->service()->createReview($this->reviewPayload(104, ['rating' => 4]));
        $this->service()->createReview($this->reviewPayload(104, ['rating' => 2]));

        $entity = $this->service()->getEntity('product');

        // Só a aprovada entra na média
        $this->service()->moderate($reviewA->review_id, ReviewStatus::APPROVED->value);

        $this->assertSame(4.0, $this->service()->getAverageRating($entity, 104));

        $this->expectException(\InvalidArgumentException::class);
        $this->service()->moderate($reviewA->review_id, 99);
    }

    public function test_api_index_returns_approved_reviews_with_average(): void
    {
        $this->createPurchase(105);

        $review = $this->service()->createReview($this->reviewPayload(105, ['rating' => 5]));
        $this->service()->moderate($review->review_id, ReviewStatus::APPROVED->value);

        Sanctum::actingAs(User::factory()->make());

        $this->getJson('/api/v1/reviews?entity=product&entityIdValue=105')
            ->assertOk()
            ->assertJsonPath('average_rating', 5)
            ->assertJsonCount(1, 'data');
    }

    public function test_api_store_update_and_destroy(): void
    {
        $this->createPurchase(106);

        Sanctum::actingAs(User::factory()->make());

        $response = $this->postJson('/api/v1/reviews', $this->reviewPayload(106))
            ->assertCreated()
            ->assertJsonPath('data.status_id', ReviewStatus::PENDING->value);

        $reviewId = $response->json('data.review_id');

        // Moderação
        $this->putJson("/api/v1/reviews/{$reviewId}", ['status_id' => ReviewStatus::APPROVED->value])
            ->assertOk()
            ->assertJsonPath('data.status_id', ReviewStatus::APPROVED->value);

        // Show
        $this->getJson("/api/v1/reviews/{$reviewId}")->assertOk();

        // Destroy
        $this->deleteJson("/api/v1/reviews/{$reviewId}")->assertOk();

        $this->assertDatabaseMissing('reviews', ['review_id' => $reviewId]);
    }

    public function test_api_store_validates_payload(): void
    {
        Sanctum::actingAs(User::factory()->make());

        $this->postJson('/api/v1/reviews', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['entity', 'entity_pk_value', 'customer_id', 'store_id', 'nickname', 'title', 'rating']);
    }

    public function test_customer_can_submit_review_and_like_via_web(): void
    {
        $this->createPurchase(107);

        $this->actingAs($this->customer, 'customer')
            ->postJson('/account/reviews', [
                'entity' => 'product',
                'entity_pk_value' => 107,
                'nickname' => 'Cliente Review',
                'title' => 'Ótimo',
                'detail' => 'Recomendo',
                'rating' => 4,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $review = Review::query()->where('entity_pk_value', 107)->first();
        $this->assertNotNull($review);

        $this->actingAs($this->customer, 'customer')
            ->postJson("/account/reviews/{$review->review_id}/like")
            ->assertOk()
            ->assertJsonPath('liked', true)
            ->assertJsonPath('likes_count', 1);
    }

    public function test_web_routes_require_customer(): void
    {
        $this->postJson('/account/reviews', [])->assertRedirect(route('account.login'));

        $this->postJson('/account/reviews/1/like')->assertRedirect(route('account.login'));
    }

}
