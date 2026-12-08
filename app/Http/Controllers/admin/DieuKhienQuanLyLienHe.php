<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuLienHe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DieuKhienQuanLyLienHe extends Controller
{

    private $contact;

    public function __construct()
    {
        $this->contact = new DuLieuLienHe();
    }
    public function index(Request $request)
    {
        $title = 'Liên hệ';

        $filters = $request->validate(['q'=>'nullable|string|max:100', 'status'=>'nullable|in:n,y', 'from'=>'nullable|date_format:Y-m-d', 'to'=>'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : '')]);
        $hasDate = \Illuminate\Support\Facades\Schema::hasColumn('tbl_contact', 'created_at');
        $query = DB::table('tbl_contact')->when(!empty($filters['q']), function ($query) use ($filters) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($search) => $search->where('fullName','like',$term)->orWhere('email','like',$term)->orWhere('message','like',$term));
        });
        if ($hasDate) {
            $query->when(!empty($filters['from']), fn ($query) => $query->whereDate('created_at','>=',$filters['from']))
                ->when(!empty($filters['to']), fn ($query) => $query->whereDate('created_at','<=',$filters['to']));
        }
        $counts = (clone $query)->selectRaw('isReply, COUNT(*) as total')->groupBy('isReply')->pluck('total','isReply');
        $contacts = $query->when(!empty($filters['status']), fn ($query) => $query->where('isReply',$filters['status']))->orderByDesc('contactId')->paginate(15)->withQueryString();
        return view('admin.lien-he', compact('title', 'contacts', 'filters', 'counts', 'hasDate'));
    }

    public function replyContact(Request $request)
    {
        $data = $request->validate(['contactId'=>'required|integer|min:1', 'message'=>'required|string|max:10000']);
        $contactId = $data['contactId'];
        $contact = DB::table('tbl_contact')->where('contactId', $contactId)->first();
        abort_unless($contact, 404);
        $emailReply = $contact->email;
        validator(['email'=>$emailReply], ['email'=>'required|email:rfc'])->validate();
        $messageContent = trim(html_entity_decode(strip_tags(preg_replace('/<\s*(br\s*\/?|\/p|\/div)\s*>/i', "\n", $data['message'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($messageContent === '') throw \Illuminate\Validation\ValidationException::withMessages(['message'=>'Vui lòng nhập nội dung phản hồi.']);
        if (!\Illuminate\Support\Facades\Schema::hasColumns('tbl_contact', ['replyMessage', 'repliedAt', 'repliedBy', 'replyEmail'])) {
            return response()->json(['message'=>'Cần cập nhật dữ liệu lưu phản hồi trước khi gửi thư.'], 503);
        }
        $lock = Cache::lock('contact-reply-'.$contactId, 120);
        if (!$lock->get()) return response()->json(['message'=>'Phản hồi đang được gửi. Vui lòng chờ.'], 409);
        try {
            if (DB::table('tbl_contact')->where('contactId', $contactId)->value('isReply') === 'y') {
                return response()->json(['message'=>'Liên hệ này đã được trả lời.'], 409);
            }
            $sent = Mail::send('admin.emails.thu-tra-loi-lien-he', compact('messageContent'), function ($message) use ($emailReply) {
                $message->to($emailReply)
                    ->subject('Phản hồi liên hệ của khách hàng');
            });
            if (!$sent) throw new \RuntimeException('Mail was not sent');
            // Cập nhật trạng thái
            $dataUpdate = [
                'isReply' => 'y',
                'replyMessage' => $messageContent,
                'repliedAt' => now(),
                'repliedBy' => (string) session('admin'),
                'replyEmail' => $emailReply,
            ];
            $this->contact->updateContact($contactId, $dataUpdate);

            return response()->json([
                'success' => true,
                'message' => 'Phản hồi qua email thành công.',
            ]);
        } catch (\Exception $e) {
            Log::warning('Contact reply failed', ['contactId'=>$contactId, 'exception'=>get_class($e)]);
            return response()->json([
                'success' => false,
                'message' => 'Chưa thể hoàn tất phản hồi. Vui lòng kiểm tra lịch sử gửi thư trước khi thử lại.',
            ], 500);
        } finally {
            $lock->release();
        }
    }
}
