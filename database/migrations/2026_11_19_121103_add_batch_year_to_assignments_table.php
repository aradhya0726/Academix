
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('assignments', 'batch_year')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->unsignedSmallInteger('batch_year')
                    ->nullable()
                    ->after('class_id')
                    ->index();
            });
        }

        // Assign existing assignments to the latest enrolled batch
        // currently associated with their class.
        DB::statement("
            UPDATE assignments AS a
            SET a.batch_year = (
                SELECT MAX(u.enrolled_year)
                FROM users AS u
                WHERE u.role = 'student'
                  AND u.class_id = a.class_id
                  AND u.enrolled_year IS NOT NULL
            )
            WHERE a.batch_year IS NULL
        ");
    }

    public function down(): void
    {
        if (Schema::hasColumn('assignments', 'batch_year')) {
            Schema::table('assignments', function (Blueprint $table) {
                $table->dropIndex(['batch_year']);
                $table->dropColumn('batch_year');
            });
        }
    }
};
