<?php

namespace App\Listeners;

use App\Actions\RecordUserLogin;
use Illuminate\Auth\Events\Login;

// la aplicación utiliza este listener para encargarse de ello de forma transparente y centralizada cada vez que cualquier usuario inicia sesión en el sistema.
class RecordUserLoginListener
{
    public function __construct(
        private readonly RecordUserLogin $recordUserLogin,
    ) {
    }
    
    // registra el inicio de sesión del usuario.
    public function handle(Login $event): void
    {
        $this->recordUserLogin->execute(
            $event->user,
        );
    }
}