<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Database\Seeders\TagSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_タグの編集画面が正常に表示される()
    {
        $this->seed([TagSeeder::class]);

        $user = User::factory()->create();
        $tag = Tag::first();

        $response = $this->actingAs($user)->get('/admin/tags/'.$tag->id.'/edit');

        $response->assertOk();

        $this->assertEquals($tag->id, $response->viewData('tag')->id);
        $this->assertEquals($tag->name, $response->viewData('tag')->name);
        $this->assertEquals($tag->created_at, $response->viewData('tag')->created_at);
        $this->assertEquals($tag->updated_at, $response->viewData('tag')->updated_at);
    }

    public function test_タグの作成処理が正常に完了する()
    {
        $user = User::factory()->create();

        $data = [
            'name' => '新規タグ',
        ];

        $response = $this->actingAs($user)->post('/admin/tags', $data);

        $response->assertStatus(302);
        $response->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', [
            'name' => $data['name'],
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_タグの更新処理が正常に完了する()
    {
        $user = User::factory()->create();

        $tag = new Tag;
        $tag->id = 1;
        $tag->name = '変更前タグ';
        $tag->save();

        $data = [
            'name' => '変更後タグ',
        ];

        $response = $this->actingAs($user)->put('/admin/tags/'.$tag->id, $data);

        $response->assertStatus(302);
        $response->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => $data['name'],
        ]);

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_タグの削除処理が正常に完了する()
    {
        $user = User::factory()->create();

        $tag = new Tag;
        $tag->id = 1;
        $tag->name = '削除タグ';
        $tag->save();

        $response = $this->actingAs($user)->delete('/admin/tags/'.$tag->id);

        $response->assertStatus(302);
        $response->assertRedirect('/admin');
        $this->assertDatabaseCount('tags', 0);
    }

    public function test_未認証ユーザーはタグ操作が拒否されログイン画面にリダイレクトされる()
    {
        $tag = new Tag;
        $tag->id = 1;
        $tag->name = '旧タグ';
        $tag->save();

        $data = [
            'name' => '新タグ',
        ];

        $responseGet = $this->get('/admin/tags/'.$tag->id.'/edit');
        $responsePost = $this->post('/admin/tags', $data);
        $responsePut = $this->put('/admin/tags/'.$tag->id, $data);
        $responseDel = $this->delete('/admin/tags/'.$tag->id);

        $this->assertGuest();

        $responseGet->assertStatus(302);
        $responseGet->assertRedirect('/login');
        $responsePost->assertStatus(302);
        $responsePost->assertRedirect('/login');
        $responsePut->assertStatus(302);
        $responsePut->assertRedirect('/login');
        $responseDel->assertStatus(302);
        $responseDel->assertRedirect('/login');

        $this->assertDatabaseHas('tags', [
            'id' => $tag->id,
            'name' => $tag->name,
        ]);
        $this->assertDatabaseCount('tags', 1);
    }
}
