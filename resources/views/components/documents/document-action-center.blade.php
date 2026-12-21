<div x-cloak x-effect="document.documentElement.classList.toggle('modal-open', emailTypeOpen || emailOpen || paymentOpen || conversionOpen || confirmOpen)" @keydown.escape.window="if (emailTypeOpen) closeEmailType(); else if (emailOpen) closeEmail(); else if (paymentOpen) closePayment(); else if (conversionOpen) closeConversion(); else if (confirmOpen) closeConfirm();">
<template x-teleport="body">
<div>
    <div x-show="notice.show" x-transition class="fixed bottom-6 right-6 z-[80] max-w-md rounded-lg px-4 py-3 text-sm font-semibold text-white shadow-lg" :class="notice.type === 'error' ? 'bg-error' : 'bg-success'" role="status" aria-live="polite"><span x-text="notice.message"></span><button type="button" class="ml-4 opacity-80 hover:opacity-100" @click="notice.show = false" :aria-label="i18n.close"><x-icon name="o-x-mark" class="inline size-4" /></button></div>
    <div x-show="emailTypeOpen" x-trap.inert.noscroll="emailTypeOpen" class="modal-viewport" role="dialog" aria-modal="true" aria-labelledby="document-email-type-title">
        <div class="modal-backdrop bg-black/30" @click="closeEmailType()"></div>
        <div class="modal-panel modal-panel--md rounded-xl bg-white p-6">
            <div class="mb-5 flex items-center justify-between gap-4"><div><h2 id="document-email-type-title" class="text-lg font-bold text-content" x-text="withDocument(i18n.email_type_title)"></h2><p class="mt-1 text-sm text-content-muted" x-text="i18n.email_type_subtitle"></p></div><button type="button" class="rounded-md p-1 text-content-muted hover:bg-surface-muted" @click="closeEmailType()" :aria-label="i18n.close"><x-icon name="o-x-mark" class="size-5" /></button></div>
            <div class="space-y-3">
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border-light p-3"><input x-model="emailKind" type="radio" value="notification"><span><span class="block text-sm font-semibold" x-text="i18n.email_kind_notification_title"></span><span class="block text-xs text-content-muted" x-text="i18n.email_kind_notification_hint"></span></span></label>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border-light p-3"><input x-model="emailKind" type="radio" value="reminder"><span><span class="block text-sm font-semibold" x-text="i18n.email_kind_reminder_title"></span><span class="block text-xs text-content-muted" x-text="i18n.email_kind_reminder_hint"></span></span></label>
            </div>
            <div class="mt-6 flex justify-end gap-3"><button type="button" class="btn-ghost" @click="closeEmailType()" x-text="i18n.cancel"></button><button type="button" class="btn-brand" @click="confirmEmailType()" x-text="i18n.continue"></button></div>
        </div>
    </div>
    <div x-show="emailOpen" x-trap.inert.noscroll="emailOpen" x-init="$watch('emailOpen', (open) => open && $nextTick(() => $refs.emailRecipient?.focus()))" class="modal-viewport" role="dialog" aria-modal="true" aria-labelledby="document-email-title">
        <div class="modal-backdrop bg-black/30" @click="closeEmail()"></div>
        <div class="modal-panel modal-panel--lg rounded-xl bg-white p-6">
            <div class="mb-5 flex items-center justify-between gap-4"><h2 id="document-email-title" class="text-lg font-bold text-content" x-text="emailModalTitle()"></h2><button type="button" class="rounded-md p-1 text-content-muted hover:bg-surface-muted" @click="closeEmail()" :aria-label="i18n.close"><x-icon name="o-x-mark" class="size-5" /></button></div>
            <template x-if="emailLoading"><p class="py-10 text-center text-sm text-content-muted" x-text="emailKind === 'reminder' ? i18n.email_loading_reminder : i18n.email_loading"></p></template>
            <form x-show="!emailLoading" class="space-y-4" @submit.prevent="submitEmail()">
                <div><label for="email-recipient" class="mb-1 block text-sm font-semibold" x-text="i18n.recipient"></label><input x-ref="emailRecipient" id="email-recipient" x-model="email.recipientEmail" type="email" required class="input-field h-11 w-full rounded-md border border-border px-3"></div>
                <div class="grid gap-4 sm:grid-cols-2"><div><label for="email-cc" class="mb-1 block text-sm font-semibold" x-text="i18n.cc"></label><input id="email-cc" x-model="email.cc" type="email" class="input-field h-11 w-full rounded-md border border-border px-3"></div><div><label for="email-bcc" class="mb-1 block text-sm font-semibold" x-text="i18n.bcc"></label><input id="email-bcc" x-model="email.bcc" type="email" class="input-field h-11 w-full rounded-md border border-border px-3"></div></div>
                <div><label for="email-subject" class="mb-1 block text-sm font-semibold" x-text="i18n.subject"></label><input id="email-subject" x-model="email.subject" type="text" class="input-field h-11 w-full rounded-md border border-border px-3"></div>
                <label class="flex items-start justify-between gap-4 rounded-lg border border-border-light bg-surface-muted p-3"><span><span class="block text-sm font-semibold" x-text="i18n.attach_document"></span><span class="block text-xs text-content-muted" x-text="i18n.attach_document_hint"></span></span><input x-model="email.attachPdf" type="checkbox" class="mt-1 size-4 rounded border-border text-primary"></label>
                <div><label for="email-body" class="mb-1 block text-sm font-semibold" x-text="i18n.message"></label><textarea id="email-body" x-model="email.body" rows="12" class="input-field w-full resize-y rounded-md border border-border px-3 py-2"></textarea></div>
                <p x-show="error" x-text="error" class="text-sm text-error"></p>
                <div class="flex justify-end gap-3"><button type="button" class="btn-ghost" @click="closeEmail()" x-text="i18n.cancel"></button><button type="submit" class="btn-brand" :disabled="busy"><span x-text="busy ? i18n.sending : (emailKind === 'reminder' ? i18n.confirm_and_send : i18n.send_email)"></span></button></div>
            </form>
        </div>
    </div>

    <div x-show="paymentOpen" x-trap.inert.noscroll="paymentOpen" x-init="$watch('paymentOpen', (open) => open && $nextTick(() => $refs.paymentAmount?.focus()))" class="modal-viewport" role="dialog" aria-modal="true" aria-labelledby="document-payment-title">
        <div class="modal-backdrop bg-black/30" @click="closePayment()"></div>
        <div class="modal-panel modal-panel--md rounded-xl bg-white p-6">
            <div class="mb-5 flex items-center justify-between gap-4"><div><h2 id="document-payment-title" class="text-lg font-bold text-content" x-text="`${paymentCopy().title} ${documentLabel()}`"></h2><p class="mt-1 text-sm text-content-muted" x-text="i18n.payment_intro.replace(':action', paymentCopy().action)"></p></div><button type="button" class="rounded-md p-1 text-content-muted hover:bg-surface-muted" @click="closePayment()" :aria-label="i18n.close"><x-icon name="o-x-mark" class="size-5" /></button></div>
            <form class="space-y-4" @submit.prevent="savePayment()">
                <div class="rounded-lg border border-border-light p-4"><div class="mb-3 flex items-center justify-between"><p class="text-sm font-semibold" x-text="editingPaymentId ? paymentCopy().editTitle : paymentCopy().newTitle"></p><button x-show="editingPaymentId" type="button" class="text-sm font-semibold text-primary" @click="resetPaymentForm()" x-text="i18n.cancel_edit"></button></div><div><label for="payment-amount" class="mb-1 block text-sm font-semibold" x-text="i18n.amount_eur"></label><input x-ref="paymentAmount" id="payment-amount" x-model="payment.amount" type="number" min="0.01" step="0.01" required class="input-field h-11 w-full rounded-md border border-border px-3"></div><div class="mt-3 flex gap-2"><button type="button" class="btn-outline px-3 py-1 text-xs" @click="setQuickPayment(1)" x-text="i18n.quick_all"></button><button type="button" class="btn-outline px-3 py-1 text-xs" @click="setQuickPayment(.5)" x-text="i18n.quick_half"></button><button type="button" class="btn-outline px-3 py-1 text-xs" @click="setQuickPayment(1 / 3)" x-text="i18n.quick_third"></button></div><div class="mt-3"><label for="payment-date" class="mb-1 block text-sm font-semibold" x-text="paymentCopy().dateLabel"></label><x-date-picker id="payment-date" label="" x-model="payment.paidAt" /></div><div class="mt-3"><label for="payment-reference" class="mb-1 block text-sm font-semibold" x-text="paymentCopy().referenceLabel"></label><input id="payment-reference" x-model="payment.reference" type="text" class="input-field h-11 w-full rounded-md border border-border px-3" :placeholder="i18n.reference_placeholder"></div><div class="mt-3"><label for="payment-notes" class="mb-1 block text-sm font-semibold" x-text="paymentCopy().notesLabel"></label><input id="payment-notes" x-model="payment.notes" type="text" class="input-field h-11 w-full rounded-md border border-border px-3" :placeholder="i18n.notes_placeholder"></div><div class="mt-3"><label for="payment-bank" class="mb-1 block text-sm font-semibold" x-text="paymentCopy().bankLabel"></label><input id="payment-bank" x-model="payment.bankName" type="text" class="input-field h-11 w-full rounded-md border border-border px-3" :placeholder="i18n.bank_placeholder"></div></div>
                <div class="rounded-lg border border-border-light bg-surface-muted p-3 text-sm"><div class="flex justify-between"><span x-text="paymentCopy().totalPaidLabel"></span><strong x-text="money(selectedDocument?.totalPaid)"></strong></div><div class="mt-1 flex justify-between"><span x-text="paymentCopy().remainingLabel"></span><strong x-text="money(remainingBalance())"></strong></div></div>
                <div class="rounded-lg border border-border-light p-4"><p class="mb-3 text-sm font-semibold" x-text="paymentCopy().listTitle"></p><template x-if="selectedDocument?.payments?.length"><div class="space-y-3"><template x-for="entry in selectedDocument.payments" :key="entry.id"><div class="flex items-start justify-between gap-4 border-b border-border-light pb-3 last:border-0 last:pb-0"><div class="min-w-0 text-sm"><p class="font-semibold" x-text="money(entry.amount)"></p><p class="text-content-muted" x-text="formatDate(entry.paidAt)"></p><p x-show="entry.reference" class="text-content-muted" x-text="i18n.ref_prefix.replace(':value', entry.reference)"></p><p x-show="entry.notes" class="text-content-muted" x-text="i18n.notes_prefix.replace(':value', entry.notes)"></p><p x-show="entry.bankName" class="text-content-muted" x-text="i18n.bank_prefix.replace(':value', entry.bankName)"></p></div><div class="flex shrink-0 gap-2"><button type="button" class="text-sm font-semibold text-primary" @click="editPayment(entry)" x-text="i18n.edit"></button><button type="button" class="text-sm font-semibold text-error" :disabled="busy" @click="deletePayment(entry)" x-text="i18n.delete"></button></div></div></template></div></template><p x-show="!selectedDocument?.payments?.length" class="text-sm text-content-muted" x-text="paymentCopy().emptyListLabel"></p></div>
                <p x-show="error" x-text="error" class="text-sm text-error"></p>
                <div class="flex justify-end gap-3"><button type="button" class="btn-ghost" @click="closePayment()" x-text="i18n.close"></button><button type="submit" class="btn-brand" :disabled="busy"><span x-text="busy ? i18n.saving : (editingPaymentId ? paymentCopy().updateLabel : paymentCopy().saveLabel)"></span></button></div>
            </form>
        </div>
    </div>

    <div x-show="conversionOpen" x-trap.inert.noscroll="conversionOpen" class="modal-viewport" role="dialog" aria-modal="true" aria-labelledby="document-conversion-title">
        <div class="modal-backdrop bg-black/30" @click="closeConversion()"></div>
        <div class="modal-panel modal-panel--md rounded-xl bg-white p-6">
            <div class="mb-5 flex items-center justify-between gap-4"><div><h2 id="document-conversion-title" class="text-lg font-bold text-content" x-text="withDocument(i18n.convert_title)"></h2><p class="mt-1 text-sm text-content-muted" x-text="i18n.convert_subtitle"></p></div><button type="button" class="rounded-md p-1 text-content-muted hover:bg-surface-muted" @click="closeConversion()" :aria-label="i18n.close"><x-icon name="o-x-mark" class="size-5" /></button></div>
            <form method="POST" :action="selectedDocument ? `${base}/${selectedDocument.id}/convert` : ''" class="space-y-4">
                @csrf
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border-light p-3"><input x-model="conversion.mode" type="radio" name="mode" value="create"><span><span class="block text-sm font-semibold" x-text="i18n.convert_create_title"></span><span class="block text-xs text-content-muted" x-text="i18n.convert_create_hint"></span></span></label>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border-light p-3"><input x-model="conversion.mode" type="radio" name="mode" value="link"><span><span class="block text-sm font-semibold" x-text="i18n.convert_link_title"></span><span class="block text-xs text-content-muted" x-text="i18n.convert_link_hint"></span></span></label>
                <div x-show="conversion.mode === 'link'" class="space-y-3 rounded-lg border border-border-light bg-surface-muted p-3">
                    <label for="conversion-search" class="block text-sm font-semibold"><span x-text="i18n.convert_search_label"></span><input id="conversion-search" x-model="conversion.search" type="search" class="mt-1 h-11 w-full rounded-md border border-border bg-white px-3 text-sm" :placeholder="i18n.convert_search_placeholder"></label>
                    <label for="conversion-invoice" class="block text-sm font-semibold"><span x-text="i18n.convert_invoice_label"></span><select id="conversion-invoice" x-model="conversion.invoiceId" name="invoice_id" :required="conversion.mode === 'link'" class="mt-1 h-11 w-full rounded-md border border-border bg-white px-3 text-sm"><option value="" x-text="i18n.convert_invoice_placeholder"></option><template x-for="invoice in eligibleLinkableInvoices()" :key="invoice.id"><option :value="invoice.id" x-text="`${invoice.number ?? `#${invoice.id}`} · ${formatDate(invoice.date)} · ${money(invoice.totalGross)}`"></option></template></select></label>
                    <p x-show="eligibleLinkableInvoices().length === 0" class="text-xs text-content-muted" x-text="i18n.convert_no_matches"></p>
                </div>
                <div class="flex justify-end gap-3"><button type="button" class="btn-ghost" @click="closeConversion()" x-text="i18n.cancel"></button><button type="submit" class="btn-brand" x-text="conversion.mode === 'link' ? i18n.link_invoice : i18n.create_invoice"></button></div>
            </form>
        </div>
    </div>

    <div x-show="confirmOpen" x-trap.inert.noscroll="confirmOpen" class="modal-viewport" role="dialog" aria-modal="true" aria-labelledby="document-confirm-title">
        <div class="modal-backdrop bg-black/30" @click="closeConfirm()"></div>
        <div class="modal-panel modal-panel--md rounded-xl bg-white p-6"><h2 id="document-confirm-title" class="text-lg font-bold text-content" x-text="confirm.title"></h2><p class="mt-3 whitespace-pre-line text-sm leading-6 text-content-muted" x-text="confirm.message"></p><p x-show="error" x-text="error" class="mt-3 text-sm text-error"></p><div class="mt-6 flex justify-end gap-3"><button type="button" class="btn-ghost" @click="closeConfirm()" x-text="i18n.cancel"></button><button type="button" :class="confirm.danger ? 'btn-danger' : 'btn-brand'" :disabled="busy" @click="executeWorkflow()"><span x-text="busy ? i18n.workflow_busy : confirm.submit"></span></button></div></div>
    </div>
</div>
</template>
</div>

<script data-navigate-once>
    window.documentActionCenter ??= function (config) {
        const i18n = config.i18n ?? {};
        return {
            ...config,
            i18n,
            selectedDocument: null,
            busy: false,
            error: '',
            emailTypeOpen: false,
            emailOpen: false,
            emailLoading: false,
            emailKind: 'notification',
            reminderScenario: null,
            paymentOpen: false,
            conversionOpen: false,
            confirmOpen: false,
            notice: { show: false, message: '', type: 'success', timeout: null },
            editingPaymentId: null,
            email: { recipientEmail: '', cc: '', bcc: '', subject: '', body: '', attachPdf: true },
            payment: { amount: '', paidAt: '', reference: '', notes: '', bankName: '' },
            conversion: { mode: 'create', invoiceId: '', search: '' },
            confirm: { action: '', title: '', message: '', submit: '', danger: false },
            withDocument(template) {
                return (template ?? '').replace(':document', this.documentLabel());
            },
            handleAction(detail) {
                const document = this.documents.find((item) => item.id === Number(detail.id));
                if (!document || this.busy) return;

                this.selectedDocument = document;
                this.error = '';
                if (detail.action === 'email') this.startEmailFlow();
                if (detail.action === 'payment') this.openPayment();
                if (detail.action === 'convert') this.openConversion();
                if (detail.action === 'reverse-self-invoice') this.openConfirm('reverse-self-invoice');
                if (detail.action === 'validate-xml') this.openConfirm('validate-xml');
                if (detail.action === 'send-sdi') this.openConfirm('send-sdi');
                if (detail.action === 'delete') this.openConfirm('delete');
            },
            documentLabel() {
                return this.selectedDocument?.number ?? (this.selectedDocument ? `#${this.selectedDocument.id}` : '');
            },
            canChooseEmailType() {
                return this.type === 'sales'
                    && this.selectedDocument?.status !== 'draft'
                    && this.remainingBalance() > 0;
            },
            reminderScenarioForDocument() {
                const dueDate = this.selectedDocument?.dueDate;
                if (!dueDate) return 'open';
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const due = new Date(`${dueDate}T00:00:00`);
                return due < today ? 'overdue' : 'upcoming';
            },
            emailModalTitle() {
                if (this.emailKind !== 'reminder') return this.withDocument(this.i18n.email_title);
                if (this.reminderScenario === 'upcoming') return this.withDocument(this.i18n.reminder_title_upcoming);
                return this.withDocument(this.i18n.reminder_title_overdue);
            },
            csrf() {
                return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
            },
            async request(url, options = {}) {
                const response = await fetch(url, {
                    ...options,
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf(), ...(options.headers ?? {}) },
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || data.success === false) {
                    const errors = Object.values(data.errors ?? {}).flat().filter(Boolean);
                    throw new Error(errors[0] ?? data.error ?? this.i18n.operation_failed);
                }
                return data;
            },
            notify(message, type = 'success') {
                window.clearTimeout(this.notice.timeout);
                this.notice = { show: true, message, type, timeout: window.setTimeout(() => { this.notice.show = false; }, 4500) };
            },
            startEmailFlow() {
                this.emailKind = 'notification';
                this.reminderScenario = null;
                if (this.canChooseEmailType()) {
                    this.emailTypeOpen = true;
                    return;
                }
                this.openEmail();
            },
            closeEmailType() { if (!this.busy) { this.emailTypeOpen = false; this.error = ''; } },
            confirmEmailType() {
                this.emailTypeOpen = false;
                if (this.emailKind === 'reminder') {
                    this.openReminder();
                    return;
                }
                this.openEmail();
            },
            async openEmail() {
                this.emailKind = 'notification';
                this.reminderScenario = null;
                this.emailOpen = true;
                this.emailLoading = true;
                try {
                    const data = await this.request(`${this.base}/${this.selectedDocument.id}/email-preview`);
                    const preview = data.preview ?? {};
                    this.email = { recipientEmail: preview.recipient_email ?? '', cc: preview.cc ?? '', bcc: preview.bcc ?? '', subject: preview.subject ?? '', body: preview.body ?? '', attachPdf: preview.attach_pdf ?? true };
                } catch (error) {
                    this.closeEmail();
                    this.notify(error.message, 'error');
                } finally {
                    this.emailLoading = false;
                }
            },
            async openReminder() {
                this.emailKind = 'reminder';
                this.reminderScenario = this.reminderScenarioForDocument();
                this.emailOpen = true;
                this.emailLoading = true;
                try {
                    const data = await this.request(`${this.base}/${this.selectedDocument.id}/payment-reminder-preview?scenario=${this.reminderScenario}`);
                    const preview = data.preview ?? {};
                    this.email = { recipientEmail: preview.recipient_email ?? '', cc: preview.cc ?? '', bcc: preview.bcc ?? '', subject: preview.subject ?? '', body: preview.body ?? '', attachPdf: preview.attach_pdf ?? true };
                } catch (error) {
                    this.closeEmail();
                    this.notify(error.message, 'error');
                } finally {
                    this.emailLoading = false;
                }
            },
            closeEmail() { if (!this.busy) { this.emailOpen = false; this.error = ''; this.emailKind = 'notification'; this.reminderScenario = null; } },
            async submitEmail() {
                this.busy = true;
                this.error = '';
                try {
                    const payload = { recipient_email: this.email.recipientEmail, cc: this.email.cc || null, bcc: this.email.bcc || null, subject: this.email.subject || null, body: this.email.body || null, attach_pdf: this.email.attachPdf };
                    const endpoint = this.emailKind === 'reminder'
                        ? `${this.base}/${this.selectedDocument.id}/send-payment-reminder`
                        : `${this.base}/${this.selectedDocument.id}/send-email`;
                    if (this.emailKind === 'reminder') payload.scenario = this.reminderScenario;
                    const data = await this.request(endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
                    this.emailOpen = false;
                    this.notify(data.message ?? (this.emailKind === 'reminder' ? this.i18n.reminder_queued : this.i18n.email_queued));
                } catch (error) { this.error = error.message; } finally { this.busy = false; }
            },
            openPayment() { this.paymentOpen = true; this.resetPaymentForm(); },
            closePayment() { if (!this.busy) { this.paymentOpen = false; this.error = ''; this.resetPaymentForm(); } },
            openConversion() { this.conversion = { mode: 'create', invoiceId: '', search: '' }; this.conversionOpen = true; },
            closeConversion() { if (!this.busy) { this.conversionOpen = false; this.conversion = { mode: 'create', invoiceId: '', search: '' }; } },
            eligibleLinkableInvoices() {
                const search = this.conversion.search.trim().toLowerCase().replace(',', '.');
                return (this.linkableInvoices ?? []).filter((invoice) => invoice.contactId === this.selectedDocument?.contactId && (!search || `${invoice.number ?? ''} ${(invoice.totalGross / 100).toFixed(2)} ${invoice.totalGross}`.toLowerCase().includes(search)));
            },
            paymentCopy() {
                const key = this.type === 'sales' ? 'receivable' : 'payable';
                const block = this.i18n.payment?.[key] ?? {};
                return {
                    action: block.action ?? '',
                    title: block.title ?? '',
                    newTitle: block.new_title ?? '',
                    editTitle: block.edit_title ?? '',
                    saveLabel: block.save_label ?? '',
                    updateLabel: block.update_label ?? '',
                    dateLabel: block.date_label ?? '',
                    referenceLabel: block.reference_label ?? '',
                    notesLabel: block.notes_label ?? '',
                    bankLabel: block.bank_label ?? '',
                    totalPaidLabel: block.total_paid_label ?? '',
                    remainingLabel: block.remaining_label ?? '',
                    listTitle: block.list_title ?? '',
                    emptyListLabel: block.empty_list_label ?? '',
                };
            },
            remainingBalance() { return Math.max(0, (this.selectedDocument?.netDue ?? 0) - (this.selectedDocument?.totalPaid ?? 0)); },
            setQuickPayment(fraction) { this.payment.amount = (Math.max(1, Math.round(this.remainingBalance() * fraction)) / 100).toFixed(2); },
            resetPaymentForm() { this.editingPaymentId = null; this.payment = { amount: '', paidAt: '', reference: '', notes: '', bankName: '' }; },
            editPayment(entry) { this.editingPaymentId = entry.id; this.payment = { amount: (entry.amount / 100).toFixed(2), paidAt: entry.paidAt ?? '', reference: entry.reference ?? '', notes: entry.notes ?? '', bankName: entry.bankName ?? '' }; },
            async savePayment() {
                const amount = Number.parseFloat(this.payment.amount);
                if (!Number.isFinite(amount) || amount <= 0) { this.error = this.i18n.invalid_amount; return; }
                this.busy = true; this.error = '';
                try {
                    const updating = Boolean(this.editingPaymentId);
                    const data = await this.request(`${this.base}/${this.selectedDocument.id}/payments${updating ? `/${this.editingPaymentId}` : ''}`, { method: updating ? 'PUT' : 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ amount, paid_at: this.payment.paidAt || null, reference: this.payment.reference || null, notes: this.payment.notes || null, bank_name: this.payment.bankName || null }) });
                    this.applyPaymentResponse(data);
                    const actionLabel = this.capitalize(this.paymentCopy().action);
                    const template = updating ? this.i18n.payment_updated : this.i18n.payment_registered;
                    this.notify(template.replace(':action', actionLabel));
                    this.resetPaymentForm();
                    this.paymentOpen = false;
                    await this.$wire.$refresh();
                } catch (error) { this.error = error.message; } finally { this.busy = false; }
            },
            deletePayment(entry) {
                this.$dispatch('confirm-dialog', {
                    message: this.i18n.delete_payment_confirm.replace(':action', this.paymentCopy().action),
                    callback: () => { void this.executeDeletePayment(entry); },
                });
            },
            async executeDeletePayment(entry) {
                this.busy = true; this.error = '';
                try {
                    const data = await this.request(`${this.base}/${this.selectedDocument.id}/payments/${entry.id}`, { method: 'DELETE' });
                    this.applyPaymentResponse(data);
                    if (this.editingPaymentId === entry.id) this.resetPaymentForm();
                    this.notify(this.i18n.payment_deleted.replace(':action', this.capitalize(this.paymentCopy().action)));
                } catch (error) { this.error = error.message; } finally { this.busy = false; }
            },
            applyPaymentResponse(data) {
                this.selectedDocument.totalPaid = data.total_paid;
                this.selectedDocument.paymentStatus = data.payment_status;
                this.selectedDocument.payments = (data.payments ?? []).map((entry) => ({ id: entry.id, amount: entry.amount, paidAt: entry.paid_at, reference: entry.reference, notes: entry.notes, bankName: entry.bank_name }));
            },
            openConfirm(action) {
                const sending = action === 'send-sdi';
                const deleting = action === 'delete';
                const reversing = action === 'reverse-self-invoice';
                const regenerating = action === 'validate-xml' && this.selectedDocument?.status === 'xml_validated';
                this.confirm = {
                    action,
                    title: sending
                        ? this.i18n.confirm_sdi_title
                        : (deleting
                            ? this.i18n.confirm_delete_proforma_title
                            : (reversing
                                ? this.i18n.confirm_reverse_title
                                : (regenerating ? this.i18n.confirm_regenerate_xml_title : this.i18n.confirm_validate_xml_title))),
                    submit: sending
                        ? this.i18n.submit_send_sdi
                        : (deleting
                            ? this.i18n.submit_delete_proforma
                            : (reversing
                                ? this.i18n.submit_reverse
                                : (regenerating ? this.i18n.submit_regenerate_xml : this.i18n.submit_validate_xml))),
                    danger: sending || deleting,
                    message: sending
                        ? this.withDocument(this.i18n.message_send_sdi)
                        : (deleting
                            ? this.withDocument(this.i18n.message_delete_proforma)
                            : (reversing
                                ? this.withDocument(this.i18n.message_reverse)
                                : (regenerating
                                    ? this.withDocument(this.i18n.message_regenerate_xml)
                                    : this.withDocument(this.i18n.message_validate_xml)))),
                };
                this.confirmOpen = true;
            },
            closeConfirm() { if (!this.busy) { this.confirmOpen = false; this.error = ''; } },
            async executeWorkflow() {
                this.busy = true; this.error = '';
                try {
                    const deleting = this.confirm.action === 'delete';
                    const reversing = this.confirm.action === 'reverse-self-invoice';
                    const endpoint = this.confirm.action === 'send-sdi' ? 'send-sdi' : 'validate-xml';
                    const data = deleting
                        ? await this.$wire.deleteProforma(this.selectedDocument.id).then((deleted) => {
                            if (!deleted) throw new Error(this.i18n.proforma_delete_blocked);
                            return { message: this.i18n.proforma_deleted };
                        })
                        : await this.request(`${this.base}/${this.selectedDocument.id}/${reversing ? 'reverse' : endpoint}`, { method: 'POST' });
                    if (!deleting && !reversing) {
                        this.selectedDocument.status = data.document.status;
                        this.selectedDocument.sdiEditable = data.document.is_sdi_editable;
                    }
                    this.confirmOpen = false;
                    this.notify(data.message);
                    if (reversing) {
                        window.Livewire.navigate(data.redirect_url);
                    } else {
                        await this.$wire.$refresh();
                    }
                } catch (error) { this.error = error.message; } finally { this.busy = false; }
            },
            money(value) { return new Intl.NumberFormat('it-IT', { style: 'currency', currency: 'EUR' }).format((value ?? 0) / 100); },
            formatDate(value) { return value ? new Intl.DateTimeFormat('it-IT').format(new Date(`${value}T00:00:00`)) : this.i18n.date_unset; },
            capitalize(value) { return value ? value.charAt(0).toUpperCase() + value.slice(1) : ''; },
        };
    };
</script>