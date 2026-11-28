<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TinNhanChat extends Model
{
    protected $table = 'tin_nhan_chats';

    protected $primaryKey = 'ma_tn';

    /**
     * Các thuộc tính cho phép gán hàng loạt.
     *
     * @var array<string>
     */
    protected $fillable = [
        'ma_nd',
        'session_id',
        'role',
        'content',
        'products',
        'metadata',
        'show_disclaimer'
    ];

    /**
     * Các thuộc tính nên ép kiểu.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'products' => 'array',
            'metadata' => 'array',
            'show_disclaimer' => 'boolean'
        ];
    }

    /**
     * Người dùng sở hữu tin nhắn.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function nguoiDung()
    {
        return $this->belongsTo(NguoiDung::class, 'ma_nd', 'ma_nd');
    }

    /**
     * Bản rút gọn một dòng của nội dung, bỏ dấu markdown.
     *
     * Dùng cho đoạn xem trước và đoạn trích tìm kiếm: người quản trị đọc để nhận ra
     * tin, nên `**đậm**`, `- ` đầu dòng và backtick chỉ làm nhiễu.
     */
    public static function plainText(?string $content): string
    {
        $text = (string) $content;
        $text = preg_replace('/```.*?```/s', ' ', $text) ?? $text;
        $text = preg_replace('/(\*\*|__)(.*?)\1/s', '$2', $text) ?? $text;
        $text = preg_replace('/`([^`]*)`/', '$1', $text) ?? $text;
        $text = preg_replace('/^[ \t]*(#{1,6}|[-*+]|\d+\.)[ \t]+/mu', '', $text) ?? $text;
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}
