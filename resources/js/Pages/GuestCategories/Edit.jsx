import { Link, useForm } from '@inertiajs/react';
import AppLayout from '@/Layouts/AppLayout';

export default function Edit({ category }) {
  const form = useForm({ name: category.name || '', description: category.description || '', is_active: !!category.is_active, sort_order: category.sort_order ?? 0 });
  const submit = (e) => { e.preventDefault(); form.put(appUrl(`/guest-categories/${category.id}`)); };
  const field = 'w-full input-field';
  return (
    <AppLayout>
      <div className="max-w-2xl mx-auto space-y-6">
        <h1 className="text-2xl font-bold text-neutral-900 dark:text-white">Edit Guest Category</h1>
        <form onSubmit={submit} className="glass-card-premium p-6 space-y-4">
          <div>
            <label className="block text-sm font-medium mb-1.5">Name</label>
            <input type="text" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className={field} />
            {form.errors.name && <p className="mt-1 text-xs text-red-400">{form.errors.name}</p>}
          </div>
          <div>
            <label className="block text-sm font-medium mb-1.5">Description</label>
            <textarea value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} rows={3} className={field} />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <div>
              <label className="block text-sm font-medium mb-1.5">Order</label>
              <input type="number" value={form.data.sort_order} onChange={(e) => form.setData('sort_order', e.target.value)} className={field} min="0" />
            </div>
            <label className="flex items-center gap-2 pt-7 text-sm">
              <input type="checkbox" checked={!!form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} />
              Active
            </label>
          </div>
          <div className="flex justify-end gap-3">
            <Link href={appUrl('/guest-categories')} className="btn-secondary h-10 px-6 text-sm inline-flex items-center">Cancel</Link>
            <button type="submit" disabled={form.processing} className="btn-primary h-10 px-6 text-sm">Update</button>
          </div>
        </form>
      </div>
    </AppLayout>
  );
}
