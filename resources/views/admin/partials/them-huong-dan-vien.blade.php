                <div class="col-12 guide-account-slot">
<details class="guide-account-details" id="them-huong-dan-vien" @if($errors->has('username') || $errors->has('password') || $errors->has('email') || $errors->has('avatar') || $errors->has('full_name')) open @endif>
<summary><span><i class="fa fa-user-plus" aria-hidden="true"></i> Thêm hướng dẫn viên mới</span><span class="guide-account-hint">Mở biểu mẫu <i class="fa fa-angle-down" aria-hidden="true"></i></span></summary>
<form action="{{ route('admin.add-guide') }}" method="POST" class="guide-account-form" enctype="multipart/form-data">
                                @csrf
                                <h4>Thêm hướng dẫn viên mới</h4>
                                <p>Tài khoản được tạo ngay. Hệ thống gửi tên đăng nhập và mật khẩu ban đầu đến email bên dưới nếu SMTP đã được cấu hình.</p>
                                <div class="form-group">
                                    <label for="guide-username-preview">Tên đăng nhập tự động</label>
                                    <input id="guide-username-preview" type="text" class="form-control" readonly placeholder="Nhập họ tên để xem gợi ý" data-url="{{ route('admin.guides.suggest-username') }}" aria-describedby="guide-username-hint">
                                    <small id="guide-username-hint" role="status">Số thứ tự được chốt khi tạo tài khoản.</small>
                                </div>
                                <div class="form-group">
                                    <label>Họ và tên</label>
                                    <input type="text" id="guide-create-name" name="full_name" class="form-control" placeholder="Ví dụ: Nguyễn Văn Tường" value="{{ old('full_name') }}" maxlength="255" required>
                                </div>
                                <div class="form-group">
                                    <label>Mật khẩu</label>
                                    <input type="password" name="password" class="form-control" minlength="6" maxlength="72" placeholder="Mật khẩu từ 6 đến 72 ký tự" required>
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" placeholder="Email nhận tài khoản" value="{{ old('email') }}" required>
                                </div>
                                <div class="form-group">
                                    <label>Avatar</label>
                                    <input type="file" name="avatar" class="form-control" accept="image/*">
                                </div>
                                <div class="form-group">
                                    <label>Mô tả</label>
                                    <textarea name="description" class="form-control" rows="3" placeholder="Ví dụ: Hướng dẫn viên du lịch chuyên về các tour miền núi..."></textarea>
                                </div>
                                @include('admin.partials.ho-so-nang-luc', ['profileGuide' => null])
                                <button type="submit" class="btn btn-success">Thêm hướng dẫn viên</button>
                            </form>
</details>
                </div>

