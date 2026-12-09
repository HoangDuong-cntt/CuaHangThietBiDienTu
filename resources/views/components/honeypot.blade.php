@props(['suffix' => 'form'])

<div class="sr-only pointer-events-none" aria-hidden="true">
    <label for="_hp_website_{{ $suffix }}">Website (để trống nếu bạn là người dùng)</label>
    <input
        type="text"
        id="_hp_website_{{ $suffix }}"
        name="_hp_website"
        value=""
        tabindex="-1"
        autocomplete="off"
    >
</div>
