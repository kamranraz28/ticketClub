<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Event, Customer, Ticket, User, Venue, Voucher, Role, Permission, CheckIn};

function p($label, $val) { echo $label . ': ' . ($val ?? 'none') . PHP_EOL; }

$e = Event::first();
p('EVENT', $e?->uuid);
p('EVENT_TITLE', $e?->title);

p('CUSTOMER', Customer::first()?->uuid);
p('TICKET', Ticket::first()?->uuid);
p('CHECKIN_TICKET', CheckIn::first()?->ticket_id);
p('USER', User::where('email', 'admin@synergyinterface.com')->first()?->uuid);
p('ROLE', Role::first()?->id);
p('PERM', Permission::first()?->id);
p('VENUE', Venue::first()?->id);
p('VOUCHER', Voucher::first()?->id);
p('SCANNER', \DB::table('scanners')->value('id'));
p('SESSIONS', EventSessionCount());
function EventSessionCount() { return \DB::table('event_sessions')->count(); }
