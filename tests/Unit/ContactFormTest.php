<?php

namespace Tests\Unit;

use App\Http\Requests\StoreContactRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_お問い合わせフォーム入力値のバリデーション()
    {
        $request = new StoreContactRequest;
        $rules = $request->rules();

        $this->assertContains('required', $rules['first_name']);
        $this->assertContains('string', $rules['first_name']);
        $this->assertContains('max:255', $rules['first_name']);

        $this->assertContains('required', $rules['last_name']);
        $this->assertContains('string', $rules['last_name']);
        $this->assertContains('max:255', $rules['last_name']);

        $this->assertContains('required', $rules['gender']);
        $this->assertContains('integer', $rules['gender']);
        $this->assertContains('in:1,2,3', $rules['gender']);

        $this->assertContains('required', $rules['email']);
        $this->assertContains('string', $rules['email']);
        $this->assertContains('email', $rules['email']);
        $this->assertContains('max:255', $rules['email']);

        $this->assertContains('required', $rules['tel']);
        $this->assertContains('string', $rules['tel']);
        $this->assertContains('regex:/^[0-9]{10,11}$/', $rules['tel']);

        $this->assertContains('required', $rules['address']);
        $this->assertContains('string', $rules['address']);
        $this->assertContains('max:255', $rules['address']);

        $this->assertContains('nullable', $rules['building']);
        $this->assertContains('string', $rules['building']);
        $this->assertContains('max:255', $rules['building']);

        $this->assertContains('required', $rules['category_id']);
        $this->assertContains('integer', $rules['category_id']);
        $this->assertContains('exists:categories,id', $rules['category_id']);

        $this->assertContains('required', $rules['detail']);
        $this->assertContains('string', $rules['detail']);
        $this->assertContains('max:120', $rules['detail']);

        $this->assertContains('nullable', $rules['tag_ids']);
        $this->assertContains('array', $rules['tag_ids']);

        $this->assertContains('integer', $rules['tag_ids.*']);
        $this->assertContains('exists:tags,id', $rules['tag_ids.*']);
    }

    public function test_お問い合わせフォーム入力値の不正な電話番号を拒否()
    {
        $request = new StoreContactRequest;

        $invalidTel = [
            'tel' => '12345',
        ];

        $validator = Validator::make($invalidTel, $request->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('tel'));
    }
}
