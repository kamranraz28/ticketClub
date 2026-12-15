import { useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import CustomerForm from '@/Components/Customers/CustomerForm';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

export default function Create({ nationalities }) {
  const form = useForm({
    first_name: '', last_name: '', email: '', phone: '',
    date_of_birth: '', nationality: '', document_type: '', document_number: '',
  });
  const handleSubmit = (e) => { e.preventDefault(); form.post(appUrl('/customers')); };

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb items={[{ label: 'Customers', href: appUrl("/customers") }, { label: 'Create' }]} className="mb-4" />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Add Customer</h1>
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Register a new customer profile</p>
        </motion.div>

        <form onSubmit={handleSubmit}>
          <CustomerForm form={form} nationalities={nationalities ?? []} />
        </form>
      </div>
    </AppLayout>
  );
}
