<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionCrudTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): User
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    private function categoryFor(User $user): Category
    {
        return Category::factory()->create(['user_id' => $user->id]);
    }

    private function transactionFor(User $user, Category $category): Transaction
    {
        return Transaction::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 100.50,
            'date' => '2026-01-10',
            'description' => 'Тестовая транзакция',
        ]);
    }

    public function test_user_can_create_transaction_with_own_category(): void
    {
        $user = $this->actingAsUser();
        $category = $this->categoryFor($user);

        $response = $this->postJson('/api/transactions', [
            'category_id' => $category->id,
            'amount' => 250.75,
            'date' => '2026-02-01',
            'description' => 'Продукты',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('result.user_id', $user->id)
            ->assertJsonPath('result.category_id', $category->id)
            ->assertJsonPath('result.description', 'Продукты');

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 250.75,
            'date' => '2026-02-01',
        ]);
    }

    public function test_user_cannot_create_transaction_with_another_users_category(): void
    {
        $user = $this->actingAsUser();
        $otherUser = User::factory()->create();
        $foreignCategory = $this->categoryFor($otherUser);

        $response = $this->postJson('/api/transactions', [
            'category_id' => $foreignCategory->id,
            'amount' => 250.75,
            'date' => '2026-02-01',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_amount_must_be_positive(): void
    {
        $user = $this->actingAsUser();
        $category = $this->categoryFor($user);

        foreach ([0, -100] as $amount) {
            $this->postJson('/api/transactions', [
                'category_id' => $category->id,
                'amount' => $amount,
                'date' => '2026-02-01',
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('amount');
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_date_is_required(): void
    {
        $user = $this->actingAsUser();
        $category = $this->categoryFor($user);

        $this->postJson('/api/transactions', [
            'category_id' => $category->id,
            'amount' => 100,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date');
    }

    public function test_index_returns_only_current_user_transactions(): void
    {
        $user = $this->actingAsUser();
        $category = $this->categoryFor($user);
        $ownTransaction = $this->transactionFor($user, $category);

        $otherUser = User::factory()->create();
        $otherCategory = $this->categoryFor($otherUser);
        $this->transactionFor($otherUser, $otherCategory);

        $response = $this->getJson('/api/transactions');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'result')
            ->assertJsonPath('result.0.id', $ownTransaction->id);
    }

    public function test_user_can_view_own_transaction(): void
    {
        $user = $this->actingAsUser();
        $transaction = $this->transactionFor($user, $this->categoryFor($user));

        $this->getJson("/api/transactions/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('result.id', $transaction->id);
    }

    public function test_user_cannot_view_another_users_transaction(): void
    {
        $this->actingAsUser();

        $otherUser = User::factory()->create();
        $foreignTransaction = $this->transactionFor($otherUser, $this->categoryFor($otherUser));

        $this->getJson("/api/transactions/{$foreignTransaction->id}")
            ->assertForbidden();
    }

    public function test_user_can_update_own_transaction(): void
    {
        $user = $this->actingAsUser();
        $category = $this->categoryFor($user);
        $transaction = $this->transactionFor($user, $category);

        $response = $this->patchJson("/api/transactions/{$transaction->id}", [
            'amount' => 999.99,
            'description' => 'Обновлено',
        ]);

        $response->assertOk();

        $this->assertEquals(999.99, (float) $response->json('result.amount'));

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'category_id' => $category->id,
            'description' => 'Обновлено',
        ]);
    }

    public function test_user_cannot_update_another_users_transaction(): void
    {
        $this->actingAsUser();

        $otherUser = User::factory()->create();
        $foreignTransaction = $this->transactionFor($otherUser, $this->categoryFor($otherUser));

        $this->patchJson("/api/transactions/{$foreignTransaction->id}", [
            'amount' => 999.99,
        ])->assertForbidden();
    }

    public function test_user_cannot_move_transaction_to_another_users_category(): void
    {
        $user = $this->actingAsUser();
        $category = $this->categoryFor($user);
        $transaction = $this->transactionFor($user, $category);

        $otherUser = User::factory()->create();
        $foreignCategory = $this->categoryFor($otherUser);

        $this->patchJson("/api/transactions/{$transaction->id}", [
            'category_id' => $foreignCategory->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_user_can_delete_own_transaction(): void
    {
        $user = $this->actingAsUser();
        $transaction = $this->transactionFor($user, $this->categoryFor($user));

        $this->deleteJson("/api/transactions/{$transaction->id}")
            ->assertOk()
            ->assertJsonPath('result', true);

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_user_cannot_delete_another_users_transaction(): void
    {
        $this->actingAsUser();

        $otherUser = User::factory()->create();
        $foreignTransaction = $this->transactionFor($otherUser, $this->categoryFor($otherUser));

        $this->deleteJson("/api/transactions/{$foreignTransaction->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('transactions', ['id' => $foreignTransaction->id]);
    }

    public function test_guest_cannot_create_transaction(): void
    {
        $this->postJson('/api/transactions', [
            'category_id' => 1,
            'amount' => 100,
            'date' => '2026-02-01',
        ])->assertUnauthorized();
    }
}
