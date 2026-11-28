@extends('layouts.admin')

@section('title', 'Chi tiết phiên chat')
@section('page-title', 'Chi tiết phiên chat AI')
@section('page-subtitle', $displaySessionId . ' · ' . ($sessionUser?->ho_ten ?? 'Không rõ người dùng'))

@push('styles')
@if(request()->query('focus') || request()->query('page'))
<style>
    /* Nhảy tới tin focus hoặc mở một trang cũ bị cú cuộn mượt toàn cục (Bootstrap)
       làm trôi: tắt smooth để anchor/cuộn xác định ngay. */
    html { scroll-behavior: auto !important; }
</style>
@endif
@endpush

@section('content')
@php
    $chatMarkdownJsonOptions = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
    $sanitizeInlineMathForPlainText = function (string $content): string {
        if (!str_contains($content, '\\') && !str_contains($content, '$')) {
            return $content;
        }

        $content = preg_replace('/\\\\\\((.*?)\\\\\\)/us', '$1', $content) ?? $content;
        $content = preg_replace('/\\\\\\[(.*?)\\\\\\]/us', '$1', $content) ?? $content;
        $content = preg_replace('/\\$\\$(.*?)\\$\\$/us', '$1', $content) ?? $content;
        $content = preg_replace('/\\$(.*?)\\$/us', '$1', $content) ?? $content;

        for ($index = 0; $index < 5; $index++) {
            $updated = preg_replace('/\\\\frac\s*\{([^{}]+)\}\s*\{([^{}]+)\}/u', '$1/$2', $content) ?? $content;
            if ($updated === $content) {
                break;
            }

            $content = $updated;
        }

        $content = str_replace([
            '\\approx',
            '\\simeq',
            '\\ldots',
            '\\cdots',
            '\\times',
            '\\div',
            '\\cdot',
            '\\left',
            '\\right',
        ], [
            '~',
            '~',
            '...',
            '...',
            'x',
            '/',
            '*',
            '',
            '',
        ], $content);

        $content = str_replace(['{', '}'], '', $content);
        $content = preg_replace('/\\\\([a-zA-Z]+)/u', '$1', $content) ?? $content;
        $content = preg_replace('/\s+([,.;:!?])/u', '$1', $content) ?? $content;

        return trim($content);
    };
    $formatChatMarkdown = function (?string $content) use ($sanitizeInlineMathForPlainText): string {
        $html = e($sanitizeInlineMathForPlainText((string) $content));
        $html = preg_replace('/\*\*(.*?)\*\*/s', '<strong>$1</strong>', $html) ?? $html;
        $html = preg_replace('/`([^`]+)`/', '<code>$1</code>', $html) ?? $html;
        $paragraphs = preg_split("/\R{2,}/", trim($html), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (empty($paragraphs)) {
            return '';
        }

        return collect($paragraphs)
            ->map(fn (string $paragraph): string => '<p>' . preg_replace("/\R/", '<br>', $paragraph) . '</p>')
            ->implode('');
    };
@endphp

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
        <a class="btn btn-outline-secondary align-self-start" href="{{ route('admin.phien-chat.index') }}">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Quay lại danh sách
        </a>
        <div class="admin-session-code">
            <span>{{ $displaySessionId }}</span>
            <code>{{ $sessionId }}</code>
        </div>
    </div>

    <section class="admin-card mb-3">
        <div class="admin-session-strip">
            <div class="admin-session-stats">
                <span class="admin-session-stat"><i class="bi bi-chat-left-text" aria-hidden="true"></i>{{ number_format($totalMessages) }} tin</span>
                <span class="admin-session-stat"><i class="bi bi-person" aria-hidden="true"></i>{{ number_format($userMessages) }} của người dùng</span>
                <span class="admin-session-stat"><i class="bi bi-stars" aria-hidden="true"></i>{{ number_format($assistantMessages) }} của AI</span>
                <span class="admin-session-stat"><i class="bi bi-image" aria-hidden="true"></i>{{ number_format($images->count()) }} ảnh</span>
                <span class="admin-session-stat"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ $startedAt->format('d/m/Y H:i') }} → {{ $lastMessageAt->format('d/m/Y H:i') }}</span>
            </div>
            <details class="admin-session-meta">
                <summary>
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    {{ $sessionUser?->ho_ten ?? 'Không rõ người dùng' }}
                </summary>
                <dl class="admin-detail-list mt-2 mb-0">
                    <div>
                        <dt>Session ID</dt>
                        <dd><code class="text-break">{{ $sessionId }}</code></dd>
                    </div>
                    <div>
                        <dt>Người dùng</dt>
                        <dd>
                            <span class="fw-semibold">{{ $sessionUser?->ho_ten ?? 'Không rõ' }}</span>
                            @if($sessionUser?->email)
                                <span class="d-block small text-secondary">{{ $sessionUser->email }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Bắt đầu</dt>
                        <dd><time datetime="{{ $startedAt->toIso8601String() }}">{{ $startedAt->format('d/m/Y H:i') }}</time></dd>
                    </div>
                    <div>
                        <dt>Cập nhật cuối</dt>
                        <dd><time datetime="{{ $lastMessageAt->toIso8601String() }}">{{ $lastMessageAt->format('d/m/Y H:i') }}</time></dd>
                    </div>
                </dl>
            </details>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card__header d-flex flex-column gap-2">
            <div>
                <h2 class="admin-card__title">
                    <i class="bi bi-chat-square-dots me-2 text-success" aria-hidden="true"></i>Hội thoại
                </h2>
                <p class="admin-card__description">Hiện {{ $search === '' ? 'từng phần' : 'kết quả khớp' }} — dùng ô tìm kiếm để nhảy thẳng tới tin bất kỳ.</p>
            </div>

            <form method="GET" action="{{ route('admin.phien-chat.show', $sessionId) }}" class="admin-chat-searchbar" role="search">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" name="q" class="form-control" value="{{ $search }}" placeholder="Tìm trong toàn bộ hội thoại…" aria-label="Tìm trong hội thoại">
                    <button class="btn btn-primary" type="submit">Tìm</button>
                </div>
                <div class="admin-chat-searchbar-links">
                    <a href="{{ route('admin.phien-chat.show', $sessionId) }}">Về đầu phiên</a>
                    <a href="{{ route('admin.phien-chat.show', [$sessionId, 'page' => $lastPage]) }}#msg-{{ $latestMessageId }}">Đến mới nhất</a>
                </div>
            </form>

            @if($search === '')
                <div class="admin-chat-paging" data-paging-total="{{ $totalMessages }}" data-paging-range="{{ ($currentPage - 1) * $perPage + 1 }}–{{ min($currentPage * $perPage, $totalMessages) }}">
                    @if($currentPage > 1)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.phien-chat.show', [$sessionId, 'page' => $currentPage - 1]) }}">
                            <i class="bi bi-chevron-left" aria-hidden="true"></i> Tin trước đó
                        </a>
                    @else
                        <span class="btn btn-sm btn-outline-secondary disabled" aria-hidden="true"><i class="bi bi-chevron-left"></i> Tin trước đó</span>
                    @endif

                    <span class="admin-chat-paging__label">Đang xem tin {{ ($currentPage - 1) * $perPage + 1 }}–{{ min($currentPage * $perPage, $totalMessages) }} / {{ number_format($totalMessages) }}</span>

                    @if($currentPage < $lastPage)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.phien-chat.show', [$sessionId, 'page' => $currentPage + 1]) }}">
                            Tin tiếp theo <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                    @else
                        <span class="btn btn-sm btn-outline-secondary disabled" aria-hidden="true">Tin tiếp theo <i class="bi bi-chevron-right"></i></span>
                    @endif
                </div>
            @endif
        </div>

        @if($search !== '')
        <section class="admin-card mb-3">
            <div class="admin-card__header">
                <div>
                    <h2 class="admin-card__title">
                        <i class="bi bi-search me-2 text-success" aria-hidden="true"></i>Kết quả tìm kiếm “{{ $search }}”
                    </h2>
                    <p class="admin-card__description">Tìm trên toàn bộ {{ number_format($totalMessages) }} tin của phiên.</p>
                </div>
            </div>

            @if($searchResults->isEmpty())
                <div class="admin-empty-state">Không có tin nhắn nào khớp từ khóa “{{ $search }}”.</div>
            @else
                <div class="admin-chat-search-results">
                    @foreach($searchResults as $result)
                        <a class="admin-chat-search-result" href="{{ route('admin.phien-chat.show', [$sessionId, 'focus' => $result['message']->ma_tn]) }}#msg-{{ $result['message']->ma_tn }}" data-focus-message="{{ $result['message']->ma_tn }}">
                            <span class="admin-chat-search-result__meta">
                                <span class="badge text-bg-light">{{ $result['message']->role === 'user' ? 'Người dùng' : ($result['message']->role === 'assistant' ? 'Trợ lý AI' : $result['message']->role) }}</span>
                                <span class="small text-secondary">Tin #{{ $result['position'] }} · {{ $result['message']->created_at->format('d/m/Y H:i') }}</span>
                            </span>
                            <span class="admin-chat-search-result__snippet">{{ $result['snippet'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

        @if($search === '')
        <div class="admin-chat-timeline">
            @foreach($messages as $message)
                @php
                    $roleLabels = [
                    'user' => 'Người dùng',
                    'assistant' => 'Trợ lý AI',
                    'system' => 'Hệ thống',
                ];
                $roleIcons = [
                    'user' => 'bi-person',
                    'assistant' => 'bi-stars',
                    'system' => 'bi-gear',
                ];
                $roleClass = [
                    'user' => 'admin-chat-bubble--user',
                    'assistant' => 'admin-chat-bubble--assistant',
                    'system' => 'admin-chat-bubble--system',
                ][$message->role] ?? 'admin-chat-bubble--system';
                $metadata = $message->metadata ?? [];
                $debug = $metadata['debug'] ?? [];
                $responseType = $metadata['response_type'] ?? null;
                $aiProviderUsed = (bool) data_get($debug, 'ai_provider_used', false);
                $fallbackType = data_get($debug, 'fallback_type');
                $providerErrorType = data_get($debug, 'provider_error_type');
                $providerMode = data_get($debug, 'ai_provider_mode');
                $providerModel = data_get($debug, 'ai_provider_model', data_get($debug, 'ai_model'));
                if (!$providerModel && ($aiProviderUsed || $providerMode)) {
                    $providerModel = config('chatbot.ai.model');
                }
                $messageSource = null;
                $messageImage = $messageImageMap[$message->ma_tn] ?? null;
                $messageImageLabel = data_get($message->metadata, 'image_upload')
                    ? 'Ảnh người dùng gửi'
                    : 'Ảnh tham chiếu';

                if ($message->role === 'assistant') {
                    if ($fallbackType || $providerErrorType) {
                        $messageSource = [
                            'label' => 'Fallback',
                            'class' => 'admin-chat-source-badge--fallback',
                            'icon' => 'bi-exclamation-triangle',
                        ];
                    } elseif ($aiProviderUsed) {
                        $messageSource = [
                            'label' => 'AI Provider',
                            'class' => 'admin-chat-source-badge--provider',
                            'icon' => 'bi-cpu',
                        ];
                    } elseif ($responseType) {
                        $messageSource = [
                            'label' => 'Local rule',
                            'class' => 'admin-chat-source-badge--local',
                            'icon' => 'bi-lightning-charge',
                        ];
                    } else {
                        $messageSource = [
                            'label' => 'Chưa rõ',
                            'class' => 'admin-chat-source-badge--unknown',
                            'icon' => 'bi-question-circle',
                        ];
                    }
                }
                $categories = $message->metadata['categories'] ?? [];
            @endphp

            <article id="msg-{{ $message->ma_tn }}" class="admin-chat-entry {{ $message->role === 'user' ? 'admin-chat-entry--user' : '' }} {{ (int) $focusId === (int) $message->ma_tn ? 'admin-chat-entry--focus' : '' }}">
                <div class="admin-chat-bubble {{ $roleClass }}">
                    <div class="admin-chat-meta">
                        <div class="admin-chat-meta-main">
                            <span class="admin-chat-role">
                                <i class="bi {{ $roleIcons[$message->role] ?? 'bi-circle' }}" aria-hidden="true"></i>
                                {{ $roleLabels[$message->role] ?? $message->role }}
                            </span>
                            @if($messageSource)
                                <span class="admin-chat-source-badge {{ $messageSource['class'] }}">
                                    <i class="bi {{ $messageSource['icon'] }}" aria-hidden="true"></i>
                                    {{ $messageSource['label'] }}
                                </span>
                            @endif
                        </div>
                        <div class="admin-chat-meta-side">
                            <time class="small text-secondary" datetime="{{ $message->created_at->toIso8601String() }}">
                                {{ $message->created_at->format('d/m/Y H:i') }}
                            </time>
                        </div>
                    </div>

                    @if($responseType || $providerMode || $providerModel || $fallbackType || $providerErrorType)
                        <details class="admin-chat-debug-details">
                            <summary>
                                <i class="bi bi-sliders2" aria-hidden="true"></i>
                                Chi tiết xử lý
                            </summary>
                            <div class="admin-chat-debug-strip" aria-label="Thông tin xử lý chatbot">
                                @if($responseType)
                                    <span>Luồng: <strong>{{ $responseType }}</strong></span>
                                @endif
                                @if($providerMode)
                                    <span>Mode: <strong>{{ $providerMode }}</strong></span>
                                @endif
                                @if($providerModel)
                                    <span>Model: <strong>{{ $providerModel }}</strong></span>
                                @endif
                                @if($fallbackType)
                                    <span>Fallback: <strong>{{ $fallbackType }}</strong></span>
                                @endif
                                @if($providerErrorType)
                                    <span>Lỗi provider: <strong>{{ $providerErrorType }}</strong></span>
                                @endif
                            </div>
                        </details>
                    @endif

                    @php
                        $isLong = mb_strlen((string) $message->content) > 600 || substr_count((string) $message->content, "\n") > 10;
                    @endphp
                    @if($isLong)
                        <details class="admin-chat-long" @if((int) $focusId === (int) $message->ma_tn) open @endif>
                            <summary class="js-admin-chat-expand">
                                <span class="admin-chat-long__preview">{{ \Illuminate\Support\Str::limit(\App\Models\TinNhanChat::plainText($message->content), 220) }}</span>
                                <span class="admin-chat-long__more">{{ __('admin.chat_session.expand') }}</span>
                                <span class="admin-chat-long__less">{{ __('admin.chat_session.collapse') }}</span>
                            </summary>
                    @endif
                    @if($message->role === 'user')
                        <div class="admin-chat-content admin-chat-plain">{{ $message->content }}</div>
                    @else
                        <div class="admin-chat-content">
                            <div class="admin-chat-markdown js-admin-chat-markdown">
                                {!! $formatChatMarkdown($message->content) !!}
                                <script type="application/json" class="js-admin-chat-markdown-source">{!! json_encode((string) $message->content, $chatMarkdownJsonOptions) !!}</script>
                            </div>
                        </div>
                    @endif
                    @if($isLong)
                        </details>
                    @endif
                    @if($message->ma_tn === $inlineDisclaimerMessageId)
                        <div class="admin-chat-inline-disclaimer">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                            <span>{{ $inlineDisclaimerText }}</span>
                        </div>
                    @endif

                    @if($messageImage)
                        <div class="admin-chat-message-image mt-3">
                            <a href="{{ $messageImage->admin_url }}" target="_blank" rel="noopener" class="admin-chat-message-image__preview">
                                <img src="{{ $messageImage->admin_url }}" alt="Ảnh người dùng gửi trong phiên {{ $displaySessionId }}" loading="lazy">
                            </a>
                            <div class="admin-chat-message-image__body">
                                <div class="fw-semibold">Ảnh đã xử lý</div>
                                <div class="mb-1">
                                    <span class="admin-chat-image-context-badge">{{ $messageImageLabel }}</span>
                                </div>
                                <div class="small text-secondary">
                                    {{ strtoupper($messageImage->image_type) }}
                                    · {{ number_format((int) $messageImage->file_size / 1024, 1) }} KB
                                    · {{ optional($messageImage->processed_at ?? $messageImage->created_at)->format('d/m/Y H:i') }}
                                </div>
                                @if($messageImage->ocr_text)
                                    <details class="admin-chat-ocr-details">
                                        <summary>{{ __('admin.chat_session.ocr') }}</summary>
                                        <div class="admin-chat-message-image__ocr">{{ $messageImage->ocr_text }}</div>
                                    </details>
                                @endif
                            </div>
                        </div>
                    @endif

                    @php
                        // Prefer the recognition wrapper: it carries parsed_name,
                        // confidence and the unmatched entries, none of which are in
                        // the flat rows the widget renders.
                        $relatedProducts = data_get($message->metadata, 'image_recognition')
                            ?: $message->products;
                    @endphp
                    @if(!empty($relatedProducts))
                        <details class="admin-chat-related mt-3">
                            <summary class="small fw-semibold">{{ __('admin.chat_session.products', ['count' => count($relatedProducts)]) }}</summary>
                            <div class="d-flex flex-column gap-2">
                                @foreach($relatedProducts as $product)
                                    @php
                                        $matchedProduct = data_get($product, 'product');
                                        $productPayload = is_array($matchedProduct) ? $matchedProduct : $product;
                                        $isMatched = (bool) data_get($product, 'matched', data_get($productPayload, 'id') || data_get($productPayload, 'ma_sp'));
                                        $productName = data_get($productPayload, 'name') ?: data_get($product, 'parsed_name', 'Không rõ tên');
                                        $productId = data_get($productPayload, 'id', data_get($productPayload, 'ma_sp'));
                                        $stockQuantity = data_get($productPayload, 'stock_quantity');
                                        $parsedName = data_get($product, 'parsed_name');
                                        $dosage = data_get($product, 'dosage');
                                        $confidence = data_get($product, 'confidence');
                                        $suggestions = data_get($product, 'suggestions', []);
                                    @endphp
                                    <div class="admin-chat-related-item {{ $isMatched ? 'admin-chat-related-item--matched' : 'admin-chat-related-item--unmatched' }}">
                                        <div class="d-flex flex-column flex-sm-row justify-content-between gap-2">
                                            <div>
                                                <div class="fw-semibold">{{ $productName }}</div>
                                                @if($parsedName && $parsedName !== $productName)
                                                    <div class="small text-secondary">Nhận dạng: {{ $parsedName }}</div>
                                                @endif
                                            </div>
                                            <span class="admin-chat-match-badge {{ $isMatched ? 'admin-chat-match-badge--matched' : 'admin-chat-match-badge--unmatched' }}">
                                                {{ $isMatched ? 'Đã khớp kho' : 'Chưa khớp kho' }}
                                            </span>
                                        </div>
                                        <div class="small text-secondary">
                                            Mã: {{ $productId ?: 'N/A' }}
                                            · Tồn: {{ $stockQuantity ?? 'N/A' }}
                                            @if($dosage)
                                                · Liều/nhãn: {{ $dosage }}
                                            @endif
                                            @if($confidence)
                                                · Tin cậy: {{ number_format((float) $confidence * 100, 0) }}%
                                            @endif
                                        </div>
                                        @if(!$isMatched && !empty($suggestions))
                                            <div class="small mt-2">
                                                <span class="text-secondary">Gợi ý gần đúng:</span>
                                                @foreach($suggestions as $suggestion)
                                                    <span class="badge text-bg-light">{{ data_get($suggestion, 'name') }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    @if(!empty($categories))
                        <details class="mt-3 admin-chat-categories">
                            <summary class="small fw-semibold">{{ __('admin.chat_session.categories', ['count' => count($categories)]) }}</summary>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($categories as $category)
                                    <span class="badge text-bg-light">{{ data_get($category, 'name', 'Không rõ') }}</span>
                                @endforeach
                            </div>
                        </details>
                    @endif

                </div>
            </article>
                    @endforeach
                </div>
        @endif
    </section>

    <details class="admin-card mt-3 admin-chat-gallery">
        <summary class="admin-card__title">
            <i class="bi bi-card-image me-2 text-success" aria-hidden="true"></i>{{ __('admin.chat_session.gallery', ['count' => $images->count()]) }}
        </summary>

                <div class="admin-chat-image-list">
                    @forelse($images as $image)
                        <article class="admin-chat-image-card">
                            <div class="admin-chat-image-card__layout">
                                <a href="{{ $image->admin_url }}" target="_blank" rel="noopener" class="admin-chat-image-thumb">
                                    <img src="{{ $image->admin_url }}" alt="{{ $image->original_name ?? $image->filename ?? 'Ảnh chatbot' }}" loading="lazy">
                                </a>
                                <div class="admin-chat-image-card__body">
                                    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-2">
                                        <div>
                                            <strong>{{ $image->original_name ?? $image->filename ?? 'Ảnh chatbot' }}</strong>
                                            <div class="small text-secondary">
                                                {{ strtoupper($image->image_type) }} · {{ number_format((int) $image->file_size / 1024, 1) }} KB
                                            </div>
                                        </div>
                                        <time class="small text-secondary" datetime="{{ optional($image->processed_at ?? $image->created_at)->toIso8601String() }}">
                                            {{ optional($image->processed_at ?? $image->created_at)->format('d/m/Y H:i') }}
                                        </time>
                                    </div>

                                    @if($image->ocr_text)
                                        <pre class="admin-chat-ocr mb-0">{{ $image->ocr_text }}</pre>
                                    @else
                                        <div class="admin-empty-state mb-0">Không có nội dung OCR.</div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="admin-empty-state">Phiên này chưa có ảnh chatbot.</div>
                    @endforelse
                </div>
    </details>
</div>
@endsection

@push('scripts')
@include('components.chatbot-markdown-renderer')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const renderer = window.ChatbotMarkdownRenderer;

    if (renderer && typeof renderer.parse === 'function') {
        document.querySelectorAll('.js-admin-chat-markdown').forEach((container) => {
            const source = container.querySelector('.js-admin-chat-markdown-source');
            if (!source) {
                return;
            }

            try {
                container.innerHTML = renderer.parse(JSON.parse(source.textContent || '""'));
            } catch (error) {
                console.warn('Admin chat markdown render failed', error);
            }
        });
    }

    // Trình duyệt nhảy tới #anchor trước khi markdown/font/ảnh xong, nên cú nhảy
    // dừng cách mục tiêu cả nghìn px. Cuộn lại hai lần: ngay sau khi markdown đã
    // render, và một lần nữa ở sự kiện load khi font + ảnh đã ổn định.
    // `behavior: 'instant'` bắt buộc: Bootstrap đặt html { scroll-behavior: smooth },
    // cú cuộn mượt bị huỷ giữa chừng mỗi lần chiều cao trang đổi.
    const target = location.hash ? document.getElementById(location.hash.slice(1)) : null;
    if (target) {
        // Bỏ khôi phục vị trí cuộn của trình duyệt: nó đè cuộn của script sau khi
        // DOMContentLoaded, kéo trang về vị trí cũ thay vì tới tin đích.
        history.scrollRestoration = 'manual';
        const alignTarget = () => target.scrollIntoView({ block: 'center', behavior: 'instant' });
        alignTarget();
        window.addEventListener('load', alignTarget, { once: true });
    }
});
</script>
@endpush
