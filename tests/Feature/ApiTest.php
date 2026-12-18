<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ContactSeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_お問い合わせ一覧_apiの処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $contacts = Contact::factory()->count(10)->state(function () {
            return [
                'category_id' => Category::inRandomOrder()->value('id'),
            ];
        })->create();

        $tags = Tag::all();

        foreach ($contacts as $contact) {
            $contact->tags()->attach(
                Tag::inRandomOrder()->limit(rand(0, count($tags)))->pluck('id')
            );
        }

        $response = $this->getJson('api/v1/contacts');

        $response->assertOk();
        $response->assertJsonCount(count($contacts), 'data');

        foreach ($contacts as $index => $contact) {
            $expected = Arr::only($contact->toArray(), [
                'id', 'first_name', 'last_name', 'gender',
                'email', 'tel', 'address', 'building', 'detail',
            ]);

            $expected['category'] = $contact->category->only(['id', 'content']);
            $expected['tags'] = $contact->tags->map->only(['id', 'name'])->toArray();
            $expected['created_at'] = $contact->created_at->format('Y-m-d H:i:s');
            $expected['updated_at'] = $contact->updated_at->format('Y-m-d H:i:s');

            $response->assertJson([
                'data' => [
                    $index => $expected,
                ],
            ]);

            $response->assertJsonCount($contact->tags->count(), "data.{$index}.tags");
        }
    }

    public function test_お問い合わせ一覧_apiの検索・ページネーションが正常に機能する()
    {
        $this->seed([CategorySeeder::class]);

        $data = [
            'first_name' => '山田',
            'gender' => 1,
            'category_id' => 1,
            'created_at' => now(),
        ];

        $nonMatchingData = [
            'first_name' => '田中',
            'gender' => 2,
            'category_id' => 2,
            'created_at' => now()->subDays(1),
        ];

        $matchingContacts = Contact::factory()->count(13)->create($data);
        Contact::factory()->count(13)->create($nonMatchingData);

        $per_page = 5;

        $parameters = [
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => 1,
            'date' => now()->toDateString(),
            'per_page' => $per_page,
        ];

        $pages = [
            1 => 5,
            2 => 5,
            3 => 3,
        ];

        $expectedIds = $matchingContacts->pluck('id')->toArray();
        $actualIds = [];

        foreach ($pages as $page => $count) {
            $parameters['page'] = $page;

            $response = $this->getJson('api/v1/contacts?'.http_build_query($parameters));

            $response->assertOk();
            $response->assertJsonCount($count, 'data');

            $response->assertJsonPath('meta.current_page', $page);
            $response->assertJsonPath('meta.per_page', $per_page);
            $response->assertJsonPath('meta.total', count($matchingContacts));
            $response->assertJsonPath('meta.last_page', count($pages));

            foreach ($response->json('data') as $contact) {
                $actualIds[] = $contact['id'];
            }
        }

        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    public function test_お問い合わせ一覧_apiのバリデーションエラー時は422エラーが返る()
    {
        $parameters = [
            'keyword' => str_repeat('a', 256),
            'gender' => 999,
            'category_id' => 999,
            'date' => 'error',
            'per_page' => 'error',
            'page' => 'error',
        ];

        $response = $this->getJson('api/v1/contacts?'.http_build_query($parameters));

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors([
            'keyword',
            'gender' => '性別の値が不正です',
            'category_id' => '選択されたカテゴリーが存在しません',
            'date',
            'per_page',
            'page',
        ]);
    }

    public function test_お問い合わせ詳細_apiの処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $contacts = Contact::factory()->count(3)->state(function () {
            return [
                'category_id' => Category::inRandomOrder()->value('id'),
            ];
        })->create();

        $tags = Tag::all();

        foreach ($contacts as $contact) {
            $contact->tags()->attach(
                Tag::inRandomOrder()->limit(rand(0, count($tags)))->pluck('id')
            );
        }

        foreach ($contacts as $contact) {
            $response = $this->getJson('/api/v1/contacts/'.$contact->id);

            $response->assertOk();

            $expected = Arr::only($contact->toArray(), [
                'id', 'first_name', 'last_name', 'gender',
                'email', 'tel', 'address', 'building', 'detail',
            ]);

            $expected['category'] = $contact->category->only(['id', 'content']);
            $expected['tags'] = $contact->tags->map->only(['id', 'name'])->toArray();
            $expected['created_at'] = $contact->created_at->format('Y-m-d H:i:s');
            $expected['updated_at'] = $contact->updated_at->format('Y-m-d H:i:s');

            $response->assertJson(['data' => $expected]);

            $response->assertJsonCount($contact->tags->count(), 'data.tags');
        }
    }

    public function test_お問い合わせ詳細_apiで存在しない_i_dを検索すると404エラー_jso_nが返る()
    {
        $response = $this->getJson('/api/v1/contacts/1');

        $response->assertNotFound();
        $response->assertJson(['error' => 'お問い合わせが見つかりませんでした。']);
    }

    public function test_お問い合わせ作成_apiの処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $tags = Tag::all();
        $tags = Tag::inRandomOrder()->limit(rand(0, count($tags)))->get();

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
        $this->assertDatabaseCount('contact_tag', count($tags));
        $this->assertDatabaseHas('contacts', Arr::except($data, ['tag_ids']));

        $contact = Contact::firstOrFail();

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }

        $expected = Arr::except($data, ['category_id', 'tag_ids']);

        $expected['id'] = $contact->id;
        $expected['category'] = $contact->category->only(['id', 'content']);
        $expected['tags'] = $contact->tags->map->only(['id', 'name'])->toArray();
        $expected['created_at'] = $contact->created_at->format('Y-m-d H:i:s');
        $expected['updated_at'] = $contact->updated_at->format('Y-m-d H:i:s');

        $response->assertJson(['data' => $expected]);

        $response->assertJsonCount($tags->count(), 'data.tags');
    }

    public function test_お問い合わせ作成_apiでバリデーションエラー時は422エラーが返る()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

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

        $response->assertUnprocessable();

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_お問い合わせ更新_apiの処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
            ContactSeeder::class,
        ]);

        $tags = Tag::all();
        $tags = Tag::inRandomOrder()->limit(rand(0, count($tags)))->get();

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

        $response = $this->putJson('api/v1/contacts/1', $data);

        $response->assertOk();

        $contact = Contact::findOrFail(1);

        $expected = Arr::except($data, ['category_id', 'tag_ids']);

        $expected['id'] = $contact->id;
        $expected['category'] = $contact->category->only(['id', 'content']);
        $expected['tags'] = $contact->tags->map->only(['id', 'name'])->toArray();
        $expected['created_at'] = $contact->created_at->format('Y-m-d H:i:s');
        $expected['updated_at'] = $contact->updated_at->format('Y-m-d H:i:s');

        $response->assertJson(['data' => $expected]);

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            ...Arr::except($data, ['tag_ids']),
        ]);

        foreach ($tags as $tag) {
            $this->assertDatabaseHas('contact_tag', [
                'contact_id' => $contact->id,
                'tag_id' => $tag->id,
            ]);
        }

        $this->assertCount($tags->count(), $contact->tags);
        $response->assertJsonCount($tags->count(), 'data.tags');
    }

    public function test_お問い合わせ更新_apiで存在しない_i_dを検索すると404エラー_jso_nが返る()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $nonContact = 999;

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
            'tag_ids' => [1],
        ];

        $response = $this->putJson('api/v1/contacts/'.$nonContact, $data);

        $response->assertNotFound();
        $response->assertJson(['error' => 'お問い合わせが見つかりませんでした。']);
    }

    public function test_お問い合わせ更新_apiでバリデーションエラー時は422エラーが返る()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
            ContactSeeder::class,
        ]);

        $contacts = Contact::withCount('tags')->get();
        $tagsCount = $contacts->sum('tags_count');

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

        $response = $this->putJson('api/v1/contacts/1', $data);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors([
            'first_name' => '姓を入力してください',
            'last_name' => '名を入力してください',
            'gender' => '性別の値が不正です',
            'email' => 'メールアドレスを入力してください',
            'tel' => '電話番号はハイフンなしの10〜11桁で入力してください',
            'address' => '住所を入力してください',
            'building',
            'detail' => 'お問い合わせ内容を入力してください',
            'category_id' => '選択されたカテゴリーが存在しません',
            'tag_ids.0' => '選択されたタグが存在しません',
        ]);

        $this->assertDatabaseCount('contacts', count($contacts));
        $this->assertDatabaseCount('contact_tag', $tagsCount);
    }

    public function test_お問い合わせ削除_apiの処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
            ContactSeeder::class,
        ]);

        $contacts = Contact::all();
        $contact = Contact::findOrFail(1);

        $response = $this->deleteJson('api/v1/contacts/'.$contact->id);

        $response->assertNoContent();

        $this->assertDatabaseCount('contacts', count($contacts) - 1);
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }

    public function test_お問い合わせ削除_apiで存在しない_i_dを検索すると404エラー_jso_nが返る()
    {
        $nonContact = 999;

        $response = $this->deleteJson('api/v1/contacts/'.$nonContact);

        $response->assertNotFound();
        $response->assertJson(['error' => 'お問い合わせが見つかりませんでした。']);
    }
}
