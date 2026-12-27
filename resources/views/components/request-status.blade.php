@use('App\Models\CustomerRequest')
@props(['status'])

<span @class([
    'inline-flex w-fit items-center gap-2 rounded-full px-3 py-1 text-[13px] font-semibold whitespace-nowrap',
    'bg-indigo-50 text-indigo-700 dark:bg-indigo-400/15 dark:text-indigo-300' => $status === 'nuova',
    'bg-amber-50 text-amber-900 dark:bg-amber-400/15 dark:text-amber-300' => $status === 'in_lavorazione',
    'bg-emerald-50 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-300' => $status === 'chiusa',
])>
    <span aria-hidden="true" class="size-1.5 rounded-full bg-current"></span>
    {{ CustomerRequest::STATUSES[$status] }}
</span>
