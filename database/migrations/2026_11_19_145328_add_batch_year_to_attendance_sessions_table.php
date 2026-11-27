
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $name): bool
    {
        $result = DB::selectOne(
            'SELECT COUNT(*) AS total
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
             AND table_name = ?
             AND index_name = ?',
            ['attendance_sessions', $name]
        );

        return (int) $result->total > 0;
    }

    public function up(): void
    {
        // The previous attempt may already have added this column.
        if (!Schema::hasColumn('attendance_sessions', 'batch_year')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unsignedSmallInteger('batch_year')
                    ->nullable()
                    ->after('class_id');
            });
        }

        // Recover historical batch information only when all recorded
        // students in a session have the same known enrollment year.
        $sessions = DB::table('attendance_records')
            ->join(
                'users',
                'attendance_records.student_id',
                '=',
                'users.id'
            )
            ->select('attendance_records.attendance_session_id')
            ->selectRaw('MIN(users.enrolled_year) AS batch_year')
            ->groupBy('attendance_records.attendance_session_id')
            ->havingRaw('COUNT(*) = COUNT(users.enrolled_year)')
            ->havingRaw('COUNT(DISTINCT users.enrolled_year) = 1')
            ->get();

        foreach ($sessions as $session) {
            DB::table('attendance_sessions')
                ->where('id', $session->attendance_session_id)
                ->whereNull('batch_year')
                ->update([
                    'batch_year' => $session->batch_year,
                ]);
        }

        // IMPORTANT:
        // Create the replacement index BEFORE dropping the old index.
        // This preserves the index needed by the class_id foreign key.
        $newUnique = 'attendance_session_class_subject_date_batch_unique';

        if (!$this->indexExists($newUnique)) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(
                    ['class_id', 'subject_id', 'attendance_date', 'batch_year'],
                    'attendance_session_class_subject_date_batch_unique'
                );
            });
        }

        // Now the replacement index supports the class_id foreign key.
        $oldUnique = 'attendance_session_class_subject_date_unique';

        if ($this->indexExists($oldUnique)) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropUnique(
                    'attendance_session_class_subject_date_unique'
                );
            });
        }

        $batchIndex = 'attendance_session_class_batch_index';

        if (!$this->indexExists($batchIndex)) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->index(
                    ['class_id', 'batch_year'],
                    'attendance_session_class_batch_index'
                );
            });
        }
    }

    public function down(): void
    {
        // Restore the original unique index before removing its replacement.
        if (!$this->indexExists(
            'attendance_session_class_subject_date_unique'
        )) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(
                    ['class_id', 'subject_id', 'attendance_date'],
                    'attendance_session_class_subject_date_unique'
                );
            });
        }

        if ($this->indexExists(
            'attendance_session_class_subject_date_batch_unique'
        )) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropUnique(
                    'attendance_session_class_subject_date_batch_unique'
                );
            });
        }

        if ($this->indexExists('attendance_session_class_batch_index')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropIndex('attendance_session_class_batch_index');
            });
        }

        if (Schema::hasColumn('attendance_sessions', 'batch_year')) {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropColumn('batch_year');
            });
        }
    }
};
