<div
    x-data="proformaModal(@js([
        'modalUrl' => route('proformas.modal', '__ID__'),
        'createUrl' => route('proformas.create'),
        'editUrl' => route('proformas.edit', '__ID__'),
    ]))"
    x-init="boot()"
    x-on:proforma-updated.window="if ($event.detail?.id) refreshDetail($event.detail.id)"
    x-on:proforma-list-refresh.window="refreshList()"
>
    <x-modal name="proforma-workflow" max-width="4xl" title="جزئیات پیش‌فاکتور">
        <div id="proforma-modal-content" aria-live="polite"></div>
    </x-modal>
</div>
