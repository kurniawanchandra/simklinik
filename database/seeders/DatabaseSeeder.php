<?php
namespace Database\Seeders;

use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ChartOfAccountSeeder::class,
            RolesAndPermissionsSeeder::class,
            ServiceUnitSeeder::class,
        ]);

        // Create default users
        $admin = User::firstOrCreate(
            ['email' => 'admin@simklinik.com'],
            [
                'name' => 'Administrator SIMKLINIK',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_approved' => true,
            ]
        );
        $admin->update(['is_approved' => true]);
        $admin->assignRole('super_admin');

        $kasir = User::firstOrCreate(
            ['email' => 'kasir@simklinik.com'],
            [
                'name' => 'Kasir Utama',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'is_approved' => true,
            ]
        );
        $kasir->update(['is_approved' => true]);
        $kasir->assignRole('cashier');

        // Create work shifts
        $shifts = [
            ['name'=>'Shift Pagi','start_time'=>'07:00','end_time'=>'14:00','is_night_shift'=>false,'night_shift_allowance'=>0],
            ['name'=>'Shift Siang','start_time'=>'14:00','end_time'=>'21:00','is_night_shift'=>false,'night_shift_allowance'=>0],
            ['name'=>'Shift Malam','start_time'=>'21:00','end_time'=>'07:00','is_night_shift'=>true,'night_shift_allowance'=>50000],
        ];
        foreach ($shifts as $shift) {
            WorkShift::firstOrCreate(['name' => $shift['name']], $shift);
        }
    }
}
