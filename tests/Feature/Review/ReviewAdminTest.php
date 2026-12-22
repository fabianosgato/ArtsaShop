<?php

namespace Tests\Feature\Review;

use App\Models\CustomerEntity;
use App\Models\Review;
use App\Models\SysStore;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\Review\Enums\ReviewStatus;
use Modules\Review\Livewire\Grids\ReviewGrid;
use Modules\Review\Livewire\View\ReviewView;
use Tests\TestCase;

class ReviewAdminTest extends TestCase
{

    use DatabaseTransactions;

    private int $storeId;
    private int $productEntityId;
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
            'customer_name' => 'Cliente Admin Review',
            'customer_email' => 'admin-review-' . uniqid() . '@exemplo.com',
            'customer_passwd' => Hash::make('Senha@123'),
        ]);

        foreach (['product', 'brand'] as $code) {
            if (!DB::table('review_entity')->where('entity_code', $code)->exists()) {
                DB::table('review_entity')->insert(['entity_code' => $code]);
            }
        }

        $this->productEntityId = (int) DB::table('review_entity')->where('entity_code', 'product')->value('entity_id');
    }

    private function makeReview(int $statusId = ReviewStatus::PENDING->value, int $entityPkValue = 1): Review
    {
        return Review::query()->create([
            'entity_id' => $this->productEntityId,
            'entity_pk_value' => $entityPkValue,
            'customer_id' => $this->customer->customer_id,
            'store_id' => $this->storeId,
            'status_id' => $statusId,
            'nickname' => 'Cliente',
            'title' => 'Título da avaliação',
            'detail' => 'Detalhe da avaliação',
            'rating' => 4,
            'likes_count' => 0,
        ]);
    }

    public function test_grid_renders_with_actions(): void
    {
        $this->makeReview();

        Livewire::test(ReviewGrid::class)
            ->assertOk()
            ->assertTableActionExists('approve')
            ->assertTableActionExists('reject')
            ->assertTableActionExists('delete');
    }

    public function test_grid_approves_a_review(): void
    {
        $review = $this->makeReview();

        Livewire::test(ReviewGrid::class)
            ->callTableAction('approve', $review);

        $this->assertSame(ReviewStatus::APPROVED->value, $review->fresh()->status_id);
    }

    public function test_grid_rejects_a_review(): void
    {
        $review = $this->makeReview();

        Livewire::test(ReviewGrid::class)
            ->callTableAction('reject', $review);

        $this->assertSame(ReviewStatus::REJECTED->value, $review->fresh()->status_id);
    }

    public function test_grid_deletes_a_review(): void
    {
        $review = $this->makeReview();

        Livewire::test(ReviewGrid::class)
            ->callTableAction('delete', $review);

        $this->assertDatabaseMissing('reviews', ['review_id' => $review->review_id]);
    }

    public function test_view_renders_review_and_customer(): void
    {
        $review = $this->makeReview();

        Livewire::test(ReviewView::class, ['data' => $review->toArray(), 'params' => []])
            ->assertOk()
            ->assertSee('Título da avaliação')
            ->assertSee('Detalhe da avaliação')
            ->assertSee($this->customer->customer_name)
            ->assertSee('Não encontrado');
    }

    public function test_view_route_redirects_when_review_is_missing(): void
    {
        $this->actingAs(User::factory()->make())
            ->get(route('wsdadm.reviews.view', ['id' => 999999]))
            ->assertRedirect(route('wsdadm.reviews'));
    }

}
