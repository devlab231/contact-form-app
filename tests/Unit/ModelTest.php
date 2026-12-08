<?php

namespace Tests\Unit;

use App\Http\Requests\StoreContactRequest;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

        public function test_カテゴリに紐づくお問い合わせを取得できる()
    {
        $category = new Category();
        $category->content = '商品のお届けについて';
        $category->save();

        $otherCategory = new Category();
        $otherCategory->content = '商品の交換について';
        $otherCategory->save();

        $contact1 = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $contact2 = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $otherContact = Contact::factory()->create([
            'category_id' => $otherCategory->id,
        ]);

        $contacts = $category->contacts()->get();

        $this->assertCount(2, $contacts);
        $this->assertTrue($contacts->contains($contact1));
        $this->assertTrue($contacts->contains($contact2));
        $this->assertFalse($contacts->contains($otherContact));
    }
    
    public function test_お問い合わせには複数のカテゴリを登録できない()
    {
        $category = new Category;
        $category->content = '商品のお届けについて';
        $category->save();

        $otherCategory = new Category;
        $otherCategory->content = '商品の交換について';
        $otherCategory->save();

        $request = new StoreContactRequest;

        $data = [
            'category_id' => [
                $category->id,
                $otherCategory->id,
            ],
        ];

        $validator = Validator::make(
            $data,
            $request->rules()
        );

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('category_id')
        );
    }

    public function test_お問い合わせは複数のタグと同期する()
    {
        $tag1 = new Tag;
        $tag1->name = '質問';
        $tag1->save();

        $tag2 = new Tag;
        $tag2->name = '要望';
        $tag2->save();

        $tag3 = new Tag;
        $tag3->name = '不具合報告';
        $tag3->save();

        $category = new Category;
        $category->content = '商品のお届けについて';
        $category->save();

        $contact1 = Contact::factory()->create([
            'category_id' => $category->id,
        ]);

        $contact1->tags()->attach([$tag1->id, $tag2->id]);
        $contact1->tags()->sync([$tag2->id, $tag3->id]);

        $tags = $contact1->tags()->get();

        $this->assertFalse($tags->contains($tag1));
        $this->assertTrue($tags->contains($tag2));
        $this->assertTrue($tags->contains($tag3));
        $this->assertCount(2, $tags);
    }

    public function test_1つのタグが複数のお問い合わせに紐づいている()
    {
        $tag = new Tag;
        $tag->name = '質問';
        $tag->save();

        $category = new Category;
        $category->content = '商品のお届けについて';
        $category->save();

        [$contact1, $contact2, $contact3] = Contact::factory()->count(3)->create([
            'category_id' => $category->id,
        ]);

        $contact1->tags()->attach([$tag->id]);
        $contact2->tags()->attach([$tag->id]);
        $contact3->tags()->attach([$tag->id]);

        $contacts = $tag->contacts()->get();

        $this->assertTrue($contact1->tags()->get()->contains($tag));
        $this->assertTrue($contact2->tags()->get()->contains($tag));
        $this->assertTrue($contact3->tags()->get()->contains($tag));
        $this->assertCount(3, $contacts);
    }
}
