<?php

namespace Tests\Unit;

use App\Http\Requests\ExportContactRequest;
use App\Models\Contact;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ContactSeeder;
use Database\Seeders\TagSeeder;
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
