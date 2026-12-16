<?php

namespace Tests\Unit;

use App\Http\Requests\Api\V1\IndexContactRequest;
use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Database\Seeders\CategorySeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_キーワードのバリデーション()
    {
        $request = new IndexContactRequest;
        $rules = $request->rules();

        $this->assertContains('nullable', $rules['keyword']);
        $this->assertContains('string', $rules['keyword']);
        $this->assertContains('max:255', $rules['keyword']);
    }

    public function test_キーワード検索が正しく機能する()
    {
        $category1 = new Category;
        $category1->content = '商品のお届けについて';
        $category1->save();

        $category2 = new Category;
        $category2->content = '商品の交換について';
        $category2->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category1->id,
            'first_name' => '山田',
            'last_name' => '太郎',
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category2->id,
            'first_name' => '田中',
            'last_name' => '花子',
        ]);

        $response = $this->getJson('api/v1/contacts?keyword='.$matchingContact->first_name);

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $response->assertJson([
            'data' => [
                [
                    'first_name' => $matchingContact->first_name,
                    'last_name' => $matchingContact->last_name,
                    'category' => [
                        'id' => $category1->id,
                    ],
                ],
            ],
        ]);

        $this->assertNotContains(
            $nonMatchingContact->id,
            $response->collect('data')->pluck('id')
        );
    }

    public function test_性別のバリデーション()
    {
        $request = new IndexContactRequest;
        $rules = $request->rules();

        $this->assertContains('nullable', $rules['gender']);
        $this->assertContains('integer', $rules['gender']);
        $this->assertContains('in:1,2,3', $rules['gender']);
    }

    public function test_性別検索が正しく機能する()
    {
        $category1 = new Category;
        $category1->content = '商品のお届けについて';
        $category1->save();

        $category2 = new Category;
        $category2->content = '商品の交換について';
        $category2->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category1->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category2->id,
            'first_name' => '田中',
            'last_name' => '花子',
            'gender' => 2,
        ]);

        $response = $this->getJson('api/v1/contacts?gender='.$matchingContact->gender);

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $response->assertJson([
            'data' => [
                [
                    'first_name' => $matchingContact->first_name,
                    'last_name' => $matchingContact->last_name,
                    'gender' => $matchingContact->gender,
                    'category' => [
                        'id' => $category1->id,
                    ],
                ],
            ],
        ]);

        $this->assertNotContains(
            $nonMatchingContact->id,
            $response->collect('data')->pluck('id')
        );
    }

    public function test_お問い合わせの種類のバリデーション()
    {
        $request = new IndexContactRequest;

        $rules = $request->rules();

        $this->assertContains('nullable', $rules['category_id']);
        $this->assertContains('integer', $rules['category_id']);
        $this->assertContains('exists:categories,id', $rules['category_id']);
    }

    public function test_お問い合わせの種類検索が正しく機能する()
    {
        $category1 = new Category;
        $category1->content = '商品のお届けについて';
        $category1->save();

        $category2 = new Category;
        $category2->content = '商品の交換について';
        $category2->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category1->id,
            'first_name' => '山田',
            'last_name' => '太郎',
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category2->id,
            'first_name' => '田中',
            'last_name' => '花子',
        ]);

        $response = $this->getJson('api/v1/contacts?category_id='.$matchingContact->category_id);

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $response->assertJson([
            'data' => [
                [
                    'first_name' => $matchingContact->first_name,
                    'last_name' => $matchingContact->last_name,
                    'category' => [
                        'id' => $category1->id,
                    ],
                ],
            ],
        ]);

        $this->assertNotContains(
            $nonMatchingContact->id,
            $response->collect('data')->pluck('id')
        );
    }

    public function test_日付のバリデーション()
    {
        $request = new IndexContactRequest;

        $rules = $request->rules();

        $this->assertContains('nullable', $rules['date']);
        $this->assertContains('date', $rules['date']);
    }

    public function test_日付検索が正しく機能する()
    {
        $category1 = new Category;
        $category1->content = '商品のお届けについて';
        $category1->save();

        $category2 = new Category;
        $category2->content = '商品の交換について';
        $category2->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category1->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'created_at' => now(),
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category2->id,
            'first_name' => '田中',
            'last_name' => '花子',
            'created_at' => now()->subDays(1),
        ]);

        $response = $this->getJson('api/v1/contacts?date='.$matchingContact->created_at->toDateString());

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $response->assertJson([
            'data' => [
                [
                    'first_name' => $matchingContact->first_name,
                    'last_name' => $matchingContact->last_name,
                    'category' => [
                        'id' => $category1->id,
                    ],
                ],
            ],
        ]);

        $this->assertNotContains(
            $nonMatchingContact->id,
            $response->collect('data')->pluck('id')
        );
    }

    public function test_件数のバリデーション()
    {
        $request = new IndexContactRequest;

        $rules = $request->rules();

        $this->assertContains('nullable', $rules['per_page']);
        $this->assertContains('integer', $rules['per_page']);
        $this->assertContains('min:1', $rules['per_page']);
        $this->assertContains('max:100', $rules['per_page']);
    }

    public function test_指定した検索件数が正しく取得される()
    {
        $this->seed([CategorySeeder::class]);

        Contact::factory()->count(13)->create([
            'category_id' => Category::inRandomOrder()->value('id'),
        ]);

        $response1 = $this->getJson('api/v1/contacts?per_page=5&page=1');
        $response2 = $this->getJson('api/v1/contacts?per_page=5&page=2');
        $response3 = $this->getJson('api/v1/contacts?per_page=5&page=3');

        $response1->assertOk();
        $response1->assertJsonCount(5, 'data');
        $response1->assertJsonPath('meta.current_page', 1);
        $response1->assertJsonPath('meta.per_page', 5);
        $response1->assertJsonPath('meta.total', 13);
        $response1->assertJsonPath('meta.last_page', 3);

        $response2->assertOk();
        $response2->assertJsonCount(5, 'data');
        $response2->assertJsonPath('meta.current_page', 2);

        $response3->assertOk();
        $response3->assertJsonCount(3, 'data');
        $response3->assertJsonPath('meta.current_page', 3);
    }

    public function test_指定した検索条件が不正な値だった場合は拒否する()
    {
        $parameters = [
            'keyword' => str_repeat('a', 256),
            'gender' => 'error',
            'category_id' => 999,
            'date' => 'error',
            'per_page' => 101,
        ];

        $response = $this->getJson(
            'api/v1/contacts?'.http_build_query($parameters)
        );

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'keyword',
            'gender',
            'category_id',
            'date',
            'per_page',
        ]);

        $response->assertJsonValidationErrors([
            'gender' => '性別の値が不正です',
            'category_id' => '選択されたカテゴリーが存在しません',
        ]);
    }

    public function test_お問い合わせ作成_ap_iのバリデーション()
    {
        $request = new StoreContactRequest;
        $rules = $request->rules();

        $expectedRules = [
            'required' => [
                'first_name', 'last_name', 'gender', 'email',
                'tel', 'address', 'category_id', 'detail',
            ],
            'string' => [
                'first_name', 'last_name', 'email',
                'tel', 'address', 'building', 'detail',
            ],
            'integer' => [
                'gender', 'category_id', 'tag_ids.*',
            ],
            'nullable' => [
                'building', 'tag_ids',
            ],
            'max:255' => [
                'first_name', 'last_name', 'email', 'building',
            ],
            'max:120' => ['detail'],
            'in:1,2,3' => ['gender'],
            'email' => ['email'],
            'regex:/^[0-9]{10,11}$/' => ['tel'],
            'exists:categories,id' => ['category_id'],
            'array' => ['tag_ids'],
            'exists:tags,id' => ['tag_ids.*'],
        ];

        foreach ($expectedRules as $rule => $fields) {
            foreach ($fields as $field) {
                $this->assertContains($rule, $rules[$field]);
            }
        }
    }

    public function test_お問い合わせ作成_ap_iの登録処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $tags = Tag::inRandomOrder()->limit(2)->get();

        $data = [
            'category_id' => 1,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => 'テストメッセージ',
            'tag_ids' => $tags->pluck('id')->all(),
        ];

        $response = $this->postJson('api/v1/contacts', $data);

        $response->assertCreated();

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);

        $contact = Contact::firstOrFail();

        $this->assertDatabaseHas('contacts', Arr::except($data, ['tag_ids']));

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }

        $response->assertJson([
            'data' => Arr::except($data, ['category_id', 'tag_ids']),
        ]);

        $response->assertJsonPath('data.id', $contact->id);
        $response->assertJsonPath('data.category.id', $contact->category_id);

        $response->assertJsonCount($tags->count(), 'data.tags');

        $this->assertEqualsCanonicalizing(
            $data['tag_ids'],
            $response->collect('data.tags')->pluck('id')->all()
        );
    }

    public function test_お問い合わせ作成_ap_iでの登録時に不正な値は拒否する()
    {
        $data = [
            'category_id' => 999,
            'first_name' => '',
            'last_name' => '',
            'gender' => 999,
            'email' => '',
            'tel' => '080-1234-5678',
            'address' => '',
            'building' => str_repeat('a', 256),
            'detail' => '',
            'tag_ids' => [999],
        ];

        $response = $this->postJson('api/v1/contacts', $data);

        $response->assertStatus(422);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);

        $response->assertJsonValidationErrors([
            'category_id' => '選択されたカテゴリーが存在しません',
            'first_name' => '姓を入力してください',
            'last_name' => '名を入力してください',
            'gender' => '性別の値が不正です',
            'email' => 'メールアドレスを入力してください',
            'tel' => '電話番号はハイフンなしの10〜11桁で入力してください',
            'address' => '住所を入力してください',
            'building',
            'detail' => 'お問い合わせ内容を入力してください',
            'tag_ids.0' => '選択されたタグが存在しません',
        ]);
    }
}
