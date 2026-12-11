@extends('layouts.admin')

@section('title', 'Ma trận Phân quyền (RBAC)')

@section('content')
@php
    $totalPerms = $totalPermissionsCount ?? $permissionsByGroup->flatten()->count();
@endphp
<div class="space-y-5"
     x-data="{
         addRoleModal: false,
         searchQuery: '',
         selectedGroup: 'all',
         collapsedGroups: {},
         roleCounts: {},
         init() {
             this.recalculateCounts();
         },
         recalculateCounts() {
             const counts = {};
             @foreach($roles as $role)
                 @if($role->name === 'admin')
                     counts[{{ $role->id }}] = {{ $totalPerms }};
                 @else
                     counts[{{ $role->id }}] = document.querySelectorAll('.role-check-{{ $role->id }}:checked').length;
                 @endif
             @endforeach
             this.roleCounts = counts;
         },
         setRoleAll(roleId, checked) {
             document.querySelectorAll('.role-check-' + roleId).forEach(el => {
                 const row = el.closest('tr');
                 if (!row || row.style.display !== 'none') {
                     el.checked = checked;
                 }
             });
             this.recalculateCounts();
         },
         toggleGroupRole(groupSlug, roleId) {
             const boxes = Array.from(document.querySelectorAll('.group-' + groupSlug + '-role-' + roleId));
             if (boxes.length === 0) return;
             const allChecked = boxes.every(b => b.checked);
             boxes.forEach(b => { b.checked = !allChecked; });
             this.recalculateCounts();
         },
         toggleGroupCollapse(groupSlug) {
             this.collapsedGroups[groupSlug] = !this.collapsedGroups[groupSlug];
         },
         matchesPermission(text) {
             const q = this.searchQuery.trim().toLowerCase();
             if (!q) return true;
             return text.toLowerCase().includes(q);
         }
     }">

    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 flex items-center gap-2.5">
                <span>Ma trận Phân quyền &amp; Vai trò (RBAC)</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    {{ count($roles) }} vai trò &middot; {{ $totalPerms }} quyền
                </span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Phân quyền chi tiết theo từng nghiệp vụ cửa hàng. Các mục không được cấp quyền sẽ bị ẩn khỏi bảng chọn và chặn truy cập tuyệt đối.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <button @click="addRoleModal = true" type="button" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold transition-colors shadow-2xs cursor-pointer">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Thêm vai trò mới</span>
            </button>

            <button type="submit" form="matrixForm" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Lưu ma trận phân quyền</span>
            </button>
        </div>
    </div>

    <!-- Filter & Quick Controls Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 p-3.5 rounded-xl bg-white border border-slate-200 shadow-2xs">
        <div class="flex-1 min-w-0 flex flex-wrap items-center gap-1.5">
            <button type="button"
                    @click="selectedGroup = 'all'"
                    :class="selectedGroup === 'all' ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                    class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer whitespace-nowrap shrink-0">
                Tất cả ({{ $totalPerms }})
            </button>
            @foreach($permissionsByGroup as $groupName => $permissions)
                @php
                    $gSlug = \Illuminate\Support\Str::slug($groupName);
                @endphp
                <button type="button"
                        @click="selectedGroup = '{{ $gSlug }}'"
                        :class="selectedGroup === '{{ $gSlug }}' ? 'bg-blue-600 text-white border-blue-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-semibold border transition-colors cursor-pointer whitespace-nowrap shrink-0">
                    {{ $groupName }} ({{ count($permissions) }})
                </button>
            @endforeach
        </div>

        <div class="relative w-full lg:w-64 shrink-0">
            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="text"
                   x-model="searchQuery"
                   placeholder="Lọc theo tên hoặc mã quyền..."
                   class="w-full pl-8 pr-7 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
            <button type="button"
                    x-show="searchQuery.length > 0"
                    @click="searchQuery = ''"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">&times;</button>
        </div>
    </div>

    <!-- The RBAC Interactive Matrix Form -->
    <form id="matrixForm" action="{{ route('admin.roles.update-matrix') }}" method="POST">
        @csrf

        <div class="rounded-xl border border-slate-200/90 bg-white overflow-hidden shadow-xs">
            <div class="overflow-x-auto max-h-[72vh] overflow-y-auto">
                <table class="w-full text-left text-xs border-collapse">

                    <!-- Sticky Table Header: Roles -->
                    <thead class="sticky top-0 z-20 shadow-2xs">
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-700">
                            <th class="sticky left-0 z-30 bg-slate-50 py-3.5 px-5 min-w-[300px] text-xs uppercase tracking-wider font-bold border-r border-slate-200">
                                <span>Phân hệ &amp; Quyền hạn</span>
                                <div class="text-[10px] font-normal normal-case text-slate-400 mt-0.5">
                                    Nhấn tiêu đề nhóm để thu gọn/mở rộng
                                </div>
                            </th>

                            @foreach($roles as $role)
                                <th class="py-3.5 px-3.5 min-w-[165px] text-center border-r border-slate-200 last:border-r-0 bg-slate-50 align-top">
                                    <div class="flex flex-col items-center gap-1">
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                            <span class="text-xs font-bold text-slate-900 leading-tight">{{ $role->display_name }}</span>
                                            @if($role->name === 'admin')
                                                <span class="px-1.5 py-0.2 rounded text-[9px] font-mono font-bold bg-rose-50 text-rose-700 border border-rose-200">ROOT</span>
                                            @endif
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-mono text-slate-400">{{ $role->name }}</span>
                                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 tabular-nums"
                                                  x-text="(roleCounts[{{ $role->id }}] ?? 0) + '/{{ $totalPerms }}'"></span>
                                        </div>

                                        <div class="mt-1.5 flex items-center gap-1">
                                            @if($role->name !== 'admin')
                                                <button type="button"
                                                        @click="setRoleAll({{ $role->id }}, true)"
                                                        class="text-[10px] px-2 py-0.5 rounded bg-white hover:bg-blue-50 hover:text-blue-700 text-slate-700 border border-slate-200 transition-colors cursor-pointer">
                                                    Chọn hết
                                                </button>
                                                <button type="button"
                                                        @click="setRoleAll({{ $role->id }}, false)"
                                                        class="text-[10px] px-2 py-0.5 rounded bg-white hover:bg-rose-50 hover:text-rose-700 text-slate-500 border border-slate-200 transition-colors cursor-pointer">
                                                    Bỏ hết
                                                </button>
                                            @else
                                                <span class="text-[10px] text-rose-600 font-semibold">Toàn quyền hệ thống</span>
                                            @endif
                                        </div>

                                        @if($role->name !== 'admin')
                                            <div class="mt-1 pt-1 border-t border-slate-200/80 w-full text-center">
                                                <button type="button"
                                                        onclick="window.adminConfirm({ title: 'Xóa vai trò?', message: @js('Vai trò [' . $role->display_name . '] sẽ bị xóa khỏi hệ thống.'), confirmText: 'Xóa', variant: 'danger' }).then(ok => { if (ok) document.getElementById('delete-role-{{ $role->id }}').submit(); })"
                                                        class="text-[10px] text-rose-500 hover:text-rose-700 font-medium transition-colors cursor-pointer">
                                                    &times; Xóa vai trò
                                                </button>
                                            </div>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <!-- Table Body: Grouped Permissions -->
                    <tbody class="divide-y divide-slate-100">
                        @foreach($permissionsByGroup as $groupName => $permissions)
                            @php
                                $groupSlug = \Illuminate\Support\Str::slug($groupName);
                            @endphp

                            <!-- Group Title Row with Per-Group Role Toggle -->
                            <tr class="bg-slate-100/80 border-y border-slate-200"
                                x-show="selectedGroup === 'all' || selectedGroup === '{{ $groupSlug }}'">
                                <td class="sticky left-0 z-10 bg-slate-100 py-2.5 px-5 border-r border-slate-200">
                                    <button type="button"
                                            @click="toggleGroupCollapse('{{ $groupSlug }}')"
                                            class="flex items-center gap-2 text-xs font-bold text-slate-800 uppercase tracking-wider hover:text-blue-700 transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-slate-500 transition-transform"
                                             :class="collapsedGroups['{{ $groupSlug }}'] ? '-rotate-90' : ''"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                        <span class="w-2 h-2 bg-blue-600 rounded-full"></span>
                                        <span>{{ $groupName }}</span>
                                        <span class="text-slate-400 text-[11px] font-normal normal-case">({{ count($permissions) }} quyền)</span>
                                    </button>
                                </td>

                                @foreach($roles as $role)
                                    <td class="py-2 px-3 text-center border-r border-slate-200 last:border-r-0">
                                        @if($role->name !== 'admin')
                                            <button type="button"
                                                    @click="toggleGroupRole('{{ $groupSlug }}', {{ $role->id }})"
                                                    class="text-[10px] px-2 py-0.5 rounded bg-white hover:bg-blue-50 text-slate-600 hover:text-blue-700 border border-slate-200 font-medium transition-colors cursor-pointer"
                                                    title="Bật / Tắt toàn bộ nhóm {{ $groupName }} cho {{ $role->display_name }}">
                                                Bật/Tắt nhóm
                                            </button>
                                        @else
                                            <span class="text-[10px] text-slate-400 font-mono">FULL</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>

                            <!-- Individual Permission Rows -->
                            @foreach($permissions as $permission)
                                @php
                                    $searchHaystack = $permission->description . ' ' . $permission->name . ' ' . $groupName;
                                @endphp
                                <tr class="hover:bg-blue-50/30 transition-colors"
                                    x-show="(selectedGroup === 'all' || selectedGroup === '{{ $groupSlug }}') && !collapsedGroups['{{ $groupSlug }}'] && matchesPermission(@js($searchHaystack))">
                                    <!-- Permission Title + Code Badge (No Duplicate Text) -->
                                    <td class="sticky left-0 z-10 bg-white py-3 px-5 border-r border-slate-200">
                                        <div class="font-semibold text-slate-800 text-xs leading-snug">
                                            {{ $permission->description ?: $permission->name }}
                                        </div>
                                        <div class="mt-1">
                                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-mono">{{ $permission->name }}</code>
                                        </div>
                                    </td>

                                    <!-- Roles Checkboxes -->
                                    @foreach($roles as $role)
                                        @php
                                            $hasPerm = $role->permissions->contains('id', $permission->id) || $role->name === 'admin';
                                        @endphp
                                        <td class="py-3 px-4 text-center border-r border-slate-200 last:border-r-0">
                                            @if($role->name === 'admin')
                                                <input type="checkbox"
                                                       checked
                                                       disabled
                                                       class="w-4 h-4 rounded border-slate-300 text-blue-600 cursor-not-allowed opacity-70">
                                                <input type="hidden" name="matrix[{{ $role->id }}][]" value="{{ $permission->id }}">
                                            @else
                                                <input type="checkbox"
                                                       name="matrix[{{ $role->id }}][]"
                                                       value="{{ $permission->id }}"
                                                       {{ $hasPerm ? 'checked' : '' }}
                                                       @change="recalculateCounts()"
                                                       class="role-check-{{ $role->id }} group-{{ $groupSlug }}-role-{{ $role->id }} w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer transition-colors">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach

                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Bottom Action Bar -->
            <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <span class="text-xs text-slate-500">
                    * Lưu ý: Nhấn <strong>"Lưu ma trận phân quyền"</strong> để áp dụng ngay lập tức. Mọi chức năng bỏ chọn sẽ bị ẩn và chặn truy cập 403.
                </span>

                <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-xs transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Lưu Ma Trận Phân Quyền</span>
                </button>
            </div>
        </div>
    </form>

    <!-- Hidden DELETE Forms for Roles -->
    @foreach($roles as $role)
        @if($role->name !== 'admin')
            <form id="delete-role-{{ $role->id }}" action="{{ route('admin.roles.destroy', $role->id) }}" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    @endforeach

    <!-- Modal: Thêm Vai trò mới -->
    <div x-show="addRoleModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95">

        <div @click.outside="addRoleModal = false" class="w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-xl p-6 space-y-4">

            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 flex items-center gap-2">
                    <svg class="w-4 h-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tạo Vai Trò Mới</span>
                </h3>
                <button @click="addRoleModal = false" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
            </div>

            <form action="{{ route('admin.roles.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Tên hiển thị vai trò <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           name="display_name"
                           required
                           placeholder="Ví dụ: Nhân viên Chăm sóc Khách hàng"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-900 text-xs placeholder:text-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                    <p class="text-[11px] text-slate-400 mt-1">Tên hiển thị công khai trên giao diện quản trị.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                        Mã định danh (Slug / Tùy chọn)
                    </label>
                    <input type="text"
                           name="name"
                           placeholder="customer_care (tự động tạo nếu để trống)"
                           class="w-full px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-900 text-xs placeholder:text-slate-400 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 font-mono">
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button @click="addRoleModal = false" type="button" class="px-3.5 py-2 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-800 bg-slate-100 transition-colors cursor-pointer">
                        Hủy bỏ
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 transition-colors shadow-xs cursor-pointer">
                        Khởi tạo vai trò
                    </button>
                </div>
            </form>

        </div>
    </div>

</div>
@endsection
