<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Cria o usuário administrador a partir de ADMIN_EMAIL / ADMIN_PASSWORD (.env).
     * Sem essas variáveis, nenhum usuário é criado (não existe senha padrão).
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL/ADMIN_PASSWORD não definidos: administrador não criado.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            ['name' => 'Administrador', 'password' => Hash::make($password)],
        );
    }
}
