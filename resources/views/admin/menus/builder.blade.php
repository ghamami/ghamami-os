@extends('layouts.app')

@section('title', 'سازندهٔ منوی سایدبار')
@section('heading', 'سازندهٔ منوی سایدبار')
@section('subheading', 'چیدمان منو را برای همه، یک نقش سفارشی یا یک کاربر تنظیم کنید.')

@section('content')
<div
    x-data="menuBuilder({
        scopeType: @js($initialScopeType),
        scopeId: @js($initialScopeId),
        indexUrl: @js($indexUrl),
        updateUrl: @js($updateUrl),
        destroyUrl: @js($destroyUrl),
        previewUrl: @js($previewUrl),
    })"
    class="space-y-5"
>
    <nav class="flex flex-wrap gap-2 border-b border-gray-200 pb-3" aria-label="بخش‌های مدیریت">
        <a href="{{ route('admin.roles') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100">نقش‌ها و دسترسی‌ها</a>
        <a href="{{ route('admin.menus.builder') }}" aria-current="page" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white">منوی سایدبار</a>
    </nav>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="min-w-0 space-y-5">
            <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-soft sm:p-5">
                <h2 class="mb-3 text-sm font-semibold text-gray-900">محدودهٔ چیدمان</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" x-on:click="chooseScope('global')" :class="scopeType === 'global' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded-lg px-3 py-2 text-sm font-medium">سراسری</button>
                    <button type="button" x-on:click="chooseScope('role')" :class="scopeType === 'role' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded-lg px-3 py-2 text-sm font-medium">نقش سفارشی</button>
                    <button type="button" x-on:click="chooseScope('user')" :class="scopeType === 'user' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'" class="rounded-lg px-3 py-2 text-sm font-medium">کاربر</button>
                </div>

                <div x-show="scopeType !== 'global'" x-cloak class="mt-4 space-y-2">
                    <label class="label" x-text="scopeType === 'role' ? 'جستجو و انتخاب نقش سفارشی' : 'جستجو و انتخاب کاربر'"></label>
                    <input type="search" class="input" x-model="scopeSearch" placeholder="نام یا شناسه را جستجو کنید…">
                    <select class="input" :value="scopeId" x-on:change="selectScope($event.target.value)">
                        <option value="">انتخاب کنید</option>
                        <template x-for="scope in matchingScopes" :key="scope.id">
                            <option :value="scope.id" x-text="scope.name"></option>
                        </template>
                    </select>
                </div>
                <p x-show="errorMessage" x-text="errorMessage" class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700" role="alert"></p>
                <p x-show="!loading && !hasSavedLayout" x-cloak class="mt-3 rounded-xl bg-sky-50 px-3 py-2 text-sm leading-6 text-sky-800">
                    هنوز چیدمانی برای این محدوده ذخیره نشده؛ منوی پیش‌فرضِ قابل‌ویرایش به‌عنوان نقطهٔ شروع بارگذاری شده است.
                </p>
            </div>

            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <section class="min-w-0 rounded-2xl border border-gray-100 bg-white p-4 shadow-soft sm:p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-gray-900">درخت منو</h2>
                        <button type="button" x-on:click="reset()" :disabled="!hasSavedLayout || resetting || loading" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40">بازگشت به پیش‌فرض</button>
                    </div>

                    <div class="mb-4 grid gap-2 sm:grid-cols-[minmax(0,1fr)_9rem_auto]">
                        <input type="text" class="input" x-model="groupLabel" maxlength="60" placeholder="نام آکاردئون تازه">
                        <select class="input" x-model="groupIcon" aria-label="آیکون آکاردئون">
                            <template x-for="icon in icons" :key="icon"><option :value="icon" x-text="icon"></option></template>
                        </select>
                        <button type="button" x-on:click="addGroup()" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">افزودن آکاردئون</button>
                    </div>

                    <div class="mb-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_15rem]">
                        <label class="sr-only" for="menu-link-search">جستجوی مقصدها</label>
                        <input id="menu-link-search" type="search" class="input" x-model="catalogSearch" placeholder="جستجوی مقصدهای منو…">
                        <select class="input" x-model="selectedParent" aria-label="جای افزودن پیوند">
                            <option value="">افزودن به ریشهٔ منو</option>
                            <template x-for="target in accordionTargets()" :key="target.id">
                                <option :value="target.id" x-text="`افزودن داخل ${target.label}`"></option>
                            </template>
                        </select>
                    </div>
                    <div class="mb-5 max-h-52 space-y-1 overflow-y-auto rounded-xl border border-gray-100 p-2">
                        <template x-for="item in matchingCatalog" :key="item.key">
                            <div class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5" :class="item.available ? 'text-gray-700' : 'bg-gray-50 text-gray-400'">
                                <div class="min-w-0">
                                    <div class="truncate text-sm" x-text="item.label"></div>
                                    <div class="text-[11px] text-gray-400" x-show="!item.available" x-text="item.reason"></div>
                                </div>
                                <button type="button" x-on:click="addLink(item)" :disabled="!item.available || isInTree(item.key)" class="shrink-0 rounded-md px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:text-gray-400" x-text="isInTree(item.key) ? 'افزوده شد' : 'افزودن'"></button>
                            </div>
                        </template>
                    </div>

                    <div x-show="flatten().some((row) => row.node.type === 'link' && availability(row.node.catalog_key)?.available === false)" x-cloak class="mb-3 rounded-xl bg-amber-50 px-3 py-2 text-sm leading-6 text-amber-800">
                        این چیدمان پیوندهایی دارد که برای محدودهٔ انتخاب‌شده مجاز نیستند؛ آن‌ها در منوی واقعی پنهان می‌مانند.
                    </div>

                    <p x-show="loading" class="py-8 text-center text-sm text-gray-400">در حال بارگذاری…</p>
                    <div x-show="!loading && tree.length === 0" x-cloak class="rounded-xl border border-dashed border-gray-200 p-6 text-center text-sm text-gray-400">درخت منو خالی است.</div>
                    <ol x-show="!loading" class="space-y-2">
                        <template x-for="row in flatten()" :key="row.id">
                            <li
                                draggable="true"
                                x-on:dragstart="draggingId = row.id"
                                x-on:dragend="draggingId = ''"
                                x-on:dragover.prevent
                                x-on:drop.stop.prevent="moveBefore(row.node)"
                                :style="`margin-inline-start:${Math.min(row.depth, 2) * 1.25}rem`"
                                class="rounded-xl border border-gray-200 bg-white p-3 transition"
                                :class="row.node.hidden ? 'opacity-50' : 'hover:border-indigo-200'"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="cursor-grab select-none text-gray-300" aria-label="برای جابه‌جایی بکشید">⠿</span>
                                    <span x-show="row.node.type === 'accordion'" class="rounded-md bg-indigo-50 px-2 py-1 text-[10px] font-medium text-indigo-700">آکاردئون</span>
                                    <span x-show="row.node.type === 'link'" class="rounded-md bg-gray-100 px-2 py-1 text-[10px] font-medium text-gray-600">پیوند</span>

                                    <template x-if="row.node.type === 'accordion'">
                                        <div class="flex min-w-[12rem] flex-1 flex-wrap gap-2">
                                            <input type="text" maxlength="60" x-model="row.node.label" x-on:input="changed()" class="input min-w-[9rem] flex-1 !py-1.5 !text-xs" aria-label="نام آکاردئون">
                                            <select x-model="row.node.icon" x-on:change="changed()" class="input w-32 !py-1.5 !text-xs" aria-label="آیکون">
                                                <template x-for="icon in icons" :key="icon"><option :value="icon" x-text="icon"></option></template>
                                            </select>
                                        </div>
                                    </template>
                                    <template x-if="row.node.type === 'link'">
                                        <span class="min-w-0 flex-1 truncate text-sm" x-text="availability(row.node.catalog_key)?.label || row.node.catalog_key"></span>
                                    </template>
                                    <span x-show="row.parentLabel" class="text-[10px] text-gray-400" x-text="`در ${row.parentLabel}`"></span>
                                </div>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <button type="button" x-on:click="move(row.node, -1)" class="rounded-md bg-gray-50 px-2 py-1 text-[11px] text-gray-600 hover:bg-gray-100">بالا</button>
                                    <button type="button" x-on:click="move(row.node, 1)" class="rounded-md bg-gray-50 px-2 py-1 text-[11px] text-gray-600 hover:bg-gray-100">پایین</button>
                                    <button type="button" x-show="row.depth < 2 && row.index > 0 && row.nodes[row.index - 1].type === 'accordion'" x-on:click="moveIntoPrevious(row.node)" class="rounded-md bg-indigo-50 px-2 py-1 text-[11px] text-indigo-700 hover:bg-indigo-100">انتقال به داخل آکاردئون قبلی</button>
                                    <button type="button" x-show="row.node.type === 'accordion'" x-on:drop.stop.prevent="moveInto(row.node)" x-on:dragover.prevent class="rounded-md bg-indigo-50 px-2 py-1 text-[11px] text-indigo-700 hover:bg-indigo-100">رهاکردن داخل این آکاردئون</button>
                                    <button type="button" x-on:click="row.node.hidden = !row.node.hidden; changed()" class="rounded-md bg-amber-50 px-2 py-1 text-[11px] text-amber-800 hover:bg-amber-100" x-text="row.node.hidden ? 'نمایش' : 'مخفی'"></button>
                                    <button type="button" x-on:click="remove(row.node)" class="rounded-md bg-red-50 px-2 py-1 text-[11px] text-red-700 hover:bg-red-100">حذف</button>
                                </div>
                            </li>
                        </template>
                    </ol>

                    <div class="mt-5 flex flex-wrap justify-end gap-2 border-t border-gray-100 pt-4">
                        <button type="button" x-on:click="save()" :disabled="saving || loading || (scopeType !== 'global' && !scopeId)" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50" x-text="saving ? 'در حال ذخیره…' : 'ذخیرهٔ چیدمان'"></button>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-100 bg-white p-4 shadow-soft sm:p-5">
                    <h2 class="mb-3 text-sm font-semibold text-gray-900">پیش‌نمایش زنده</h2>
                    {{-- فقط HTML رندرشده و escapeشدهٔ سرور، پس از اعتبارسنجی درخت و whitelist آیکون‌ها، تزریق می‌شود. --}}
                    <div class="max-h-[42rem] overflow-y-auto rounded-xl border border-gray-100 bg-white" x-html="previewHtml"></div>
                </section>
            </div>
        </section>

        <aside class="h-fit rounded-2xl border border-gray-100 bg-white p-4 shadow-soft">
            <h2 class="mb-2 text-sm font-semibold text-gray-900">راهنما</h2>
            <ul class="space-y-2 text-xs leading-6 text-gray-500">
                <li>برای جابه‌جایی، بکشید یا از دکمه‌های بالا و پایین استفاده کنید.</li>
                <li>برای تو‌در‌توکردن، دکمهٔ انتقال را بزنید یا روی آکاردئون رها کنید. حداکثر عمق سه سطح است.</li>
                <li>آیتم خاکستری برای محدودهٔ انتخاب‌شده مجاز نیست و در سایدبار نهایی نمایش داده نمی‌شود.</li>
                <li>مخفی‌کردن، گره را در چیدمان نگه می‌دارد اما از سایدبار کنار می‌گذارد.</li>
                <li>این چیدمان فقط ظاهر منو را تغییر می‌دهد؛ دسترسی مسیرها همچنان سمت سرور کنترل می‌شود.</li>
            </ul>
        </aside>
    </div>
</div>
@endsection
