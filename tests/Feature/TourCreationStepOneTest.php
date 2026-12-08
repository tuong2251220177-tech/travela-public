<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TourCreationStepOneTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('tbl_tours', function (Blueprint $table) {
            $table->string('coverImage')->nullable();
            $table->increments('tourId');
            foreach (['title', 'description', 'images', 'pickupPoint', 'itinerary', 'destination', 'domain', 'startDate', 'endDate', 'time', 'duration'] as $field) {
                $table->text($field);
            }
            foreach (['quantity', 'maxGuests', 'minGuests', 'priceAdult', 'priceChild', 'availability'] as $field) {
                $table->integer($field);
            }
        });
        $this->withAdminSession(['admin' => true]);
        Schema::create('tbl_images', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('tourId');
            $table->string('imageURL');
            $table->string('description');
        });
        Schema::create('tbl_timeline', function (Blueprint $table) {
            $table->increments('timelineId');
            $table->integer('tourId');
            $table->string('title');
            $table->text('description');
        });
    }

    private function payload(): array
    {
        return ['name' => 'Tour thử nghiệm', 'description' => '<p>Mô tả tour</p>', 'destination' => 'Huế', 'domain' => 't',
            'pickup_point' => 'Bến xe', 'number' => 20, 'minGuests' => 5, 'price_adult' => 10000, 'price_child' => 5000,
            'start_date' => '20/12/2026', 'end_date' => '22/12/2026', 'creation_key' => '224308ec-779c-4ea3-9ff2-6eba80197751'];
    }

    public function test_returning_and_retrying_update_the_same_unfinished_tour(): void
    {
        $payload = $this->payload();
        $created = $this->postJson('/admin/add-tours', $payload)->assertOk()->json('tourId');
        $payload['name'] = 'Tên đã sửa';
        $this->postJson('/admin/add-tours', $payload)->assertOk()->assertJson(['tourId' => $created]);
        $payload['tourId'] = $created;
        $payload['price_adult'] = 20000;
        $this->postJson('/admin/add-tours', $payload)->assertOk();
        $this->assertSame(1, DB::table('tbl_tours')->count());
        $this->assertDatabaseHas('tbl_tours', ['tourId' => $created, 'title' => 'Tên đã sửa', 'priceAdult' => 20000, 'availability' => 0]);
    }

    public function test_invalid_information_does_not_create_a_tour(): void
    {
        foreach (['minGuests' => 21, 'price_adult' => -1, 'end_date' => '19/12/2026', 'description' => '<p>&nbsp;</p>', 'domain' => 'invalid'] as $field => $value) {
            $this->postJson('/admin/add-tours', array_replace($this->payload(), [$field => $value]))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertSame(0, DB::table('tbl_tours')->count());
    }

    public function test_cannot_update_a_tour_outside_the_creation_session(): void
    {
        $this->postJson('/admin/add-tours', array_merge($this->payload(), ['tourId' => 123]))->assertForbidden();
    }

    public function test_creation_images_retry_remove_limit_and_completion_guard(): void
    {
        $tourId = $this->postJson('/admin/add-tours', $this->payload())->assertOk()->json('tourId');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2ioAAAAASUVORK5CYII=');
        $keys = [];
        $files = [];
        try {
            $this->postJson('/admin/add-timeline', ['tourId' => $tourId])->assertUnprocessable()->assertJsonValidationErrors('images');
            for ($index = 0; $index < 5; $index++) {
                $keys[] = (string) \Illuminate\Support\Str::uuid();
                $response = $this->postJson('/admin/add-images-tours', ['tourId' => $tourId, 'upload_key' => $keys[$index], 'image' => UploadedFile::fake()->createWithContent('tour.png', $png)])->assertOk();
                $files[] = $response->json('data.filename');
            }
            $this->postJson('/admin/add-images-tours', ['tourId' => $tourId, 'upload_key' => $keys[0], 'image' => UploadedFile::fake()->createWithContent('tour.png', $png)])->assertOk()->assertJsonPath('data.filename', $files[0]);
            $this->assertSame(5, DB::table('tbl_images')->count());
            $this->postJson('/admin/add-images-tours', ['tourId' => $tourId, 'upload_key' => (string) \Illuminate\Support\Str::uuid(), 'image' => UploadedFile::fake()->createWithContent('sixth.png', $png)])->assertUnprocessable();
            $this->postJson('/admin/remove-creation-image', ['tourId' => $tourId + 1, 'upload_key' => $keys[0]])->assertForbidden();
            $this->postJson('/admin/remove-creation-image', ['tourId' => $tourId, 'upload_key' => $keys[0]])->assertOk();
            $this->assertSame(4, DB::table('tbl_images')->count());
            $this->assertFileDoesNotExist(public_path('admin/assets/images/gallery-tours/' . $files[0]));
            $this->postJson('/admin/add-timeline', ['tourId' => $tourId])->assertUnprocessable()->assertJsonValidationErrors('images');
            $this->postJson('/admin/remove-creation-image', ['tourId' => $tourId, 'upload_key' => $keys[0]])->assertOk();
        } finally {
            foreach ($files as $filename) {
                $path = public_path('admin/assets/images/gallery-tours/' . $filename);
                if (is_file($path)) unlink($path);
            }
        }
    }

    private function itineraryPayload(int $tourId, int $days = 3): array
    {
        $payload = ['tourId' => $tourId, 'creation_key' => $this->payload()['creation_key']];
        for ($day = 1; $day <= $days; $day++) {
            $payload['day-' . $day] = 'Ngày ' . $day;
            $payload['itinerary-' . $day] = '<p>Tham quan ngày ' . $day . '</p>';
        }
        return $payload;
    }

    private function prepareTourWithImages(): int
    {
        $tourId = $this->postJson('/admin/add-tours', $this->payload())->assertOk()->json('tourId');
        for ($index = 0; $index < 5; $index++) {
            DB::table('tbl_images')->insert(['tourId' => $tourId, 'imageURL' => 'fixture-' . $index . '.png', 'description' => 'Fixture']);
        }
        return $tourId;
    }

    public function test_itinerary_requires_exact_days_and_real_content_before_opening(): void
    {
        $tourId = $this->prepareTourWithImages();
        $this->postJson('/admin/add-timeline', $this->itineraryPayload($tourId, 2))->assertUnprocessable()->assertJsonValidationErrors('day-3');
        $this->postJson('/admin/add-timeline', $this->itineraryPayload($tourId, 4))->assertUnprocessable()->assertJsonValidationErrors('timeline');
        $payload = $this->itineraryPayload($tourId);
        $payload['itinerary-2'] = '<p>&nbsp;<br></p>';
        $this->postJson('/admin/add-timeline', $payload)->assertUnprocessable()->assertJsonValidationErrors('itinerary-2');
        $payload = $this->itineraryPayload($tourId);
        $payload['day-1'] = str_repeat('x', 256);
        $this->postJson('/admin/add-timeline', $payload)->assertUnprocessable()->assertJsonValidationErrors('day-1');
        $this->assertSame(0, DB::table('tbl_timeline')->count());
        $this->assertDatabaseHas('tbl_tours', ['tourId' => $tourId, 'availability' => 0]);
    }

    public function test_itinerary_completion_is_atomic_and_retry_does_not_duplicate_or_overwrite(): void
    {
        $tourId = $this->prepareTourWithImages();
        $payload = $this->itineraryPayload($tourId);
        $this->postJson('/admin/add-timeline', $payload)->assertOk()->assertJson(['success' => true, 'redirect' => route('admin.tours')]);
        $this->assertDatabaseHas('tbl_tours', ['tourId' => $tourId, 'availability' => 1]);
        $this->assertSame(3, DB::table('tbl_timeline')->count());
        $payload['day-1'] = 'Must not overwrite';
        $this->postJson('/admin/add-timeline', $payload)->assertOk()->assertJson(['success' => true]);
        $this->assertSame(3, DB::table('tbl_timeline')->count());
        $this->assertDatabaseMissing('tbl_timeline', ['title' => 'Must not overwrite']);
        unset($payload['creation_key']);
        $this->postJson('/admin/add-timeline', $payload)->assertForbidden();
    }

    public function test_cover_must_belong_to_the_tour_and_is_saved_on_completion(): void
    {
        $tourId = $this->prepareTourWithImages();
        $payload = $this->itineraryPayload($tourId);
        $payload['cover_image'] = 'someone-elses.png';
        $this->postJson('/admin/add-timeline', $payload)->assertUnprocessable()->assertJsonValidationErrors('cover_image');
        $this->assertSame(0, DB::table('tbl_timeline')->count());
        $this->assertDatabaseHas('tbl_tours', ['tourId' => $tourId, 'availability' => 0]);
        $payload['cover_image'] = 'fixture-3.png';
        $this->postJson('/admin/add-timeline', $payload)->assertOk();
        $this->assertDatabaseHas('tbl_tours', ['tourId' => $tourId, 'coverImage' => 'fixture-3.png']);
    }

    public function test_itinerary_uses_saved_dates_after_returning_to_step_one(): void
    {
        $tourId = $this->prepareTourWithImages();
        $this->postJson('/admin/add-tours', array_merge($this->payload(), ['tourId' => $tourId, 'end_date' => '21/12/2026']))->assertOk();
        $this->postJson('/admin/add-timeline', $this->itineraryPayload($tourId, 3))->assertUnprocessable();
        $this->postJson('/admin/add-timeline', $this->itineraryPayload($tourId, 2))->assertOk();
        $this->assertSame(2, DB::table('tbl_timeline')->count());
    }
}
