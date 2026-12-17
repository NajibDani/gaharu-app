<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $role = Role::updateOrCreate(['nama' => 'programmer']);

        User::updateOrCreate(
            ['username' => 'programmer'],
            [
                'nama'      => 'Programmer',
                'password'  => Hash::make('Bianglala'),
                'role_id'   => $role->id,
                'gudang_id' => null,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        User::where('username', 'programmer')->delete();
        Role::where('nama', 'programmer')->delete();
    }
};
