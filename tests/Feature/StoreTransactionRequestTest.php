<?php

namespace Tests\Feature;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Family;
use App\Models\FinanceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class StoreTransactionRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_transaction_input_passes_validation(): void
    {
        $category = FinanceCategory::factory()->create();

        $validator = $this->validatorForFamily(
            $category->family,
            $this->validTransactionData($category->id)
        );

        $this->assertTrue($validator->passes());
    }

    public function test_category_must_exist(): void
    {
        $category = FinanceCategory::factory()->create();

        $validator = $this->validatorForFamily(
            $category->family,
            $this->validTransactionData(PHP_INT_MAX)
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('category_id', $validator->errors()->toArray());
    }

    public function test_category_must_belong_to_the_current_family(): void
    {
        $currentFamilyCategory = FinanceCategory::factory()->create();
        $otherFamilyCategory = FinanceCategory::factory()->create();

        $this->assertNotEquals(
            $currentFamilyCategory->family_id,
            $otherFamilyCategory->family_id
        );

        $validator = $this->validatorForFamily(
            $currentFamilyCategory->family,
            $this->validTransactionData($otherFamilyCategory->id)
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('category_id', $validator->errors()->toArray());
    }

    public function test_transaction_type_must_be_income_or_expense(): void
    {
        $category = FinanceCategory::factory()->create();

        $data = [
            ...$this->validTransactionData($category->id),
            'type' => 'transfer',
        ];

        $validator = $this->validatorForFamily($category->family, $data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('type', $validator->errors()->toArray());
    }

    public function test_amount_must_be_greater_than_zero(): void
    {
        $category = FinanceCategory::factory()->create();

        foreach ([0, -1000] as $amount) {
            $data = [
                ...$this->validTransactionData($category->id),
                'amount' => $amount,
            ];

            $validator = $this->validatorForFamily($category->family, $data);

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('amount', $validator->errors()->toArray());
        }
    }

    public function test_transaction_date_must_be_valid(): void
    {
        $category = FinanceCategory::factory()->create();

        $data = [
            ...$this->validTransactionData($category->id),
            'transaction_date' => 'not-a-date',
        ];

        $validator = $this->validatorForFamily($category->family, $data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey(
            'transaction_date',
            $validator->errors()->toArray()
        );
    }

    public function test_description_cannot_exceed_1000_characters(): void
    {
        $category = FinanceCategory::factory()->create();

        $data = [
            ...$this->validTransactionData($category->id),
            'description' => str_repeat('a', 1001),
        ];

        $validator = $this->validatorForFamily($category->family, $data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('description', $validator->errors()->toArray());
    }

    public function test_unauthenticated_user_is_not_authorized(): void
    {
        $request = StoreTransactionRequest::create('/');

        $request->setUserResolver(fn () => null);

        $this->assertFalse($request->authorize());
    }

    public function test_authenticated_user_is_authorized(): void
    {
        $user = User::factory()->create();

        $request = StoreTransactionRequest::create('/');

        $request->setUserResolver(fn () => $user);

        $this->assertTrue($request->authorize());
    }

    private function validatorForFamily(Family $family, array $data)
    {
        $request = StoreTransactionRequest::create(
            '/families/'.$family->id.'/transactions',
            'POST',
            $data
        );

        $route = new Route(
            'POST',
            '/families/{family}/transactions',
            []
        );

        $route->bind($request);
        $route->setParameter('family', $family);

        $request->setRouteResolver(fn () => $route);

        return Validator::make($data, $request->rules());
    }

    private function validTransactionData(int $categoryId): array
    {
        return [
            'category_id' => $categoryId,
            'type' => 'expense',
            'amount' => 50000,
            'description' => 'Belanja kebutuhan rumah',
            'transaction_date' => '2026-12-02',
        ];
    }
}
