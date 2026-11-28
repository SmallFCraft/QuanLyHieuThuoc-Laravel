<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnhChatbot;
use App\Models\TinNhanChat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PhienChatController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $sessionSearch = preg_replace('/^CHAT-/i', '', $search);

        $cacPhien = TinNhanChat::query()
            ->select([
                'session_id',
                'ma_nd',
                DB::raw('COUNT(*) as messages_count'),
                DB::raw('MIN(created_at) as started_at'),
                DB::raw('MAX(created_at) as last_message_at'),
            ])
            ->with('nguoiDung')
            ->when($search !== '', function ($query) use ($search, $sessionSearch) {
                $query->where(function ($inner) use ($search, $sessionSearch) {
                    $inner->where('session_id', 'like', "%{$search}%")
                        ->orWhere('session_id', 'like', "%{$sessionSearch}%")
                        ->orWhereHas('nguoiDung', function ($nguoiDungQuery) use ($search) {
                            $nguoiDungQuery->where('ho_ten', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });

                    $numericSearch = ltrim($search, '#');
                    if (ctype_digit($numericSearch)) {
                        $inner->orWhere('ma_nd', (int) $numericSearch);
                    }
                });
            })
            ->groupBy('session_id', 'ma_nd')
            ->orderByDesc('last_message_at')
            ->get();

        $summary = [
            'total_sessions' => $cacPhien->count(),
            'total_messages' => $cacPhien->sum(fn ($session) => (int) $session->messages_count),
            'identified_users' => $cacPhien->pluck('ma_nd')->filter()->unique()->count(),
            'latest_at' => $cacPhien->first()?->last_message_at,
        ];

        return view('admin.chat-sessions.index', [
            'sessions' => $cacPhien,
            'search' => $search,
            'summary' => $summary,
        ]);
    }

    public const MESSAGES_PER_PAGE = 20;

    public function show(Request $request, string $sessionId)
    {
        $cacTinNhan = TinNhanChat::with('nguoiDung')
            ->where('session_id', $sessionId)
            ->orderBy('created_at')
            ->orderBy('ma_tn')
            ->get();

        abort_if($cacTinNhan->isEmpty(), 404);

        $cacAnh = AnhChatbot::with('nguoiDung')
            ->where('session_id', $sessionId)
            ->orderBy('created_at')
            ->get();

        $cacAnh->each(function (AnhChatbot $anh) use ($sessionId): void {
            $anh->admin_url = route('admin.phien-chat.anh.show', [
                'sessionId' => $sessionId,
                'image' => $anh->ma_anh,
            ]);
        });

        $messageImageMap = $this->mapImagesToAssistantMessages($cacTinNhan, $cacAnh);

        $search = trim((string) $request->query('q', ''));
        $focus = (int) $request->query('focus', 0);
        $total = $cacTinNhan->count();
        $lastPage = max(1, (int) ceil($total / self::MESSAGES_PER_PAGE));

        $currentPage = max(1, (int) $request->query('page', 1));
        if ($focus > 0) {
            $focusIndex = $cacTinNhan->search(fn (TinNhanChat $tin) => (int) $tin->ma_tn === $focus);
            if ($focusIndex !== false) {
                $currentPage = intdiv((int) $focusIndex, self::MESSAGES_PER_PAGE) + 1;
            }
        }
        $currentPage = min($currentPage, $lastPage);

        $messagesOnPage = $cacTinNhan
            ->slice(($currentPage - 1) * self::MESSAGES_PER_PAGE, self::MESSAGES_PER_PAGE)
            ->values();

        return view('admin.chat-sessions.show', [
            'sessionId' => $sessionId,
            'displaySessionId' => $this->displaySessionId($sessionId),
            'messages' => $messagesOnPage,
            'images' => $cacAnh,
            'messageImageMap' => $messageImageMap,
            'sessionUser' => $cacTinNhan->first()->nguoiDung,
            'startedAt' => $cacTinNhan->first()->created_at,
            'lastMessageAt' => $cacTinNhan->last()->created_at,
            'search' => $search,
            'searchResults' => $this->searchMessages($cacTinNhan, $search),
            'currentPage' => $currentPage,
            'lastPage' => $lastPage,
            'perPage' => self::MESSAGES_PER_PAGE,
            'totalMessages' => $total,
            'userMessages' => $cacTinNhan->where('role', 'user')->count(),
            'assistantMessages' => $cacTinNhan->where('role', 'assistant')->count(),
            'latestMessageId' => $cacTinNhan->last()->ma_tn,
            'inlineDisclaimerMessageId' => $this->inlineDisclaimerMessageId($cacTinNhan),
            'inlineDisclaimerText' => $this->inlineDisclaimerText($cacTinNhan),
            'focusId' => $focus,
        ]);
    }

    /**
     * Giống widget chatbot: nếu phiên có bất kỳ tin trợ lý nào cần miễn trừ thì hiện
     * đúng một lần, ngay dưới tin trợ lý cuối phiên. Tính trên toàn phiên vì trang
     * kết quả đã phân trang — tính trên trang sẽ lặp lại ở mỗi trang.
     */
    private function inlineDisclaimerMessageId($cacTinNhan): ?int
    {
        $canDisclaimer = $cacTinNhan->contains(
            fn (TinNhanChat $tin): bool => $tin->role !== 'user' && (bool) $tin->show_disclaimer
        );

        if (!$canDisclaimer) {
            return null;
        }

        return $cacTinNhan
            ->filter(fn (TinNhanChat $tin): bool => $tin->role !== 'user')
            ->last()?->ma_tn;
    }

    private function inlineDisclaimerText($cacTinNhan): ?string
    {
        $tin = $cacTinNhan
            ->filter(fn (TinNhanChat $tin): bool => $tin->role !== 'user' && (bool) $tin->show_disclaimer)
            ->last();

        if (!$tin) {
            return null;
        }

        return data_get($tin->metadata, 'disclaimer') ?: __('messages.chatbot.disclaimer_text');
    }

    /**
     * Tìm trên toàn bộ nội dung phiên, không chỉ trang đang xem: người quản trị
     * thường nhớ một câu trả lời sai nằm đâu đó giữa phiên dài, không nhớ số trang.
     *
     * @return \Illuminate\Support\Collection<int, array{message: TinNhanChat, snippet: string, position: int}>
     */
    private function searchMessages($cacTinNhan, string $search)
    {
        if ($search === '') {
            return collect();
        }

        return $cacTinNhan
            ->map(function (TinNhanChat $tin, int $index) use ($search): ?array {
                // Tìm và cắt đều trên bản plain: vị trí khớp trên nội dung gốc bị
                // lệch sau khi bỏ markdown, snippet sẽ mất chữ ngay trước từ khóa.
                $plain = TinNhanChat::plainText((string) $tin->content);
                $position = mb_stripos($plain, $search);

                if ($position === false) {
                    return null;
                }

                return [
                    'message' => $tin,
                    'snippet' => $this->snippetAround($plain, (int) $position, mb_strlen($search)),
                    'position' => $index + 1,
                ];
            })
            ->filter()
            ->values();
    }

    private function snippetAround(string $content, int $position, int $length): string
    {
        $radius = 70;
        $start = max(0, $position - $radius);
        $snippet = mb_substr($content, $start, $length + ($radius * 2));

        return ($start > 0 ? '…' : '') . trim($snippet) . (mb_strlen($content) > $start + $length + $radius * 2 ? '…' : '');
    }

    public function image(string $sessionId, AnhChatbot $image)
    {
        abort_if($image->session_id !== $sessionId, 404);

        $path = $image->file_path ?: $image->image_path;
        abort_if(!$path || !Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $image->mime_type ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function displaySessionId(string $sessionId): string
    {
        return 'CHAT-' . strtoupper(substr($sessionId, 0, 8));
    }

    private function mapImagesToAssistantMessages($cacTinNhan, $cacAnh): array
    {
        $availableImages = $cacAnh->values();
        $map = [];

        foreach ($cacTinNhan as $tinNhan) {
            if ($availableImages->isEmpty()) {
                break;
            }

            $anhKhop = $this->findImageNearMessage($tinNhan, $availableImages);

            if (!$anhKhop && $this->messageReferencesImageContext($tinNhan)) {
                $anhKhop = $availableImages
                    ->filter(fn (AnhChatbot $anh) => $anh->created_at <= $tinNhan->created_at->copy()->addSeconds(5))
                    ->sortByDesc('created_at')
                    ->first();
            }

            if (!$anhKhop) {
                continue;
            }

            $map[$tinNhan->ma_tn] = $anhKhop;
        }

        return $map;
    }

    private function findImageNearMessage(TinNhanChat $tinNhan, $cacAnh): ?AnhChatbot
    {
        $hasUploadMetadata = (bool) data_get($tinNhan->metadata, 'image_upload');
        $looksLikeImageResult = $tinNhan->role === 'assistant'
            && !empty($tinNhan->products)
            && $this->messageReferencesImageContext($tinNhan);

        if (!$hasUploadMetadata && !$looksLikeImageResult) {
            return null;
        }

        return $cacAnh
            ->filter(function (AnhChatbot $anh) use ($tinNhan): bool {
                return $anh->created_at >= $tinNhan->created_at->copy()->subSeconds(10)
                    && $anh->created_at <= $tinNhan->created_at->copy()->addSeconds(10);
            })
            ->sortBy(fn (AnhChatbot $anh) => abs($anh->created_at->diffInSeconds($tinNhan->created_at, false)))
            ->first();
    }

    private function messageReferencesImageContext(TinNhanChat $tinNhan): bool
    {
        if ((bool) data_get($tinNhan->metadata, 'image_upload')) {
            return true;
        }

        if (!empty(data_get($tinNhan->metadata, 'image_recognition'))) {
            return true;
        }

        $responseType = (string) data_get($tinNhan->metadata, 'response_type', '');
        if (in_array($responseType, ['image_product_follow_up', 'image_recognition'], true)) {
            return true;
        }

        $content = mb_strtolower($tinNhan->content ?? '', 'UTF-8');

        foreach ([
            'hình ảnh',
            'hinh anh',
            'trong ảnh',
            'trong anh',
            'trong hình',
            'trong hinh',
            'ảnh này',
            'anh nay',
            'hình này',
            'hinh nay',
            'thuốc này',
            'thuoc nay',
            'sản phẩm này',
            'san pham nay',
            'loại này',
            'loai nay',
            'cái này',
            'cai nay',
            'đã gửi hình',
            'da gui hinh',
        ] as $needle) {
            if (str_contains($content, $needle)) {
                return true;
            }
        }

        return false;
    }
}
