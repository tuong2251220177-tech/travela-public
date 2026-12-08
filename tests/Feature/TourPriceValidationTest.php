<?php
namespace Tests\Feature;

use Tests\TestCase;

class TourPriceValidationTest extends TestCase
{
    public function test_decimal_and_negative_prices_are_rejected_before_writing(): void
    {
        \Illuminate\Support\Facades\Schema::create('tbl_tours', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('tourId'); $t->integer('privateRequestId')->nullable();
        });
        \Illuminate\Support\Facades\DB::table('tbl_tours')->insert(['tourId'=>1]);
        $this->withAdminSession(['admin' => true]);
        foreach (['/admin/add-tours', '/admin/edit-tour'] as $url) {
            foreach (['3.590000', '3.590.000', '-3590000'] as $price) {
                $this->postJson($url, ['tourId'=>1, 'price_adult' => $price, 'price_child' => '2490000'])
                    ->assertUnprocessable()->assertJsonValidationErrors('price_adult');
            }
            $this->postJson($url, ['tourId'=>1, 'price_adult' => '3590000', 'price_child' => '2.490000'])
                ->assertUnprocessable()->assertJsonValidationErrors('price_child');
        }
    }
}
