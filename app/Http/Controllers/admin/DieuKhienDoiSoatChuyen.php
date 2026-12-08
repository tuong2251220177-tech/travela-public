<?php
namespace App\Http\Controllers\admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
class DieuKhienDoiSoatChuyen extends Controller {
    public function index() {
        $rows=DB::table('tbl_guide_assignments as a')->join('tbl_tours as t','t.tourId','=','a.tour_id')
            ->leftJoin('tbl_admin as g','g.adminId','=','a.guide_id')->select('a.*','t.title','t.endDate','g.username')->orderBy('a.tour_id')->get();
        $groups=$rows->groupBy(fn($r)=>$r->tour_id.':'.$r->groupNumber)->filter(fn($g)=>$g->count()>1 || ($g->first()->endDate < now()->startOfDay()->toDateTimeString() && in_array($g->first()->tour_status,['assigned','in_progress'])));
        $history=Schema::hasTable('tbl_assignment_resolution_log') ? DB::table('tbl_assignment_resolution_log')->orderByDesc('id')->paginate(15) : null;
        return view('admin.doi-soat-chuyen',compact('groups','history')+['title'=>'Đối soát chuyến đi']);
    }
    public function resolve(Request $request) {
        $v=$request->validate(['tour_id'=>'required|integer','groupNumber'=>'required|integer|min:1','keep_id'=>'required|integer','reason'=>'required|string|min:10|max:2000','action'=>'required|in:duplicate,completed,cancelled']);
        if (!Schema::hasTable('tbl_assignment_resolution_log')) throw ValidationException::withMessages(['reason'=>'Cần chạy migration lịch sử đối soát trước.']);
        DB::transaction(function()use($v,$request){
            $tour=DB::table('tbl_tours')->where('tourId',$v['tour_id'])->lockForUpdate()->first(); abort_unless($tour,404);
            $rows=DB::table('tbl_guide_assignments')->where('tour_id',$v['tour_id'])->where('groupNumber',$v['groupNumber'])->lockForUpdate()->get();
            $keep=$rows->firstWhere('assignment_id',(int)$v['keep_id']); abort_unless($keep,422);
            if ($v['action']==='duplicate') {
                if ($rows->count()<2) throw ValidationException::withMessages(['reason'=>'Đoàn không còn phân công trùng.']);
                // A conflicting closed/progress state must be reviewed rather than silently discarded.
                if ($rows->pluck('tour_status')->unique()->count()>1) throw ValidationException::withMessages(['reason'=>'Các phân công khác trạng thái. Cần đối chiếu lịch sử trước khi gộp.']);
                DB::table('tbl_guide_assignments')->whereIn('assignment_id',$rows->pluck('assignment_id')->reject(fn($id)=>(int)$id===(int)$keep->assignment_id))->delete();
            } else {
                if ($rows->count()!==1 || !in_array($keep->tour_status,['assigned','in_progress']) || !$tour->endDate || \Carbon\Carbon::parse($tour->endDate)->gte(now())) throw ValidationException::withMessages(['reason'=>'Chỉ đối soát chuyến quá hạn chưa đóng và không trùng phân công.']);
                DB::table('tbl_guide_assignments')->where('assignment_id',$keep->assignment_id)->update(['tour_status'=>$v['action'],'summary_report'=>trim(($keep->summary_report ?? '')."\nĐối soát admin: ".$v['reason']),'updated_at'=>now()]);
            }
            $after=DB::table('tbl_guide_assignments')->where('tour_id',$v['tour_id'])->where('groupNumber',$v['groupNumber'])->get();
            DB::table('tbl_assignment_resolution_log')->insert(['tour_id'=>$v['tour_id'],'groupNumber'=>$v['groupNumber'],'actor'=>(string)$request->session()->get('admin'),'action'=>$v['action'],'reason'=>$v['reason'],'before_data'=>$rows->toJson(),'after_data'=>$after->toJson(),'created_at'=>now()]);
        });
        return back()->with('success','Đã đối soát và lưu lịch sử. Đơn đặt và thanh toán không thay đổi.');
    }
}
