<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['company_id', 'name']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('employee_id')->constrained()->nullOnDelete();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('department')->constrained()->nullOnDelete();
        });

        DB::table('companies')->insert([
            ['name' => 'SEMEF', 'slug' => 'semef', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Indra Minsait', 'slug' => 'indra-minsait', 'active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $departments = DB::table('employees')
            ->whereNotNull('department')
            ->where('department', '<>', '')
            ->distinct()
            ->pluck('department');

        foreach ($departments as $name) {
            $departmentId = DB::table('departments')->insertGetId([
                'company_id' => null,
                'name' => trim($name),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('employees')
                ->where('department', $name)
                ->update(['department_id' => $departmentId]);
        }
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropColumn('company_id');
        });
        Schema::dropIfExists('departments');
        Schema::dropIfExists('companies');
    }
};
