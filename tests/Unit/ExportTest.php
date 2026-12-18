<?php

namespace Tests\Unit;

use App\Http\Requests\ExportContactRequest;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_エクスポート機能のバリデーション()
    {
        $request = new ExportContactRequest;
        $rules = $request->rules();

        $expectedRules = [
            'nullable' => ['keyword', 'gender', 'category_id', 'date'],
            'string' => ['keyword'],
            'integer' => ['gender', 'category_id'],
            'max:255' => ['keyword'],
            'date' => ['date'],
            'in:0,1,2,3' => ['gender'],
            'exists:categories,id' => ['category_id'],
        ];

        foreach ($expectedRules as $rule => $fields) {
            foreach ($fields as $field) {
                $this->assertContains($rule, $rules[$field]);
            }
        }
    }

    public function test_正しいフィルタ条件が受け付けられる()
    {
        $user = User::factory()->create();

        $this->seed([CategorySeeder::class]);

        $data = [
            'email' => 'test@example.com',
            'gender' => 1,
            'category_id' => 1,
            'created_at' => now(),
        ];

        $queries = [
            'keyword='.$data['email'],
            'gender='.$data['gender'],
            'category_id='.$data['category_id'],
            'date='.$data['created_at']->toDateString(),
            'keyword='.$data['email']
                .'&gender='.$data['gender']
                .'&category_id='.$data['category_id']
                .'&date='.$data['created_at']->toDateString(),
        ];

        foreach ($queries as $query) {
            $response = $this->actingAs($user)->get('/contacts/export?'.$query);

            $response->assertOk();
            $response->assertSessionHasNoErrors();
        }
    }

    public function test_不正なフィルタ条件ではエクスポートが拒否される()
    {
        $user = User::factory()->create();

        $queries = [
            'keyword='.str_repeat('a', 256),
            'gender=999',
            'category_id=999',
            'date=error',
            'keyword='.str_repeat('a', 256).'&gender=999&category_id=999&date=error',
        ];

        $error = [
            'keyword',
            'gender',
            'category_id',
            'date',
            ['keyword', 'gender', 'category_id', 'date'],
        ];

        foreach ($queries as $count => $query) {
            $response = $this->actingAs($user)->get('/contacts/export?'.$query);

            $response->assertStatus(302);
            $response->assertSessionHasErrors($error[$count]);

            $response->assertHeaderMissing('Content-Disposition');
        }
    }
}
