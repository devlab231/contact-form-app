<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_認証されたユーザーは管理ダッシュボードを表示できる()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin');

        $this->assertAuthenticatedAs($user);

        $response->assertOk();
        $response->assertSeeText('Admin');
    }

    public function test_未認証で管理ダッシュボードにアクセスするとログイン画面へリダイレクトされる()
    {
        $response = $this->get('/admin');

        $this->assertGuest();
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_管理ダッシュボードのフィルタが機能し結果が7件ごとにページネーションされる()
    {
        $this->seed([CategorySeeder::class]);

        $user = User::factory()->create();

        $matchingContact = Contact::factory()->count(10)->create([
            'category_id' => '1',
            'email' => 'test1@example.com',
            'gender' => '1',
        ]);

        $response1 = $this->actingAs($user)->get(
            '/admin?keyword='.$matchingContact->first()->email.
            '&gender='.$matchingContact->first()->gender.
            '&category_id='.$matchingContact->first()->category_id.
            '&date='.$matchingContact->first()->created_at->toDateString().
            '&page=1',
        );

        $response2 = $this->actingAs($user)->get(
            '/admin?keyword='.$matchingContact->first()->email.
            '&gender='.$matchingContact->first()->gender.
            '&category_id='.$matchingContact->first()->category_id.
            '&date='.$matchingContact->first()->created_at->toDateString().
            '&page=2',
        );

        $response1->assertOk();
        $response2->assertOk();

        $contacts1 = $response1->viewData('contacts');
        $contacts2 = $response2->viewData('contacts');

        foreach ($contacts1 as $contact) {
            $this->assertEquals($matchingContact->first()->category_id, $contact->category_id);
            $this->assertEquals($matchingContact->first()->email, $contact->email);
            $this->assertEquals($matchingContact->first()->gender, $contact->gender);
            $this->assertEquals($matchingContact->first()->created_at->toDateString(), $contact->created_at->toDateString());
        }

        foreach ($contacts2 as $contact) {
            $this->assertEquals($matchingContact->first()->category_id, $contact->category_id);
            $this->assertEquals($matchingContact->first()->email, $contact->email);
            $this->assertEquals($matchingContact->first()->gender, $contact->gender);
            $this->assertEquals($matchingContact->first()->created_at->toDateString(), $contact->created_at->toDateString());
        }

        $this->assertCount(7, $contacts1);
        $this->assertCount(3, $contacts2);
    }

    public function test_お問い合わせ詳細ページが正常に表示される()
    {
        $this->seed([CategorySeeder::class]);

        $user = User::factory()->create();
        $contact = Contact::factory()->create(['category_id' => '1']);

        $response = $this->actingAs($user)->get('/admin/contacts/'.$contact->id);

        $response->assertOk();

        $this->assertEquals($contact->id, $response->viewData('contact')->id);
        $this->assertEquals($contact->category_id, $response->viewData('contact')->category_id);
        $this->assertEquals($contact->first_name, $response->viewData('contact')->first_name);
        $this->assertEquals($contact->last_name, $response->viewData('contact')->last_name);
        $this->assertEquals($contact->gender, $response->viewData('contact')->gender);
        $this->assertEquals($contact->email, $response->viewData('contact')->email);
        $this->assertEquals($contact->tel, $response->viewData('contact')->tel);
        $this->assertEquals($contact->address, $response->viewData('contact')->address);
        $this->assertEquals($contact->building, $response->viewData('contact')->building);
        $this->assertEquals($contact->detail, $response->viewData('contact')->detail);
        $this->assertEquals($contact->created_at, $response->viewData('contact')->created_at);
        $this->assertEquals($contact->updated_at, $response->viewData('contact')->updated_at);

        $response->assertSeeText($contact->category->content);
    }

    public function test_お問い合わせの削除処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $user = User::factory()->create();
        $tags = Tag::whereIn('id', [1, 2])->get();
        $contact = Contact::factory()->hasAttached($tags)->create(['category_id' => '1']);

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);

        $response = $this->actingAs($user)->delete('/admin/contacts/'.$contact->id);

        $response->assertStatus(302);
        $response->assertRedirect('/admin');

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);

        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tags[0]->id,
        ]);
        $this->assertDatabaseMissing('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $tags[1]->id,
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
