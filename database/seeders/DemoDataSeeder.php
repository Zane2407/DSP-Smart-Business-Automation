<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo accounts and sample records must never be seeded in production.');
        }

        foreach ([
            'sales@dsp.local' => ['DSP Sample Sales', 'Sales', 'Sales'],
            'accounting@dsp.local' => ['DSP Sample Accounting', 'Accounting', 'Accounting'],
            'manager@dsp.local' => ['DSP Sample Manager', 'Manager', 'Sales'],
            'admin@dsp.local' => ['DSP Sample Admin', 'Admin', 'Admin'],
            'it-admin@dsp.local' => ['DSP Sample IT Admin', 'IT Admin', 'IT'],
        ] as $email => [$name, $roleName, $department]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('password'),
                    'role_id' => Role::where('name', $roleName)->value('id'),
                    'department' => $department,
                ],
            );
        }

        $salesUser = User::where('email', 'sales@dsp.local')->firstOrFail();
        Customer::firstOrCreate(
            ['code' => 'CUS-DEMO-001'],
            ['name' => 'Sample Pharmacy', 'phone' => '0800000001', 'email' => 'pharmacy@example.test', 'salesperson_id' => $salesUser->id],
        );
        Product::firstOrCreate(
            ['sku' => 'DSP-DEMO-001'],
            ['name' => 'Sample Pharma Product', 'description' => 'Development sample product', 'unit_price' => '125.00', 'unit' => 'box', 'is_active' => true],
        );
        SystemSetting::firstOrCreate(['key' => 'company_name'], ['value' => 'Doctor Sarun Pharma']);
    }
}
