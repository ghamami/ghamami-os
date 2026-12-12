@extends('layouts.app')

@section('title', 'مدیریت نقش‌ها')

@section('content')
<div x-data="roleManager(@js($roles->values()), @js($permissions ?? []), {
    storeUrl: @js($storeUrl ?? ''),
    updateUrlTemplate: @js($updateUrlTemplate ?? ''),
    assignUserUrl: @js($assignUserUrl ?? ''),
})" class="space-y-6">
    <nav class="flex flex-wrap gap-2 border-b border-slate-200 pb-3" aria-label="بخش‌های مدیریت">
        <a href="{{ route('admin.roles') }}" aria-current="page" class="rounded-lg bg-[#0F2942] px-3 py-2 text-sm font-medium text-white">نقش‌ها و دسترسی‌ها</a>
        @if (auth()->user()->hasPermission('menus.manage'))
            <a href="{{ route('admin.menus.builder') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-[#0F2942]">منوی سایدبار</a>
        @endif
    </nav>

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-[#0F2942]">مدیریت نقش‌ها و دسترسی‌ها</h1>
            <p class="text-sm text-slate-500 mt-1">ساخت نقش سفارشی و تعیین سطح دسترسی کاربران</p>
        </div>

        <button
            type="button"
            @click="openCreate()"
            class="px-4 py-2 rounded-lg bg-[#EA580C] text-white text-sm font-medium hover:opacity-95 transition">
            افزودن نقش جدید
        </button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-right border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-xs text-slate-600">
                    <th class="py-3 px-4">#</th>
                    <th class="py-3 px-4">نام نقش</th>
                    <th class="py-3 px-4">شناسه (Slug)</th>
                    <th class="py-3 px-4">نقش پایه</th>
                    <th class="py-3 px-4">تعداد کاربران</th>
                    <th class="py-3 px-4">وضعیت</th>
                    <th class="py-3 px-4">عملیات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
                @forelse ($roles as $role)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3 px-4 tabular-nums">{{ $loop->iteration }}</td>
                        <td class="py-3 px-4 font-medium text-[#0F2942]">{{ $role->name }}</td>
                        <td class="py-3 px-4 text-slate-500 font-mono text-xs">{{ $role->slug }}</td>
                        <td class="py-3 px-4">{{ $role->base_role }}</td>
                        <td class="py-3 px-4 tabular-nums">{{ $role->users_count ?? 0 }}</td>
                        <td class="py-3 px-4">
                            @if ($role->is_active ?? true)
                                <span class="px-2.5 py-1 rounded-full text-xs bg-emerald-50 text-emerald-700">فعال</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs bg-slate-100 text-slate-600">غیرفعال</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="openEdit(@js($role))"
                                    class="px-3 py-1 rounded-md text-xs bg-slate-100 text-[#0F2942] hover:bg-slate-200">
                                    ویرایش
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-500">هیچ نقشی ثبت نشده است.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div
        x-show="modalOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div
            @click.outside="closeModal()"
            class="w-full max-w-2xl bg-white rounded-2xl border border-slate-200 p-6 space-y-5 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-lg font-bold text-[#0F2942]" x-text="editingId ? 'ویرایش نقش' : 'ایجاد نقش جدید'"></h2>
                <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <form @submit.prevent="saveRole()" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">نام نقش</label>
                        <input
                            type="text"
                            x-model="form.name"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0F2942]">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">نقش پایه</label>
                        <select
                            x-model="form.base_role"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0F2942]">
                            <option value="agent">کارشناس (agent)</option>
                            <option value="admin">مدیر (admin)</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">توضیحات</label>
                    <textarea
                        x-model="form.description"
                        rows="2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:border-[#0F2942]"></textarea>
                </div>

                <div class="space-y-3">
                    <div class="text-xs font-bold text-[#0F2942]">دسترسی‌ها</div>
                    <template x-for="(group, groupKey) in permissionGroups" :key="groupKey">
                        <div class="rounded-xl border border-slate-200 p-3 space-y-2">
                            <div class="text-xs font-semibold text-slate-700" x-text="group.label ?? groupKey"></div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <template x-for="perm in (group.permissions ?? group)" :key="perm.key ?? perm">
                                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            :value="perm.key ?? perm"
                                            x-model="form.permissions"
                                            class="rounded border-slate-300 text-[#EA580C] focus:ring-[#EA580C]">
                                        <span x-text="perm.label ?? perm"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="closeModal()"
                        class="px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                        انصراف
                    </button>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="px-4 py-2 rounded-lg bg-[#0F2942] text-white text-sm font-medium hover:opacity-95 disabled:opacity-50">
                        ذخیره تغییرات
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
