<?php

namespace Tests\Unit;

use App\Http\Requests\StoreTagRequest;
use App\Http\Requests\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_タグ新規登録のバリデーション()
    {
        $request = new StoreTagRequest;
        $rules = $request->rules();

        $this->assertContains('required', $rules['name']);
        $this->assertContains('string', $rules['name']);
        $this->assertContains('max:50', $rules['name']);
        $this->assertContains('unique:tags,name', $rules['name']);
    }

    public function test_タグ更新のバリデーション()
    {
        $tag = new Tag;
        $tag->id = 1;
        $tag->name = '質問';
        $tag->save();

        $request = new UpdateTagRequest;

        $route = new Route('PUT', 'tags/{tag}', []);
        $route->bind($request);
        $route->setParameter('tag', $tag);

        $request->setRouteResolver(fn () => $route);

        $rules = $request->rules();

        $this->assertContains('required', $rules['name']);
        $this->assertContains('string', $rules['name']);
        $this->assertContains('max:50', $rules['name']);
        $this->assertContains(
            'unique:tags,name,'.$tag->id,
            $rules['name']
        );
    }

    public function test_更新時に重複するタグ名を拒否する()
    {
        $originTag = new Tag;
        $originTag->name = '質問';
        $originTag->save();

        $sameTag = new Tag;
        $sameTag->name = '要望';
        $sameTag->save();

        $request = new UpdateTagRequest;

        $route = new Route('PUT', 'tags/{tag}', []);
        $route->bind($request);
        $route->setParameter('tag', $originTag);

        $request->setRouteResolver(fn () => $route);

        $rules = $request->rules();

        $data = [
            'name' => '要望',
        ];

        $validator = Validator::make($data, $rules);

        $this->assertTrue($validator->fails());

        $this->assertTrue(
            $validator->errors()->has('name')
        );
    }
}
