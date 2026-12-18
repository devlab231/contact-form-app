<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_エクスポート処理が正常に完了する()
    {
        $user = User::factory()->create();

        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        Contact::factory()->create([
            'category_id' => Category::inRandomOrder()->value('id'),
            'created_at' => now()->subDays(1),
        ]);
        Contact::factory()->create([
            'category_id' => Category::inRandomOrder()->value('id'),
            'created_at' => now(),
        ]);
        Contact::factory()->create([
            'category_id' => Category::inRandomOrder()->value('id'),
            'created_at' => now()->subDays(2),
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
        Contact::factory()->count(3)->create($nonMatchingData);

        $queries = [
            'keyword='.$data['email'] => $matchingContacts,
            'gender='.$data['gender'] => $matchingContacts,
            'category_id='.$data['category_id'] => $matchingContacts,
            'date='.$data['created_at']->toDateString() => $matchingContacts,
            'keyword='.$data['email']
                .'&gender='.$data['gender']
                .'&category_id='.$data['category_id']
                .'&date='.$data['created_at']->toDateString() => $matchingContacts,
            'keyword='.$data['email']
                .'&gender='.$nonMatchingData['gender']
                .'&category_id='.$nonMatchingData['category_id']
                .'&date='.$data['created_at']->toDateString() => collect([]),
        ];

        foreach ($queries as $query => $expectedContacts) {
            $response = $this->actingAs($user)->get('/contacts/export?'.$query);

            $response->assertOk();
            $response->assertDownload('contacts_'.now()->format('Ymd').'.csv');

            $content = $response->streamedContent();

            $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

            $content = substr($content, 3);

            $lines = preg_split("/\r\n|\n|\r/", trim($content));

            $this->assertCount(count($expectedContacts) + 1, $lines);

            $expectedIds = $expectedContacts->pluck('id')->toArray();

            $actualIds = [];

            foreach ($expectedContacts as $index => $contact) {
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
}
