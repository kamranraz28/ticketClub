import { useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import EventForm from '@/Components/Events/EventForm';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

export default function Create({ venues, guestCategories }) {
  const form = useForm({
    title: '',
    description: '',
    venue_id: '',
    venue_name: '',
    venue_address: '',
    venue_lat: '',
    venue_lng: '',
    max_capacity: '',
    category_prices: [],
    start_date: '',
    end_date: '',
    registration_deadline: '',
    banner_image: null,
    ticket_template: null,
    qr_x: '',
    qr_y: '',
    qr_size: 40,
    status: 'draft',
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    form.post(appUrl('/events'));
  };

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb items={[{ label: 'Events', href: appUrl("/events") }, { label: 'Create' }]} className="mb-4" />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Create Event</h1>
          <p className="text-sm text-neutral-500 dark:text-dark-text-secondary mt-1">Set up a new event for your attendees</p>
        </motion.div>

        <form onSubmit={handleSubmit} encType="multipart/form-data">
          <EventForm form={form} venues={venues} guestCategories={guestCategories || []} />
        </form>
      </div>
    </AppLayout>
  );
}
