import { Link, router } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import Pagination from '@/Components/UI/Pagination';
import { useState } from 'react';

export default function Index({ categories, filters, stats }) {
  const [search, setSearch] = useState(filters?.search || '');
  const applyFilters = (params) => {
    router.get('/guest-categories', { ...filters, search, ...params }, { preserveState: true, preserveScroll: true });
  };
  const remove = (id, name) => {
    if (confirm(`Delete guest category "${name}"?`)) router.delete(`/guest-categories/${id}`, { preserveScroll: true });
  };
  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }} className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Ticket Categories</h1>
            <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Global category catalog — each event sets its own price, capacity and benefits per category</p>
          </div>
          <Link href="/guest-categories/create" className="btn-primary h-10 px-5 text-sm inline-flex items-center justify-center gap-2">
            New Category
          </Link>
        </motion.div>
        <div className="grid grid-cols-2 gap-4">
          {[ { label: 'Total', value: stats?.total || 0 }, { label: 'Active', value: stats?.active || 0 } ].map((s) => (
            <div key={s.label} className="glass-card p-4">
              <p className="text-xs uppercase tracking-wider text-neutral-500">{s.label}</p>
              <p className="text-2xl font-bold mt-1">{s.value}</p>
            </div>
          ))}
        </div>
        <div className="glass-card p-4 flex gap-2">
          <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === 'Enter' && applyFilters({ page: 1 })} placeholder="Search categories..." className="input-field flex-1" />
          <button onClick={() => applyFilters({ page: 1 })} className="btn-primary h-10 px-5 text-sm">Search</button>
        </div>
        <div className="glass-card overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-left text-xs uppercase tracking-wider text-neutral-500 border-b border-neutral-100 dark:border-white/[0.04]">
                  <th className="px-5 py-3">Name</th>
                  <th className="px-5 py-3">Status</th>
                  <th className="px-5 py-3">Order</th>
                  <th className="px-5 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                {categories?.data?.length > 0 ? categories.data.map((c) => (
                  <tr key={c.id} className="border-b border-neutral-100/60 dark:border-white/[0.03] last:border-0">
                    <td className="px-5 py-3">
                      <span className="font-semibold text-neutral-900 dark:text-white">{c.name}</span>
                      {c.description && <p className="text-xs text-neutral-500 truncate max-w-[260px]">{c.description}</p>}
                    </td>
                    <td className="px-5 py-3">{c.is_active ? <span className="text-xs px-2 py-0.5 rounded-full border bg-green-500/10 text-green-400 border-green-500/20">Active</span> : <span className="text-xs px-2 py-0.5 rounded-full border bg-neutral-500/10 text-neutral-400 border-neutral-500/20">Inactive</span>}</td>
                    <td className="px-5 py-3">{c.sort_order}</td>
                    <td className="px-5 py-3">
                      <div className="flex items-center justify-end gap-2">
                        <Link href={`/guest-categories/${c.id}/edit`} className="text-xs font-medium text-primary-400">Edit</Link>
                        <button onClick={() => remove(c.id, c.name)} className="text-xs font-medium text-red-400">Delete</button>
                      </div>
                    </td>
                  </tr>
                )) : (
                  <tr><td colSpan={4} className="px-5 py-16 text-center text-neutral-500">No categories yet.</td></tr>
                )}
              </tbody>
            </table>
          </div>
        </div>
        <Pagination meta={categories} onPage={(page) => applyFilters({ page })} className="pb-4" />
      </div>
    </AppLayout>
  );
}
