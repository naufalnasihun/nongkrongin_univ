<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Kasir;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // =========================
        // ADMIN
        // =========================
        $adminUser = User::updateOrCreate(
            ['email' => 'admin@nongkrongin.test'],
            [
                'name' => 'Admin Nongkrongin Univ',
                'password' => 'password',
            ]
        );

        Admin::updateOrCreate(
            ['user_id' => $adminUser->id],
            [
                'id_admin' => 'ADM001',
                'nama' => 'Admin Nongkrongin Univ',
            ]
        );

        // =========================
        // KASIR
        // =========================
        $kasirUser = User::updateOrCreate(
            ['email' => 'kasir@nongkrongin.test'],
            [
                'name' => 'Kasir Nongkrongin Univ',
                'password' => 'password',
            ]
        );

        Kasir::updateOrCreate(
            ['user_id' => $kasirUser->id],
            [
                'id_kasir' => 'KSR001',
                'nama' => 'Kasir Nongkrongin Univ',
            ]
        );

        // =========================
        // CUSTOMER
        // =========================
        $customerUser = User::updateOrCreate(
            ['email' => 'customer@nongkrongin.test'],
            [
                'name' => 'Customer Nongkrongin Univ',
                'password' => 'password',
            ]
        );

        Customer::updateOrCreate(
            ['user_id' => $customerUser->id],
            [
                'nama' => 'Customer Nongkrongin Univ',
                'nim' => '20260001',
                'kelas' => 'TI-A',
            ]
        );
    }
}
