
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('notices', 'batch_year')) {
            Schema::table('notices', function (Blueprint $table) {
                $table->unsignedSmallInteger('batch_year')
                    ->nullable()
                    ->after('class_id')
                    ->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('notices', 'batch_year')) {
            Schema::table('notices', function (Blueprint $table) {
                $table->dropIndex(['batch_year']);
                $table->dropColumn('batch_year');
            });
        }
    }
};
