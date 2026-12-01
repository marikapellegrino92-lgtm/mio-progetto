<?php

return [

    /*
    | Orario di apertura del salone (ore intere, formato 24h).
    | Usato dall'agenda e dalle prenotazioni online.
    */
    'opening_hour' => 9,
    'closing_hour' => 19,

    /*
    | Giorni in cui si può prenotare online (1 = lunedì … 7 = domenica).
    */
    'open_days' => [1, 2, 3, 4, 5, 6],

    /*
    | Ogni quanti minuti proporre un orario nelle prenotazioni online.
    */
    'booking_slot_minutes' => 30,

    /*
    | Fino a quanti giorni in anticipo si può prenotare online.
    */
    'booking_days_ahead' => 60,

    /*
    | Indirizzo a cui arriva l'avviso di ogni nuova prenotazione online.
    | Si imposta in .env con SALON_NOTIFICATION_EMAIL. Se è vuoto, nessuna email.
    */
    'notification_email' => env('SALON_NOTIFICATION_EMAIL'),

];
