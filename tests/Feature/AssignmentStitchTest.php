<?php

namespace Tests\Feature;

use App\Http\Controllers\admin\DieuKhienPhanCongHuongDanVien;
use App\Models\admin\DuLieuPhanCongHuongDanVien;
use App\Services\NgonNguDoan;
use Illuminate\Http\Request;
use Tests\TestCase;

class AssignmentStitchTest extends TestCase
{
    public function test_filters_preserve_all_assignment_data_for_schedule_checks(): void
    {
        $groups = collect([
            (object) ['id' => 10, 'groupNumber' => 1, 'title' => 'Sa Pa', 'startDate' => '2026-11-14'],
            (object) ['id' => 10, 'groupNumber' => 2, 'title' => 'Sa Pa', 'startDate' => '2026-11-14'],
            (object) ['id' => 20, 'groupNumber' => 1, 'title' => 'Đà Nẵng', 'startDate' => '2026-12-01'],
        ]);
        $assignments = collect([(object) ['tour_id' => 10, 'groupNumber' => 1, 'guide_id' => 2]]);
        $model = \Mockery::mock(DuLieuPhanCongHuongDanVien::class);
        $model->shouldReceive('getGuides')->andReturn(collect());
        $model->shouldReceive('getTours')->andReturn($groups);
        $model->shouldReceive('getAssignments')->andReturn($assignments);
        $languages = \Mockery::mock(NgonNguDoan::class);
        $languages->shouldReceive('requirements')->andReturn([]);
        $languages->shouldReceive('summaries')->andReturn([]);
        $this->app->instance(NgonNguDoan::class, $languages);
        $controller = new DieuKhienPhanCongHuongDanVien();
        $property = new \ReflectionProperty($controller, 'assignment');
        $property->setAccessible(true);
        $property->setValue($controller, $model);
        $view = $controller->index(Request::create('/admin/guide-assignment', 'GET', [
            'q' => 'Sa Pa', 'date' => '2026-11-14', 'assignment_state' => 'unassigned',
        ]));
        $data = $view->getData();
        $this->assertSame(1, $data['groupPage']->total());
        $this->assertSame(2, $data['groupPage']->items()[0]->groupNumber);
        $this->assertCount(3, $data['tours']);
        $this->assertCount(1, $data['allAssignments']);
    }

    public function test_directory_has_honest_empty_state(): void
    {
        $this->view('admin.partials.doan-phan-cong', [
            'guides' => collect(), 'assignmentsByGroup' => collect(),
            'groupPage' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, 8),
        ])->assertSee('Không có đoàn phù hợp với bộ lọc.')
            ->assertSee('0 đoàn phù hợp');
    }
}
