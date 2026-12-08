<?php
namespace App\Http\Controllers\admin;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class DieuKhienBaoCaoSuCo extends Controller {
    public function index(Request $request) {
        $v=$request->validate(['tour_id'=>'nullable|integer|min:1','groupNumber'=>'nullable|integer|min:1','status'=>'nullable|in:pending,in_progress,resolved']);
        $ready=Schema::hasTable('tbl_guide_incidents');
        $handlingReady=$ready && Schema::hasColumn('tbl_guide_incidents','status');
        $reports=$ready ? DB::table('tbl_guide_incidents')
            ->when($v['tour_id'] ?? null,fn($q,$id)=>$q->where('tour_id',$id))
            ->when($v['groupNumber'] ?? null,fn($q,$group)=>$q->where('groupNumber',$group))
            ->when($handlingReady && !empty($v['status']),fn($q)=>$q->where('status',$v['status']))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString() : null;
        $history=$handlingReady ? DB::table('tbl_incident_history')->whereIn('incident_id',$reports->pluck('id'))->orderBy('id')->get()->groupBy('incident_id') : collect();
        $tours=DB::table('tbl_tours')->select('tourId','title')->orderBy('title')->get();
        return view('admin.bao-cao-su-co',compact('reports','ready','tours','handlingReady','history')+['title'=>'Báo cáo sự cố']);
    }
    public function handle(Request $request, int $id) {
        $v=$request->validate(['status'=>'required|in:in_progress,resolved','response'=>'required|string|max:5000','version'=>'required|integer|min:0']);
        if (!Schema::hasColumn('tbl_guide_incidents','status')) throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Cần cập nhật database xử lý sự cố.']);
        DB::transaction(function()use($v,$id,$request){
            $report=DB::table('tbl_guide_incidents')->where('id',$id)->lockForUpdate()->first(); abort_unless($report,404);
            if ((int)$report->version !== (int)$v['version']) throw \Illuminate\Validation\ValidationException::withMessages(['version'=>'Báo cáo vừa được cập nhật. Tải lại trang để xem kết quả mới nhất.']);
            if ($report->status === 'resolved' || ($report->status === 'pending' && $v['status'] !== 'in_progress')) throw \Illuminate\Validation\ValidationException::withMessages(['status'=>'Cần tiếp nhận trước khi hoàn tất. Báo cáo đã xử lý được khóa.']);
            $actor=(string)$request->session()->get('admin');
            DB::table('tbl_incident_history')->insert(['incident_id'=>$id,'actor'=>$actor,'from_status'=>$report->status,'to_status'=>$v['status'],'response'=>$v['response'],'created_at'=>now()]);
            DB::table('tbl_guide_incidents')->where('id',$id)->update(['status'=>$v['status'],'admin_response'=>$v['response'],'handled_by'=>$actor,'handled_at'=>now(),'resolved_at'=>$v['status']==='resolved' ? now() : null,'version'=>$report->version+1,'updated_at'=>now()]);
        });
        return back()->with('incident_success','Đã lưu kết quả xử lý. Hướng dẫn viên có thể xem phản hồi trong báo cáo.');
    }
}
