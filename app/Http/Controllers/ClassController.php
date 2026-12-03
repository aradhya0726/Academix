<?php

namespace App\Http\Controllers;

use App\Models\ClassModel;
use App\Models\Faculty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClassController extends Controller
{
   public function list(Request $request)
{
    $classes = ClassModel::with('faculty')
        ->when($request->filled('search'), function ($q) use ($request) {
            $search = $request->search;

            $q->where(function ($q) use ($search) {
                $q->whereHas('faculty', fn ($f) => $f->where('name', 'like', "%{$search}%"))
                    ->orWhere('semester', 'like', "%{$search}%")
                    ->orWhere('created_by', 'like', "%{$search}%");
            });
        })
        ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
        ->join('faculty', 'class.faculty_id', '=', 'faculty.id')
        ->orderBy('faculty.name', 'asc')
        ->orderBy('class.semester', 'asc')
        ->select('class.*')
        ->paginate(10)
        ->withQueryString();

    return view('admin.class.list', compact('classes'));
}

    public function add()
    {
        $faculties = Faculty::where('status', 0)->orderBy('name')->get();
        $semesters = ClassModel::SEMESTERS;

        return view('admin.class.add', compact('faculties', 'semesters'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'faculty_id' => 'required|exists:faculty,id',
            'semester_from' => 'required|integer|in:' . implode(',', ClassModel::SEMESTERS),
            'semester_to' => 'required|integer|in:' . implode(',', ClassModel::SEMESTERS),
            'status' => 'required|in:0,1',
        ], [
            'semester_from.required' => 'Please select the starting semester.',
            'semester_to.required' => 'Please select the ending semester.',
        ]);

        if ($data['semester_from'] > $data['semester_to']) {
            return back()
                ->withInput()
                ->withErrors([
                    'semester_to' => 'Ending semester must be greater than or equal to starting semester.',
                ]);
        }

        $createdBy = Auth::user()->name;
        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $data,
            $createdBy,
            &$createdCount,
            &$skippedCount
        ) {
            for (
                $semester = $data['semester_from'];
                $semester <= $data['semester_to'];
                $semester++
            ) {
                $alreadyExists = ClassModel::where('faculty_id', $data['faculty_id'])
                    ->where('semester', $semester)
                    ->exists();

                if ($alreadyExists) {
                    $skippedCount++;
                    continue;
                }

                ClassModel::create([
                    'faculty_id' => $data['faculty_id'],
                    'semester' => $semester,
                    'status' => $data['status'],
                    'created_by' => $createdBy,
                ]);

                $createdCount++;
            }
        });

        if ($createdCount === 0) {
            return redirect()
                ->route('class.list')
                ->with('warning', 'No classes were created. All selected semesters already exist for this faculty.');
        }

        $message = $createdCount . ' class(es) created successfully.';

        if ($skippedCount > 0) {
            $message .= ' ' . $skippedCount . ' existing class(es) were skipped to prevent duplicates.';
        }

        return redirect()->route('class.list')->with('success', $message);
    }

    public function edit($id)
    {
        $class = ClassModel::findOrFail($id);

        $faculties = Faculty::where('status', 0)
            ->orWhere('id', $class->faculty_id)
            ->orderBy('name')
            ->get();

        $semesters = ClassModel::SEMESTERS;

        return view('admin.class.edit', compact('class', 'faculties', 'semesters'));
    }

    public function update(Request $request, $id)
    {
        $class = ClassModel::findOrFail($id);

        $data = $request->validate([
            'faculty_id' => 'required|exists:faculty,id',
            'semester' => 'required|integer|in:' . implode(',', ClassModel::SEMESTERS),
            'status' => 'required|in:0,1',
        ]);

        $duplicate = ClassModel::where('faculty_id', $data['faculty_id'])
            ->where('semester', $data['semester'])
            ->where('id', '!=', $class->id)
            ->exists();

        if ($duplicate) {
            return back()
                ->withInput()
                ->withErrors([
                    'semester' => 'A class for this faculty and semester already exists.',
                ]);
        }

        $class->update($data);

        return redirect()->route('class.list')->with('success', 'Class updated successfully.');
    }

    public function delete($id)
    {
        ClassModel::findOrFail($id)->delete();

        return redirect()->route('class.list')->with('success', 'Class deleted successfully.');
    }
}
