import { useEffect } from 'react';
import { useForm } from '@inertiajs/react';
import Modal from '@/Components/UI/Modal';
import { categoryStyle } from '@/Components/Schedule/programStyles';

const ACCESS_HELP = {
    open: 'Anyone can book this. Sold on the public site with no restriction.',
    limited: 'Bookable, but the seat limit is what actually stops people.',
    invite_only: 'Shown on the programme, never sold online — admins add the guest.',
    closed: 'Kept on the venue and schedule maps as part of the plan, but never sold.',
};

const labelClass = 'block text-sm font-medium text-neutral-700 dark:text-dark-text mb-1.5';
const fieldClass = 'w-full input-field';
const errorClass = 'border-red-500/50 bg-red-500/5';
const helpClass = 'mt-1 text-xs text-neutral-500 dark:text-dark-text-secondary';

/**
 * Create or edit one programme module.
 *
 * Capacity and access are the module's *defaults*: every room inside it
 * that has not been given its own value follows them. Modules carry no
 * price — the ticket price comes from the guest category — but they can be
 * restricted to specific guest categories below.
 */
export default function ModuleFormModal({
    open,
    onClose,
    event,
    module,
    categories = [],
    accessLevels = {},
    guestCategories = [],
}) {
    const editing = Boolean(module?.id);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: module?.name ?? '',
        code: module?.code ?? '',
        category: module?.category ?? 'presentation',
        access: module?.access ?? 'open',
        capacity: module?.capacity ?? '',
        guest_category_ids: module?.guest_category_ids ?? [],
        summary: module?.summary ?? '',
        description: module?.description ?? '',
        slug: module?.slug ?? '',
        sort_order: module?.sort_order ?? '',
    });

    useEffect(() => {
        if (!open) return;

        reset({
            name: module?.name ?? '',
            code: module?.code ?? '',
            category: module?.category ?? 'presentation',
            access: module?.access ?? 'open',
            capacity: module?.capacity ?? '',
            guest_category_ids: module?.guest_category_ids ?? [],
            summary: module?.summary ?? '',
            description: module?.description ?? '',
            slug: module?.slug ?? '',
            sort_order: module?.sort_order ?? '',
        });
    }, [open, module, reset]);

    const toggleGuestCategory = (id) => {
        const ids = data.guest_category_ids ?? [];
        setData('guest_category_ids', ids.includes(id) ? ids.filter((v) => v !== id) : [...ids, id]);
    };

    const submit = (e) => {
        e.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onClose?.();
            },
        };

        if (editing) {
            put(appUrl(`/events/${event.uuid}/modules/${module.id}`), options);
        } else {
            post(appUrl(`/events/${event.uuid}/modules`), options);
        }
    };

    return (
        <Modal
            open={open}
            onClose={onClose}
            size="2xl"
            title={editing ? `Edit ${module.name}` : 'New module'}
        >
            <form onSubmit={submit} className="space-y-5">
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div className="sm:col-span-2">
                        <label className={labelClass}>Module name</label>
                        <input
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            className={`${fieldClass} ${errors.name ? errorClass : ''}`}
                            placeholder="Technical Sessions"
                            autoFocus
                        />
                        {errors.name && <p className="mt-1 text-xs text-red-400">{errors.name}</p>}
                    </div>

                    <div>
                        <label className={labelClass}>Code</label>
                        <input
                            type="text"
                            value={data.code}
                            onChange={(e) => setData('code', e.target.value)}
                            className={`${fieldClass} ${errors.code ? errorClass : ''}`}
                            placeholder="T"
                            maxLength={10}
                        />
                        {errors.code && <p className="mt-1 text-xs text-red-400">{errors.code}</p>}
                        <p className={helpClass}>Shown as &ldquo;Module T&rdquo; on cards.</p>
                    </div>
                </div>

                <div>
                    <label className={labelClass}>Category</label>
                    <div className="flex flex-wrap gap-2">
                        {categories.map((category) => {
                            const s = categoryStyle(category);
                            const selected = data.category === category;

                            return (
                                <button
                                    key={category}
                                    type="button"
                                    onClick={() => setData('category', category)}
                                    className={`inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition-all ${
                                        selected
                                            ? s.chip + ' ring-1 ring-current/20'
                                            : 'border-neutral-200 text-neutral-500 dark:border-white/10 dark:text-dark-text-secondary hover:border-neutral-300 dark:hover:border-white/20'
                                    }`}
                                >
                                    <span className={`h-1.5 w-1.5 rounded-full ${s.dot}`} />
                                    {s.label}
                                </button>
                            );
                        })}
                    </div>
                    {errors.category && <p className="mt-1 text-xs text-red-400">{errors.category}</p>}
                </div>

                <div className="rounded-2xl border border-neutral-200/70 dark:border-white/[0.06] bg-neutral-50/60 dark:bg-white/[0.02] p-4 space-y-4">
                    <p className="text-xs font-semibold uppercase tracking-wider text-neutral-500 dark:text-dark-text-secondary">
                        Who can book this module
                    </p>

                    {guestCategories.length === 0 ? (
                        <p className="text-xs text-amber-600 dark:text-amber-400">
                            No priced categories on this event yet — set them on the event first, or leave this open to everyone.
                        </p>
                    ) : (
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            {guestCategories.map((c) => {
                                const checked = (data.guest_category_ids ?? []).includes(c.id);
                                return (
                                    <label
                                        key={c.id}
                                        className={`flex items-center gap-2.5 rounded-xl border p-3 cursor-pointer transition-all ${
                                            checked
                                                ? 'border-primary-500/40 bg-primary-500/[0.07]'
                                                : 'border-neutral-200 dark:border-white/[0.07] hover:border-neutral-300 dark:hover:border-white/15'
                                        }`}
                                    >
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={() => toggleGuestCategory(c.id)}
                                            className="w-4 h-4 text-primary-500 bg-transparent border-neutral-300 dark:border-white/20 focus:ring-primary-500/40"
                                        />
                                        <span className="block text-sm font-medium text-neutral-700 dark:text-dark-text">{c.name}</span>
                                    </label>
                                );
                            })}
                        </div>
                    )}
                    <p className={helpClass}>
                        Tick categories to restrict this module to them. Leave all unticked and everyone can book it.
                    </p>
                    {errors.guest_category_ids && <p className="mt-1 text-xs text-red-400">{errors.guest_category_ids}</p>}

                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label className={labelClass}>Seat limit</label>
                            <input
                                type="number"
                                min="1"
                                value={data.capacity}
                                onChange={(e) => setData('capacity', e.target.value)}
                                className={`${fieldClass} ${errors.capacity ? errorClass : ''}`}
                                placeholder="Blank for no limit"
                            />
                            {errors.capacity && <p className="mt-1 text-xs text-red-400">{errors.capacity}</p>}
                            <p className={helpClass}>
                                Blank means no cap — an expo floor with no published seat number.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label className={labelClass}>Access</label>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            {Object.entries(accessLevels).map(([value, label]) => (
                                <label
                                    key={value}
                                    className={`flex items-start gap-2.5 rounded-xl border p-3 cursor-pointer transition-all ${
                                        data.access === value
                                            ? 'border-primary-500/40 bg-primary-500/[0.07]'
                                            : 'border-neutral-200 dark:border-white/[0.07] hover:border-neutral-300 dark:hover:border-white/15'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="module_access"
                                        value={value}
                                        checked={data.access === value}
                                        onChange={() => setData('access', value)}
                                        className="mt-0.5 w-4 h-4 text-primary-500 bg-transparent border-neutral-300 dark:border-white/20 focus:ring-primary-500/40"
                                    />
                                    <span>
                                        <span className="block text-sm font-medium text-neutral-700 dark:text-dark-text">{label}</span>
                                        <span className="block text-xs text-neutral-500 dark:text-dark-text-secondary">
                                            {ACCESS_HELP[value]}
                                        </span>
                                    </span>
                                </label>
                            ))}
                        </div>
                        {errors.access && <p className="mt-1 text-xs text-red-400">{errors.access}</p>}
                    </div>
                </div>

                <div>
                    <label className={labelClass}>Summary</label>
                    <textarea
                        rows={2}
                        value={data.summary}
                        onChange={(e) => setData('summary', e.target.value)}
                        className={`${fieldClass} resize-none ${errors.summary ? errorClass : ''}`}
                        placeholder="One line shown on the module card."
                    />
                    {errors.summary && <p className="mt-1 text-xs text-red-400">{errors.summary}</p>}
                </div>

                <details className="group">
                    <summary className="cursor-pointer text-sm font-medium text-neutral-600 dark:text-dark-text-secondary hover:text-primary-500 transition-colors select-none">
                        Advanced — description, URL, order
                    </summary>

                    <div className="mt-4 space-y-4">
                        <div>
                            <label className={labelClass}>Description</label>
                            <textarea
                                rows={4}
                                value={data.description}
                                onChange={(e) => setData('description', e.target.value)}
                                className={`${fieldClass} resize-none ${errors.description ? errorClass : ''}`}
                            />
                            {errors.description && <p className="mt-1 text-xs text-red-400">{errors.description}</p>}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label className={labelClass}>URL slug</label>
                                <input
                                    type="text"
                                    value={data.slug}
                                    onChange={(e) => setData('slug', e.target.value)}
                                    className={`${fieldClass} ${errors.slug ? errorClass : ''}`}
                                    placeholder="Leave blank to generate"
                                />
                                {errors.slug && <p className="mt-1 text-xs text-red-400">{errors.slug}</p>}
                                <p className={helpClass}>Public page: /modules/&lt;slug&gt;</p>
                            </div>

                            <div>
                                <label className={labelClass}>Order</label>
                                <input
                                    type="number"
                                    min="0"
                                    value={data.sort_order}
                                    onChange={(e) => setData('sort_order', e.target.value)}
                                    className={`${fieldClass} ${errors.sort_order ? errorClass : ''}`}
                                    placeholder="Last"
                                />
                                {errors.sort_order && <p className="mt-1 text-xs text-red-400">{errors.sort_order}</p>}
                            </div>
                        </div>
                    </div>
                </details>

                {editing && (
                    <p className="text-xs text-neutral-500 dark:text-dark-text-secondary">
                        {module.session_count ?? 0} room(s) currently use this module. Changing a default
                        updates every room that has not set its own value.
                    </p>
                )}

                <div className="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onClick={onClose} className="btn-secondary h-10 px-5 text-sm">
                        Cancel
                    </button>
                    <button type="submit" disabled={processing} className="btn-primary h-10 px-5 text-sm">
                        {processing ? 'Saving…' : editing ? 'Save module' : 'Add module'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
