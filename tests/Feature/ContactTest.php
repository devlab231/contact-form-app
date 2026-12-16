<?php

namespace Tests\Feature;

use App\Models\Contact;
use Database\Seeders\CategorySeeder;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_お問い合わせフォーム入力ページが正常に表示される()
    {
        $this->seed([
            TagSeeder::class,
            CategorySeeder::class,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewHas('categories');
        $response->assertViewHas('tags');
        $response->assertSeeInOrder([
            '商品のお届けについて',
            '商品の交換について',
            '商品トラブル',
            'ショップへのお問い合わせ',
            'その他',
        ]);
        $response->assertSeeInOrder([
            '質問',
            '要望',
            '不具合報告',
            'ご意見',
            'その他',
        ]);
    }

    public function test_サンクスページが正常に表示される()
    {
        $response = $this->get('/thanks');

        $response->assertOk();
        $response->assertSeeText('お問い合わせありがとうございました');
    }

    public function test_お問い合わせフォーム確認ページが正常に表示される()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $data = [
            'category_id' => '1',
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => '1',
            'email' => 'test@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => 'テストメッセージ',
            'tag_ids' => [1],
        ];

        $response = $this->post('/contacts/confirm', $data);

        $response->assertSessionHasNoErrors();
        $response->assertOk();
        $response->assertSeeText('Confirm');
        $response->assertSeeText([
            '山田 太郎',
            '男性',
            'test@example.com',
            '08012345678',
            '東京都渋谷区千駄ヶ谷1-2-3',
            '千駄ヶ谷マンション305',
            '商品のお届けについて',
            '質問',
            'テストメッセージ',
        ]);
    }

    public function test_お問い合わせフォーム確認ページのバリデーションエラー時はリダイレクトされエラーが返る()
    {
        $data = [
            'category_id' => '',
            'first_name' => '',
            'last_name' => '',
            'gender' => '',
            'email' => '',
            'tel' => '',
            'address' => '',
            'building' => '',
            'detail' => '',
            'tag_ids' => 'error',
        ];

        $response = $this->from('/')->post('/contacts/confirm', $data);

        $response->assertStatus(302);
        $response->assertRedirect('/');
        $response->assertSessionHasErrors([
            'category_id',
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'detail',
            'tag_ids',
        ]);
    }

    public function test_お問い合わせ送信処理が正常に完了する()
    {
        $this->seed([
            CategorySeeder::class,
            TagSeeder::class,
        ]);

        $data = [
            'category_id' => '1',
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => '1',
            'email' => 'test@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション305',
            'detail' => 'テストメッセージ',
            'tag_ids' => [1, 2],
        ];

        $response = $this->post('/contacts', $data);

        $response->assertSessionHasNoErrors();
        $response->assertStatus(302);
        $response->assertRedirect('/thanks');

        $contact = Contact::firstOrFail();

        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseCount('contact_tag', 2);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $data['tag_ids'][0],
        ]);
        $this->assertDatabaseHas('contact_tag', [
            'contact_id' => $contact->id,
            'tag_id' => $data['tag_ids'][1],
        ]);
    }

    public function test_お問い合わせ送信のバリデーションエラー時はリダイレクトされエラーが返る()
    {
        $data = [
            'category_id' => '',
            'first_name' => '',
            'last_name' => '',
            'gender' => '',
            'email' => '',
            'tel' => '',
            'address' => '',
            'building' => '',
            'detail' => '',
            'tag_ids' => 'error',
        ];

        $response = $this->from('/contacts/confirm')->post('/contacts', $data);

        $response->assertStatus(302);
        $response->assertRedirect('/contacts/confirm');
        $response->assertSessionHasErrors([
            'category_id',
            'first_name',
            'last_name',
            'gender',
            'email',
            'tel',
            'address',
            'detail',
            'tag_ids',
        ]);

        $this->assertDatabaseCount('contacts', 0);
        $this->assertDatabaseCount('contact_tag', 0);
    }
}
