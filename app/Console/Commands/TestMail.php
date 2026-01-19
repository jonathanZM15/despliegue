<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestMail extends Command
{
    protected $signature = 'mail:test {email}';
    protected $description = 'Enviar correo de prueba';

    public function handle()
    {
        $email = $this->argument('email');
        
        $this->info("Enviando correo de prueba a: {$email}");
        $this->info("Configuración actual:");
        $this->info("  MAIL_MAILER: " . config('mail.default'));
        $this->info("  MAIL_HOST: " . config('mail.mailers.smtp.host'));
        $this->info("  MAIL_PORT: " . config('mail.mailers.smtp.port'));
        $this->info("  MAIL_USERNAME: " . config('mail.mailers.smtp.username'));
        $this->info("  MAIL_ENCRYPTION: " . config('mail.mailers.smtp.encryption'));
        
        try {
            Mail::raw('Este es un correo de prueba desde TAMATS 🎉', function ($message) use ($email) {
                $message->to($email)
                    ->subject('🧪 Test de correo - TAMATS');
            });
            
            $this->info("✅ Correo enviado exitosamente!");
            return 0;
        } catch (\Exception $e) {
            $this->error("❌ Error: " . $e->getMessage());
            return 1;
        }
    }
}
