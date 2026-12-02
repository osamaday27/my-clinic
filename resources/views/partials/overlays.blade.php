{{-- Toast stack: Livewire $this->dispatch('toast', message: '...', type: 'success|error|info') --}}
<div class="toasts" x-data="toasts()" @toast.window="push($event.detail)" aria-live="polite"
     @if (session('toast')) x-init="push({ message: @js(session('toast')), type: 'success' })" @endif>
    <template x-for="t in list" :key="t.id">
        <div class="toast" role="status">
            <span x-show="t.type === 'success'" class="text-emerald-600 dark:text-emerald-400">{!! \App\Support\Icons::svg('check-circle') !!}</span>
            <span x-show="t.type === 'error'" class="text-rose-600 dark:text-rose-400">{!! \App\Support\Icons::svg('alert-circle') !!}</span>
            <span x-show="t.type === 'info'" class="text-sky-600 dark:text-sky-400">{!! \App\Support\Icons::svg('info') !!}</span>
            <span class="grow" x-text="t.m"></span>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="remove(t.id)" aria-label="{{ __('clinic.ui.close') }}">{!! \App\Support\Icons::svg('x', 'size-4') !!}</button>
        </div>
    </template>
</div>

{{-- Global confirmation modal (replaces browser-native dialogs). Triggered by confirmThen. --}}
<div x-data="confirmDialog()" x-on:dd-confirm.window="show($event.detail)" @keydown.escape.window="open && cancel()" x-cloak>
    <template x-if="open">
        <div>
            <div class="scrim" @click="cancel()"></div>
            <div class="modal" role="alertdialog" aria-modal="true" aria-labelledby="dd-confirm-t">
                <div class="modal__box w-[min(440px,100%)] p-6">
                    <div class="flex items-start gap-4">
                        <span class="grid size-11 shrink-0 place-items-center rounded-lg"
                              :class="tone === 'danger' ? 'bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-300' : 'bg-primary-50 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300'">
                            <span x-show="tone === 'danger'">{!! \App\Support\Icons::svg('alert', 'size-6') !!}</span>
                            <span x-show="tone !== 'danger'">{!! \App\Support\Icons::svg('info', 'size-6') !!}</span>
                        </span>
                        <div class="min-w-0">
                            <h2 id="dd-confirm-t" class="text-base font-semibold text-slate-900 dark:text-white" x-text="title || @js(__('clinic.ui.confirm_title'))"></h2>
                            <p class="mt-1 text-slate-600 dark:text-slate-300" x-text="text"></p>
                        </div>
                    </div>
                    <div class="mt-6 flex justify-end gap-2">
                        <button type="button" class="btn" @click="cancel()" x-text="no === 'Cancel' ? @js(__('clinic.ui.no')) : no"></button>
                        <button type="button" x-ref="yes" class="btn" :class="tone === 'danger' ? 'btn--danger-solid' : 'btn--primary'" @click="accept()" x-text="yes === 'OK' ? @js(__('clinic.ui.yes')) : yes"></button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
