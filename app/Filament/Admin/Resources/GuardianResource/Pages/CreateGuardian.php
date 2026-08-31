<?php

namespace App\Filament\Admin\Resources\GuardianResource\Pages;

use App\Filament\Admin\Resources\GuardianResource;
use App\Models\Guardian;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateGuardian extends CreateRecord
{
    protected static string $resource = GuardianResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password'] ?? 'password'),
            'is_active' => true,
        ]);

        if (Role::where('name', 'guardian')->exists()) {
            $user->assignRole('guardian');
        }

        unset($data['name'], $data['email'], $data['password']);

        $data['user_id'] = $user->getKey();

        return Guardian::create($data);
    }
}
