<?php

use App\Models\SystemConfig;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Point ticket delivery at SMS/REVE by default, while leaving an existing
     * admin choice intact. Credentials and the approved sender ID come from
     * .env or Admin → Settings → SMS.
     */
    public function up(): void
    {
        $driver = SystemConfig::where('key', 'sms.sms_driver')->value('value');

        if (! in_array($driver, ['revesms'], true)) {
            SystemConfig::setValue(
                'sms.sms_driver',
                'revesms',
                'string',
                'SMS service provider used when the delivery channel is SMS'
            );
        }

        if (! SystemConfig::where('key', 'general.ticket_delivery_channel')->exists()) {
            SystemConfig::setValue(
                'general.ticket_delivery_channel',
                config('event.ticket_delivery_channel', 'email'),
                'string',
                'Confirmed tickets are delivered only through the selected channel'
            );
        }
    }

    public function down(): void
    {
        // Data migration — the admin's saved channel is not reverted.
    }
};
