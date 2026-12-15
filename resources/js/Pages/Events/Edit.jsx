import { useForm } from '@inertiajs/react';
import { motion } from 'framer-motion';
import AppLayout from '@/Layouts/AppLayout';
import EventForm from '@/Components/Events/EventForm';
import PageBreadcrumb from '@/Components/UI/PageBreadcrumb';

export default function Edit({ event, guestCategories }) {
  const form = useForm({
    title: event.title,
    description: event.description || '',
    event_type: event.event_type || 'live',
    venue_name: event.venue_name || '',
    venue_address: event.venue_address || '',
    venue_lat: event.venue_lat || '',
    venue_lng: event.venue_lng || '',
    max_capacity: event.max_capacity || '',
    category_prices: (event.category_prices || [])
      .filter((r) => (guestCategories || []).some((c) => Number(c.id) === Number(r.guest_category_id)))
      .map((r) => ({
        guest_category_id: r.guest_category_id,
        price: r.price ?? '',
        capacity: r.capacity ?? '',
        benefits: r.benefits ?? {
          gift_pack: false,
          tshirt: false,
          meals: false,
          vip_dinner: false,
          note: '',
        },
      })),
    start_date: event.start_date ? event.start_date.slice(0, 16) : '',
    end_date: event.end_date ? event.end_date.slice(0, 16) : '',
    registration_deadline: event.registration_deadline ? event.registration_deadline.slice(0, 16) : '',
    banner_image: null,
    status: event.status,
  });

  const handleSubmit = (e) => {
    e.preventDefault();
    form.patch(appUrl(`/events/${event.uuid}`));
  };

  return (
    <AppLayout>
      <div className="space-y-8">
        <motion.div initial={{ opacity: 0, y: -20 }} animate={{ opacity: 1, y: 0 }}>
          <PageBreadcrumb
            items={[
              { label: 'Events', href: appUrl('/events') },
              { label: event.title, href: appUrl(`/events/${event.uuid}`) },
              { label: 'Edit' },
            ]}
            className="mb-4"
          />
          <h1 className="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-white">Edit Event</h1>
          <p className="mt-1 break-words text-sm text-neutral-500 dark:text-dark-text-secondary">{event.title}</p>
        </motion.div>

        <form onSubmit={handleSubmit} encType="multipart/form-data">
          <EventForm form={form} event={event} guestCategories={guestCategories || []} isEdit />
        </form>
      </div>
    </AppLayout>
  );
}
