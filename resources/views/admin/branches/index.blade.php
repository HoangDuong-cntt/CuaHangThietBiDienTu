@extends('layouts.admin')

@section('title', 'Quản lý Chi nhánh')

@section('content')
<div class="space-y-6 max-w-6xl" x-data="branchManager()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <nav class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-600 transition">Dashboard</a>
                <span>&bull;</span>
                <span class="text-slate-800">Quản lý Chi nhánh</span>
            </nav>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Quản lý Đa Chi nhánh</h1>
            <p class="text-xs text-slate-500 mt-1">
                Hệ thống tự động chọn chi nhánh gần khách hàng nhất còn đủ hàng để tối ưu phí vận chuyển và thời gian giao.
            </p>
        </div>

        <button type="button"
                @click="openAdd()"
                class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider shadow-xs transition cursor-pointer shrink-0">
            <i class="fa-solid fa-plus mr-1"></i> Thêm chi nhánh mới
        </button>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($branches as $branch)
            <div class="bg-white rounded-2xl border {{ $branch->is_default ? 'border-blue-500 ring-1 ring-blue-500/20' : 'border-slate-200' }} p-5 shadow-2xs flex flex-col justify-between space-y-4">
                <div class="space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px] font-bold">{{ $branch->code }}</span>
                                <h2 class="text-base font-bold text-slate-900">{{ $branch->name }}</h2>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">SĐT: <strong class="text-slate-700">{{ $branch->phone }}</strong> &bull; {{ $branch->orders_count }} đơn hàng</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            @if($branch->is_default)
                                <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white text-[10px] font-bold uppercase">Mặc định</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $branch->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $branch->is_active ? 'Hoạt động' : 'Tạm ngưng' }}
                            </span>
                        </div>
                    </div>

                    <p class="text-xs text-slate-700 bg-slate-50 p-3 rounded-xl border border-slate-100">
                        <i class="fa-solid fa-location-dot text-blue-600 mr-1.5"></i>
                        {{ $branch->full_address }}
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap text-xs">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.branches.inventory', $branch) }}"
                           class="font-bold text-emerald-600 hover:text-emerald-700 flex items-center gap-1">
                            <i class="fa-solid fa-boxes-stacked"></i>
                            <span>Quản lý tồn kho</span>
                        </a>
                        <button type="button"
                                @click="openEdit(@js($branch))"
                                class="font-bold text-blue-600 hover:text-blue-700 cursor-pointer flex items-center gap-1">
                            <i class="fa-regular fa-pen-to-square"></i>
                            <span>Chỉnh sửa</span>
                        </button>
                    </div>

                    @if(! $branch->is_default)
                        <form action="{{ route('admin.branches.default', $branch) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="font-semibold text-slate-600 hover:text-blue-600 cursor-pointer">
                                Đặt mặc định
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full p-10 text-center bg-white rounded-2xl border border-dashed border-slate-200 text-sm text-slate-500">
                Chưa có chi nhánh nào. Bấm "Thêm chi nhánh mới" để khởi tạo.
            </div>
        @endforelse
    </div>

    <!-- Modal Thêm / Sửa Chi nhánh -->
    <div x-show="showModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-xs overflow-y-auto"
         @keydown.escape.window="showModal = false">
        <div class="w-full max-w-lg bg-white rounded-2xl border border-slate-200 shadow-2xl p-6 space-y-5 my-8"
             @click.away="showModal = false">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-bold text-slate-900" x-text="editMode ? 'Cập nhật Chi nhánh' : 'Thêm Chi nhánh Mới'"></h3>
                <button type="button" @click="showModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="editMode ? '{{ url('/admin/branches') }}/' + form.id : '{{ route('admin.branches.store') }}'"
                  method="POST"
                  class="space-y-4">
                @csrf
                <template x-if="editMode">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mã chi nhánh *</label>
                        <input type="text" name="code" x-model="form.code" required placeholder="CN-HCM"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm uppercase focus:border-blue-600 outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tên chi nhánh *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="Chi nhánh TP. Hồ Chí Minh"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:border-blue-600 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Số điện thoại *</label>
                    <input type="text" name="phone" x-model="form.phone" required placeholder="0901234567"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:border-blue-600 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tỉnh / Thành phố *</label>
                        <select name="province"
                                x-model="form.province"
                                @change="onProvinceChange($event.target.value)"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-600 outline-none">
                            <option value="">-- Chọn Tỉnh / TP --</option>
                            @foreach($provinces as $prov)
                                <option value="{{ $prov }}">{{ $prov }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Phường / Xã *</label>
                        <select name="ward"
                                x-model="form.ward"
                                :disabled="loadingWards || wards.length === 0"
                                required
                                class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white focus:border-blue-600 outline-none disabled:opacity-50">
                            <option value="" x-text="loadingWards ? 'Đang tải...' : '-- Chọn Phường / Xã --'"></option>
                            <template x-for="w in wards" :key="w.code || w.name">
                                <option :value="w.name" x-text="w.name" :selected="form.ward === w.name"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Số nhà, tên đường *</label>
                    <input type="text" name="street_address" x-model="form.street_address" required placeholder="123 Nguyễn Huệ"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:border-blue-600 outline-none">
                </div>

                <div class="flex items-center gap-6 pt-1">
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="rounded border-slate-300 text-blue-600">
                        <span>Đang hoạt động</span>
                    </label>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" x-model="form.is_default" class="rounded border-slate-300 text-blue-600">
                        <span>Đặt làm mặc định</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="showModal = false" class="px-4 py-2 text-xs font-semibold text-slate-500 cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase cursor-pointer">Lưu chi nhánh</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function branchManager() {
    return {
        showModal: false,
        editMode: false,
        loadingWards: false,
        provincesV2: [],
        wards: [],
        wardsCache: {},
        form: {
            id: null,
            code: '',
            name: '',
            phone: '',
            province: '',
            ward: '',
            street_address: '',
            is_active: true,
            is_default: false,
        },
        async fetchProvinces() {
            if (this.provincesV2.length > 0) return;
            try {
                const res = await fetch('{{ route('api.locations.v2.provinces') }}');
                const json = await res.json();
                if (json.success && Array.isArray(json.data) && json.data.length > 0) {
                    this.provincesV2 = json.data;
                    return;
                }
            } catch (_) {}
            try {
                const direct = await fetch('https://provinces.open-api.vn/api/v2/p/');
                if (direct.ok) this.provincesV2 = await direct.json();
            } catch (_) {}
        },
        async loadWards(provinceName, keepWard = '') {
            await this.fetchProvinces();
            const matched = this.provincesV2.find(p => p.name === provinceName);
            if (!matched || !matched.code) {
                this.wards = keepWard ? [{ code: 'saved', name: keepWard }] : [];
                return;
            }
            const code = matched.code;
            if (this.wardsCache[code]) {
                this.wards = [...this.wardsCache[code]];
            } else {
                this.loadingWards = true;
                let list = [];
                try {
                    const url = '{{ route('api.locations.v2.wards', ['code' => '__CODE__']) }}'.replace('__CODE__', code);
                    const res = await fetch(url);
                    const json = await res.json();
                    if (json.success && Array.isArray(json.data) && json.data.length > 0) {
                        list = json.data;
                    }
                } catch (_) {}
                if (list.length === 0) {
                    try {
                        const direct = await fetch(`https://provinces.open-api.vn/api/v2/p/${code}?depth=2`);
                        if (direct.ok) {
                            const d = await direct.json();
                            list = Array.isArray(d.wards) ? d.wards : [];
                        }
                    } catch (_) {}
                }
                this.loadingWards = false;
                if (list.length > 0) this.wardsCache[code] = list;
                this.wards = [...list];
            }
            if (keepWard && !this.wards.some(w => w.name === keepWard)) {
                this.wards.unshift({ code: 'saved', name: keepWard });
            }
        },
        async onProvinceChange(val) {
            this.form.ward = '';
            this.wards = [];
            if (val) await this.loadWards(val, '');
        },
        openAdd() {
            this.editMode = false;
            this.form = { id: null, code: '', name: '', phone: '', province: '', ward: '', street_address: '', is_active: true, is_default: false };
            this.wards = [];
            this.showModal = true;
            this.fetchProvinces();
        },
        async openEdit(branch) {
            this.editMode = true;
            this.form = {
                id: branch.id,
                code: branch.code,
                name: branch.name,
                phone: branch.phone,
                province: branch.province,
                ward: branch.ward,
                street_address: branch.street_address,
                is_active: Boolean(branch.is_active),
                is_default: Boolean(branch.is_default),
            };
            this.showModal = true;
            await this.loadWards(branch.province, branch.ward);
        }
    };
}
</script>
@endsection
