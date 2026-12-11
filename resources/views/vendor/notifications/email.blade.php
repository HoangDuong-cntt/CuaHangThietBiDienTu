<x-mail::message>
{{-- Lời chào --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
@if ($level === 'error')
# Rất tiếc!
@else
# Xin chào!
@endif
@endif

{{-- Nội dung mở đầu --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Nút hành động --}}
@isset($actionText)
<?php
    $color = match ($level) {
        'success', 'error' => $level,
        default => 'primary',
    };
?>
<x-mail::button :url="$actionUrl" :color="$color">
{{ $actionText }}
</x-mail::button>
@endisset

{{-- Nội dung kết thúc --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Chữ ký --}}
@if (! empty($salutation))
{{ $salutation }}
@else
Trân trọng,<br>
{{ config('app.name') }}
@endif

{{-- Liên kết dự phòng --}}
@isset($actionText)
<x-slot:subcopy>
Nếu bạn gặp sự cố khi nhấn nút "{{ $actionText }}", hãy sao chép và dán đường dẫn bên dưới vào trình duyệt web của bạn: <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
