<?php

namespace Tests\Feature;

use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class TripResolutionLayoutTest extends TestCase
{
    public function test_duplicate_and_overdue_forms_keep_separate_actions(): void
    {
        $row = ['tour_id'=>45, 'groupNumber'=>1, 'title'=>'<script>test</script>', 'endDate'=>'2026-11-12 18:00:00', 'username'=>'guide', 'tour_status'=>'assigned'];
        $groups = collect([
            collect([(object) ($row + ['assignment_id'=>1]), (object) ($row + ['assignment_id'=>2])]),
            collect([(object) (array_replace($row, ['groupNumber'=>2, 'assignment_id'=>3]))]),
        ]);
        $this->view('admin.partials.trip-resolution-content', ['groups'=>$groups, 'history'=>null, 'errors'=>new ViewErrorBag()])
            ->assertSee('Phân công trùng')->assertSee('Chuyến quá hạn')
            ->assertSee('Đã phân công')->assertSee('value="duplicate"', false)
            ->assertSee('value="completed"', false)->assertSee('value="cancelled"', false)
            ->assertSee('Chọn kết quả đã xác minh')
            ->assertSee('class="resolution-form-actions"', false)
            ->assertDontSee('<footer>', false)
            ->assertSee('minlength="10"', false)->assertSee('maxlength="2000"', false)
            ->assertSee(route('admin.trip-resolution.store'), false)
            ->assertSee('Chưa có lịch sử đối soát')
            ->assertDontSee('<script>test</script>', false);
    }

    public function test_empty_state_has_no_resolution_form(): void
    {
        $this->view('admin.partials.trip-resolution-content', ['groups'=>collect(), 'history'=>null, 'errors'=>new ViewErrorBag()])
            ->assertSee('Không có chuyến cần đối soát')
            ->assertSee('Chưa có lịch sử đối soát')
            ->assertDontSee('name="keep_id"', false);
    }
}
