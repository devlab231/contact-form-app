<?php

namespace Tests\Unit;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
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
}
