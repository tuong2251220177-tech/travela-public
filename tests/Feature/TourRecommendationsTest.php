<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Services\GoiYTour;
use Illuminate\Support\Facades\{Http, DB, Schema};
use Illuminate\Database\Schema\Blueprint;

class TourRecommendationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.recommendations.enabled'=>true, 'services.recommendations.url'=>'http://recommendations.test']);
    }

    public function test_valid_ids_are_unique_and_current_tour_is_excluded(): void
    {
        Http::fake(['*'=>Http::response(['related_tours'=>[3,'2',3,1,0,-1,[],true,'1e2','2.5']])]);
        $this->assertSame([3,2], app(GoiYTour::class)->forTour(1));
        Http::assertSent(fn ($request)=>$request->url()==='http://recommendations.test/api/tour-recommendations?tour_id=1');
    }

    public function test_malformed_and_failed_responses_return_no_recommendations(): void
    {
        Http::fake(['*'=>Http::sequence()->push(['recommended_tours'=>null])->push(['recommended_tours'=>'invalid'])
            ->push(['recommended_tours'=>['bad'=>1]])->push(['recommended_tours'=>range(1,101)])
            ->push('not json')->push([],503)]);
        for ($i=0;$i<6;$i++) $this->assertSame([], app(GoiYTour::class)->forUser(10));
    }

    public function test_connection_failure_returns_no_recommendations(): void
    {
        Http::fake(function () { throw new \Illuminate\Http\Client\ConnectionException('test timeout'); });
        $this->assertSame([], app(GoiYTour::class)->forUser(10));
    }

    public function test_disabled_service_makes_no_requests(): void
    {
        Http::fake();
        config(['services.recommendations.enabled'=>false]);
        $this->assertSame([], app(GoiYTour::class)->forTour(1));
        Http::assertNothingSent();
    }

    public function test_database_results_preserve_rank_and_exclude_private_and_hidden_tours(): void
    {
        Schema::create('tbl_tours', function (Blueprint $t) {
            $t->string('coverImage')->nullable(); $t->increments('tourId'); $t->date('startDate')->nullable(); $t->boolean('availability')->default(true); $t->integer('privateRequestId')->nullable(); });
        Schema::create('tbl_images', function (Blueprint $t) { $t->integer('tourId'); $t->string('imageURL'); });
        Schema::create('tbl_reviews', function (Blueprint $t) { $t->integer('tourId'); $t->integer('rating'); });
        foreach ([1,2,3,4] as $id) DB::table('tbl_tours')->insert(['tourId'=>$id,'startDate'=>now('Asia/Ho_Chi_Minh')->toDateString()]);
        DB::table('tbl_tours')->where('tourId',3)->update(['privateRequestId'=>7]);
        DB::table('tbl_tours')->where('tourId',4)->update(['availability'=>false]);
        DB::table('tbl_tours')->insert(['tourId'=>5, 'startDate'=>now('Asia/Ho_Chi_Minh')->subDay()->toDateString()]);
        DB::table('tbl_tours')->insert(['tourId'=>6, 'startDate'=>null]);
        DB::table('tbl_images')->insert([
            ['tourId' => 2, 'imageURL' => 'a.jpg'],
            ['tourId' => 2, 'imageURL' => 'z-cover.jpg'],
        ]);
        DB::table('tbl_tours')->where('tourId', 2)->update(['coverImage' => 'z-cover.jpg']);
        $model = new \App\Models\clients\DuLieuTour;
        $this->assertSame('z-cover.jpg', $model->getAllTours()->firstWhere('tourId', 2)->images->first());
        $this->assertSame('z-cover.jpg', (new \App\Models\clients\DuLieuTrangChu)->getHomeTours()->firstWhere('tourId', 2)->images->first());
        $this->assertSame([2,1], (new \App\Models\clients\DuLieuTour)->toursRecommendation([5,6,3,2,4,1,99])->pluck('tourId')->all());
    }
}
