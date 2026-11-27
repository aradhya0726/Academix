
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedSmallInteger('batch_year')->nullable()->after('class_id');
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->unsignedSmallInteger('batch_year')->nullable()->after('class_id');
        });

        // Preserve existing content and associate it with its creation year.
        DB::table('assignments')
            ->whereNull('batch_year')
            ->update(['batch_year' => DB::raw('YEAR(created_at)')]);

        DB::table('notices')
            ->where('audience', 'class')
            ->whereNull('batch_year')
            ->update(['batch_year' => DB::raw('YEAR(created_at)')]);
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('batch_year');
        });

        Schema::table('notices', function (Blueprint $table) {
            $table->dropColumn('batch_year');
        });
    }
};
