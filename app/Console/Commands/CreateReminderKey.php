<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CreateReminderKey extends Command
{
    protected $signature = 'reminders:key';

    protected $description = 'Buat VAPID_PRIVATE_KEY untuk pengingat harian';

    public function handle(): int
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);

        if ($key === false || ! openssl_pkey_export($key, $pem)) {
            $this->error('OpenSSL gagal membuat kunci. Di Windows, arahkan OPENSSL_CONF ke file openssl.cnf.');

            return self::FAILURE;
        }

        $this->line('Salin baris ini ke .env:');
        $this->line('VAPID_PRIVATE_KEY='.preg_replace('/-----[^-]+-----|\s/', '', $pem));

        return self::SUCCESS;
    }
}
