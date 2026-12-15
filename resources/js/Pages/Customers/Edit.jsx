import { useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import CustomerForm from '@/Components/Customers/CustomerForm';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

export default function Edit({ customer, nationalities }) {
  const form = useForm({
    first_name: customer.first_name, last_name: customer.last_name,
    email: customer.email, phone: customer.phone,
    date_of_birth: customer.date_of_birth ? customer.date_of_birth.slice(0, 10) : '',
    nationality: customer.nationality || '', document_type: customer.document_type || '',
    document_number: customer.document_number || '',
  });
  // A real PATCH, not POST + _method: the resource route only accepts
  // PUT/PATCH, and Laravel's method spoofing does not read a JSON body.
  const handleSubmit = (e) => { e.preventDefault(); form.patch(appUrl(`/customers/${customer.uuid}`)); };

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb
                items={[
                    { label: 'Customers', href: appUrl("/customers") },
                    { label: `${customer.first_name} ${customer.last_name}`, href: appUrl(`/customers/${customer.uuid}`) },
                    { label: 'Edit' },
                ]}
                className="mb-4"
            />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Edit Customer</h1>
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">{customer.first_name} {customer.last_name}</p>
        </motion.div>

        <form onSubmit={handleSubmit}>
          <CustomerForm form={form} customer={customer} nationalities={nationalities ?? []} />
        </form>
      </div>
    </AppLayout>
  );
}
