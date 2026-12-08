<?php

namespace Tests\Feature;

use App\Http\Controllers\admin\DieuKhienPhuongTienTour;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransportImageTest extends TestCase
{
    private function image()
    {
        return UploadedFile::fake()->createWithContent('car.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1X8AAAAASUVORK5CYII='));
    }
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('transport');
        Schema::create('tbl_tours', function (Blueprint $table) {
            $table->increments('tourId');
        });
        Schema::create('tbl_tour_transport_options', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('tourId');
            $table->string('name');
            $table->integer('surcharge');
            $table->string('chargeUnit');
            $table->boolean('active');
            $table->string('imagePath')->nullable();
            $table->timestamps();
        });
        DB::table('tbl_tours')->insert(['tourId' => 1]);
        Route::post('/test/transport', fn (\Illuminate\Http\Request $request) => app(DieuKhienPhuongTienTour::class)->store($request, 1));
        Route::post('/test/transport/{option}', fn (\Illuminate\Http\Request $request, $option) => app(DieuKhienPhuongTienTour::class)->update($request, 1, (int) $option));
    }

    public function test_upload_replace_keep_and_remove_image(): void
    {
        $fields = ['name' => 'Xe riêng', 'surcharge' => 200000, 'chargeUnit' => 'person', 'active' => 1];
        $this->post('/test/transport', $fields + ['image' => $this->image()])->assertRedirect();
        $option = DB::table('tbl_tour_transport_options')->first();
        Storage::disk('transport')->assertExists($option->imagePath);
        $this->post('/test/transport/'.$option->id, $fields)->assertRedirect();
        $this->assertSame($option->imagePath, DB::table('tbl_tour_transport_options')->value('imagePath'));
        $this->post('/test/transport/'.$option->id, $fields + ['image' => $this->image()])->assertRedirect();
        $replacement = DB::table('tbl_tour_transport_options')->value('imagePath');
        Storage::disk('transport')->assertMissing($option->imagePath);
        Storage::disk('transport')->assertExists($replacement);
        $this->post('/test/transport/'.$option->id, $fields + ['remove_image' => 1])->assertRedirect();
        $this->assertNull(DB::table('tbl_tour_transport_options')->value('imagePath'));
        Storage::disk('transport')->assertMissing($replacement);
    }

    public function test_invalid_files_and_foreign_options_are_rejected(): void
    {
        $fields = ['name' => 'Xe', 'surcharge' => 0, 'chargeUnit' => 'booking', 'active' => 1];
        $this->postJson('/test/transport', $fields + ['image' => UploadedFile::fake()->create('bad.svg', 1, 'image/svg+xml')])->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->postJson('/test/transport', $fields + ['image' => $this->image()->size(5121)])->assertUnprocessable();
        DB::table('tbl_tour_transport_options')->insert(['id' => 9, 'tourId' => 2, 'name' => 'Other', 'surcharge' => 0, 'chargeUnit' => 'person', 'active' => 1]);
        $this->postJson('/test/transport/9', $fields + ['image' => $this->image()])->assertNotFound();
        $this->assertSame([], Storage::disk('transport')->allFiles());
    }
}
