<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DieuKhienLienHe extends Controller
{
    public function index()
    {
        $title = 'Liên hệ';
        return view('clients.lien-he', compact('title'));
    }

    public function createContact(Request $req){
        $req->validate([
            'name' => 'required|string|max:100',
            'phone_number' => ['required','string','regex:/^(0[0-9]{9}|\+84[0-9]{9})$/'],
            'email' => 'required|string|email:rfc|max:254',
            'message' => 'required|string|max:5000',
        ], ['phone_number.regex' => 'Nhập số điện thoại 10 chữ số bắt đầu bằng 0 hoặc +84 và 9 chữ số.']);
        $name = $req->name;
        $phone = $req->phone_number;
        $email = $req->email;
        $message = $req->message;

        $dataContact = [
            'fullName'    => $name,
            'phoneNumber' => $phone,
            'email'       => $email,
            'message'     => $message,
            'created_at'  => now(),
        ];

        $createContact = DB::table('tbl_contact')->insert($dataContact); 

        if($createContact){
            toastr()->success('Gửi thành công. Chúng tôi sẽ sớm liên hệ tới bạn!');
        }else{
            toastr()->error('Có lỗi xảy ra. Xin vui lòng thử lại');
        }
        return redirect()->route('contact')->with(
            $createContact ? 'contact_success' : 'contact_error',
            $createContact ? 'Đã gửi lời nhắn. Travela sẽ liên hệ qua thông tin bạn cung cấp.' : 'Chưa gửi được lời nhắn. Vui lòng thử lại.'
        );

    }
}
