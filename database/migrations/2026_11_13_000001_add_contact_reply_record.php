<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        foreach (['created_at', 'repliedAt', 'replyMessage', 'repliedBy', 'replyEmail'] as $column) {
            if (!Schema::hasColumn('tbl_contact', $column)) {
                Schema::table('tbl_contact', function (Blueprint $table) use ($column) {
                    if (in_array($column, ['created_at', 'repliedAt'])) {
                        $table->timestamp($column)->nullable();
                    } elseif ($column === 'replyMessage') {
                        $table->text($column)->nullable();
                    } else {
                        $table->string($column)->nullable();
                    }
                });
            }
        }
    }

    public function down()
    {
        throw new \RuntimeException('Không tự động xóa dữ liệu phản hồi liên hệ. Cần sao lưu và xử lý thủ công.');
    }
};
