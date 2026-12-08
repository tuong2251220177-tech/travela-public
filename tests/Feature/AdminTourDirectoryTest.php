<?php

namespace Tests\Feature;

use App\Http\Controllers\admin\DieuKhienQuanLyTour;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminTourDirectoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('tbl_tours', function (Blueprint $table) {
            $table->increments('tourId'); $table->string('title'); $table->string('domain')->default('b');
            $table->string('destination')->default('Hà Nội'); $table->boolean('availability')->default(true);
            $table->dateTime('startDate')->nullable(); $table->dateTime('endDate')->nullable();
            $table->integer('priceAdult')->default(100000); $table->integer('priceChild')->default(50000);
            $table->integer('privateRequestId')->nullable();
        });
        Schema::create('tbl_images', function (Blueprint $table) {
            $table->increments('id'); $table->integer('tourId'); $table->string('imageURL');
        });
        foreach (range(1, 12) as $id) {
            DB::table('tbl_tours')->insert(['tourId'=>$id, 'title'=>'Tour '.$id, 'availability'=>$id !== 2,
                'startDate'=>'2026-11-14 08:00:00', 'endDate'=>'2026-11-16 18:00:00', 'privateRequestId'=>$id === 12 ? 9 : null]);
        }
    }

    private function directory(array $filters = []): array
    {
        return app(DieuKhienQuanLyTour::class)->index(Request::create('/admin/tours', 'GET', $filters))->getData();
    }

    public function test_directory_excludes_private_tours_and_paginates(): void
    {
        $data = $this->directory();
        $this->assertSame(11, $data['tours']->total());
        $this->assertCount(10, $data['tours']);
        $this->assertSame(11, $data['tours']->first()->tourId);
        $next = $this->directory(['page'=>2]);
        $this->assertSame(1, $next['tours']->first()->tourId);
    }

    public function test_filters_include_disabled_tours_and_same_day_departures(): void
    {
        $data = $this->directory(['availability'=>'0','from'=>'14/11/2026','to'=>'14/11/2026','domain'=>'b']);
        $this->assertSame([2], $data['tours']->pluck('tourId')->all());
        $this->assertSame(0, $this->directory(['domain'=>'n'])['tours']->total());
        $this->assertSame([9], $this->directory(['q'=>'#9'])['tours']->pluck('tourId')->all());
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->directory(['from'=>'15/11/2026','to'=>'14/11/2026']);
    }

    public function test_view_escapes_names_and_preserves_edit_hooks(): void
    {
        DB::table('tbl_tours')->where('tourId',11)->update(['title'=>'<script>alert(1)</script>']);
        $this->view('admin.partials.tours-directory', $this->directory() + ['errors'=>new ViewErrorBag()])
            ->assertSee('data-target="#edit-tour-modal"', false)
            ->assertSee('data-tourId="11"', false)
            ->assertSee('Ngừng mở đặt')
            ->assertSee('Phương tiện')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('delete-tour');
        $this->view('admin.partials.tours-directory', $this->directory(['q'=>'missing']) + ['errors'=>new ViewErrorBag()])
            ->assertSee('Không tìm thấy tour phù hợp')->assertSee('Xóa bộ lọc');
    }

    public function test_edit_information_layout_preserves_existing_fields_and_date_lock(): void
    {
        $this->view('admin.partials.tour-edit-information')
            ->assertSee('A. Thông tin cơ bản')
            ->assertSee('B. Quy mô đoàn')
            ->assertSee('C. Giá tour')
            ->assertSee('D. Thời gian hành trình')
            ->assertSee('id="form-step1"', false)
            ->assertSee('id="description"', false)
            ->assertSee('id="edit-date-hint"', false)
            ->assertSee('name="start_date" placeholder="dd/mm/yyyy" required disabled', false)
            ->assertSee('data-edit-price="price_child"', false)
            ->assertSee('id="tour-edit-dirty"', false)
            ->assertSee('trạng thái mở đặt được giữ nguyên')
            ->assertDontSee('Lưu nháp');
    }
}
