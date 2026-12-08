<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response()
    {
        \Illuminate\Support\Facades\Schema::create('tbl_tours', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('tourId'); $t->string('title'); $t->boolean('availability')->default(true);
            foreach (['description','time','destination'] as $name) $t->string($name)->nullable();
            foreach (['priceAdult','priceChild','quantity'] as $name) $t->integer($name)->default(0);
        });
        \Illuminate\Support\Facades\Schema::create('tbl_booking', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('bookingId'); $t->integer('tourId'); $t->string('bookingStatus');
        });
        \Illuminate\Support\Facades\Schema::create('tbl_users', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('userId'); $t->string('userName');
        });
        \Illuminate\Support\Facades\Schema::create('tbl_reviews', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('reviewId'); $t->integer('tourId'); $t->integer('userId');
            $t->text('comment'); $t->integer('rating'); $t->timestamp('timestamp');
        });
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
