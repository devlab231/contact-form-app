<?php

namespace Tests\Unit;

use App\Http\Requests\ExportContactRequest;
use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ContactSeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ContactSearchTest extends TestCase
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
        $user = User::factory()->create();

        $category = new Category;
        $category->content = '商品のお届けについて';
        $category->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '田中',
            'last_name' => '花子',
        ]);

        $response = $this->actingAs($user)->get('/admin?keyword='.$matchingContact->first_name);

        $response->assertStatus(200);
        $response->assertSee($matchingContact->first_name);
        $response->assertSee($matchingContact->last_name);
        $response->assertDontSee($nonMatchingContact->first_name);
        $response->assertDontSee($nonMatchingContact->last_name);
    }

    public function test_性別のバリデーション()
    {
        $request = new IndexContactRequest;
        $rules = $request->rules();

        $this->assertContains('nullable', $rules['gender']);
        $this->assertContains('integer', $rules['gender']);
        $this->assertContains('in:0,1,2,3', $rules['gender']);
    }

    public function test_性別検索が正しく機能する()
    {
        $user = User::factory()->create();

        $category = new Category;
        $category->content = '商品のお届けについて';
        $category->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '田中',
            'last_name' => '花子',
            'gender' => 2,
        ]);

        $response = $this->actingAs($user)->get('/admin?gender='.$matchingContact->gender);

        $response->assertStatus(200);
        $response->assertSee($matchingContact->first_name);
        $response->assertSee($matchingContact->last_name);
        $response->assertDontSee($nonMatchingContact->first_name);
        $response->assertDontSee($nonMatchingContact->last_name);
    }

    public function test_不正な性別値を拒否する()
    {
        $request = new IndexContactRequest;

        $gender = [
            'gender' => 4,
        ];

        $validator = Validator::make($gender, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('gender'));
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
        $user = User::factory()->create();

        $matchingCategory = new Category;
        $matchingCategory->content = '商品のお届けについて';
        $matchingCategory->save();

        $nonMatchingCategory = new Category;
        $nonMatchingCategory->content = '商品の交換について';
        $nonMatchingCategory->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $matchingCategory->id,
            'first_name' => '山田',
            'last_name' => '太郎',
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $nonMatchingCategory->id,
            'first_name' => '田中',
            'last_name' => '花子',
        ]);

        $response = $this->actingAs($user)->get('/admin?category_id='.$matchingCategory->id);

        $response->assertStatus(200);
        $response->assertSee($matchingContact->first_name);
        $response->assertSee($matchingContact->last_name);
        $response->assertDontSee($nonMatchingContact->first_name);
        $response->assertDontSee($nonMatchingContact->last_name);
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
        $user = User::factory()->create();

        $category = new Category;
        $category->content = '商品のお届けについて';
        $category->save();

        $matchingContact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'created_at' => now(),
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '田中',
            'last_name' => '花子',
            'created_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($user)->get('/admin?date='.$matchingContact->created_at->toDateString());

        $response->assertStatus(200);
        $response->assertSee($matchingContact->first_name);
        $response->assertSee($matchingContact->last_name);
        $response->assertDontSee($nonMatchingContact->first_name);
        $response->assertDontSee($nonMatchingContact->last_name);
    }

    public function test_複数条件検索が正しく機能する()
    {
        $user = User::factory()->create();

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
            'created_at' => now(),
        ]);
        $nonMatchingContact = Contact::factory()->create([
            'category_id' => $category2->id,
            'first_name' => '田中',
            'last_name' => '花子',
            'gender' => 2,
            'created_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($user)->get(
            '/admin?keyword='.$matchingContact->first_name.
            '&gender='.$matchingContact->gender.
            '&category_id='.$matchingContact->category_id.
            '&date='.now()->toDateString()
        );

        $response->assertStatus(200);
        $response->assertSee($matchingContact->first_name);
        $response->assertSee($matchingContact->last_name);
        $response->assertDontSee($nonMatchingContact->first_name);
        $response->assertDontSee($nonMatchingContact->last_name);
    }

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

    public function test_エクスポート処理が正常に完了する()
    {
        $user = User::factory()->create();

        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
            ContactSeeder::class,
        ]);

        $response = $this->actingAs($user)->get('/contacts/export');

        $response->assertOk();
        $response->assertDownload('contacts_'.now()->format('Ymd').'.csv');
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $content = substr($content, 3);

        $lines = preg_split("/\r\n|\n|\r/", trim($content));

        $header = str_getcsv($lines[0]);

        $expectedHeader = [
            'ID',
            '氏名',
            '性別',
            'メール',
            '電話',
            '住所',
            '建物',
            'カテゴリ',
            '内容',
            '作成日時',
        ];

        $this->assertSame($expectedHeader, $header);

        $contacts = Contact::latest()->get();

        $this->assertCount($contacts->count() + 1, $lines);

        foreach ($contacts as $index => $contact) {
            $row = str_getcsv($lines[$index + 1]);

            $expectedRow = [
                (string) $contact->id,
                $contact->first_name.' '.$contact->last_name,
                match ((int) $contact->gender) {
                    1 => '男性',
                    2 => '女性',
                    3 => 'その他',
                },
                $contact->email,
                $contact->tel,
                $contact->address,
                $contact->building ?? '',
                $contact->category->content,
                $contact->detail,
                $contact->created_at->format('Y-m-d H:i:s'),
            ];

            $this->assertSame($expectedRow, $row);
        }
    }

    public function test_検索条件に一致するお問い合わせがエクスポートされる()
    {
        $user = User::factory()->create();

        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $data = [
            'email' => 'test@example.com',
            'gender' => 1,
            'category_id' => 1,
            'created_at' => now(),
        ];

        $nonMatchingData = [
            'email' => 'other@example.com',
            'gender' => 2,
            'category_id' => 2,
            'created_at' => now()->subDays(1),
        ];

        $matchingContacts = Contact::factory()->count(3)->create($data);
        $nonMatchingContacts = Contact::factory()->count(3)->create($nonMatchingData);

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

            $content = $response->streamedContent();

            $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

            $content = substr($content, 3);

            $lines = preg_split("/\r\n|\n|\r/", trim($content));

            $this->assertCount(count($matchingContacts) + 1, $lines);

            $expectedIds = $matchingContacts->pluck('id')->toArray();

            $actualIds = [];

            foreach ($matchingContacts as $index => $contact) {
                $row = str_getcsv($lines[$index + 1]);
                $actualIds[] = (int) $row[0];
            }

            $this->assertEqualsCanonicalizing(
                $expectedIds,
                $actualIds,
                $query
            );
        }
    }

    public function test_不正な検索条件ではエクスポートが拒否される()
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
