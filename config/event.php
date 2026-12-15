<?php

return [

    /*
    |--------------------------------------------------------------------------
    | T-shirt size capture
    |--------------------------------------------------------------------------
    |
    | Attendees may choose a t-shirt size while registering, but only until the
    | deadline below (inclusive). After that day the field is disabled on every
    | registration form and any value posted afterwards is ignored server-side.
    | The deadline is evaluated in the application timezone.
    |
    */

    'tshirt_sizes' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],

    /*
    |--------------------------------------------------------------------------
    | Unpaid checkout hold
    |--------------------------------------------------------------------------
    |
    | A paid registration creates a hidden reservation row so the gateway
    | callback can find the booking and seats stay locked during checkout.
    | It is not a ticket: cancel/failure deletes it immediately, and an
    | abandoned checkout is pruned after this many minutes. Tune with
    | PAYMENT_HOLD_MINUTES if the gateway needs longer.
    |
    */

    'payment_hold_minutes' => (int) env('PAYMENT_HOLD_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Minimum payable amount
    |--------------------------------------------------------------------------
    |
    | The gateway cannot collect below this amount (SSLCommerz: 10 BDT). A
    | discounted total below it is rounded to zero, so a deep voucher turns
    | the pass free instead of failing at the gateway.
    |
    */

    'payment_minimum_amount' => (float) env('PAYMENT_MINIMUM_AMOUNT', 10),

    /*
    |--------------------------------------------------------------------------
    | Ticket artwork
    |--------------------------------------------------------------------------
    |
    | Path (relative to public/) of the JPG/PNG ticket design that customer
    | details and the QR are printed onto. The layout is measured to the
    | 900x1600 BCS ICT Fest artwork; swap the file only with the same layout.
    |
    */

    'ticket_artwork' => env('TICKET_ARTWORK', 'ticket-new.jpeg'),

    /*
    |--------------------------------------------------------------------------
    | Ticket delivery channel
    |--------------------------------------------------------------------------
    |
    | "email" or "sms". The super admin can override this from Settings →
    | General; this env value is the initial default before anything is saved.
    |
    */

    'ticket_delivery_channel' => env('TICKET_DELIVERY_CHANNEL', 'email'),

];
