<?php

namespace Tests\Feature;

use App\Models\clients\DuLieuTour;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomeSearchTest extends TestCase
{
    public function test_home_search_paginates_all_available_tours_and_filters_departure_dates(): void
    {
        Schema::create('tbl_tours', function (Blueprint $table) {
            $table->increments('tourId');
            $table->string('destination');
            $table->date('startDate');
            $table->date('endDate');
            $table->boolean('availability');
        });
        Schema::create('tbl_images', function (Blueprint $table) {
            $table->integer('tourId');
            $table->string('imageURL');
        });
        Schema::create('tbl_reviews', function (Blueprint $table) {
            $table->integer('tourId');
            $table->integer('rating');
        });
        for ($index = 0; $index < 14; $index++) {
            DB::table('tbl_tours')->insert([
                'destination' => 'Hội An', 'startDate' => '2026-12-19',
                'endDate' => '2026-12-22', 'availability' => $index < 13,
            ]);
        }
        $model = new DuLieuTour();
        $all = $model->searchTours([], true);
        $this->assertSame(13, $all->total());
        $this->assertCount(12, $all);
        $this->assertTrue($all->hasMorePages());
        $dates = ['startDate' => '2026-12-19', 'endDate' => '2026-12-19'];
        $this->assertSame(13, $model->searchTours($dates, true)->total());
        $this->assertCount(0, $model->searchTours($dates));
        $this->assertSame(0, $model->searchTours(['destination' => 'Huế'], true)->total());
        $this->assertSame(0, $model->searchTours(['startDate' => '2026-12-20'], true)->total());
    }
}
