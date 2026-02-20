<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Timetable;

use Illuminate\Http\Request;

class TimetableController extends Controller
{

    public function index()
    {
        try {
            $timetables = Timetable::all();
            return response()->json($timetables);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function store(Request $request)
    {
        try {
            $data=$request->validate([
                'class_id' => 'required|exists:classes,id',
                'section_id' => 'required|exists:sections,id',
                'subject_id' => 'required|exists:subjects,id',
                'teacher_id' => 'required|exists:teachers,id',
                'day_of_week' => 'required|string',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
            ]);
            $conflict = Timetable::where('teacher_id', $data['teacher_id'])
                ->where('day_of_week', $data['day_of_week'])
                ->where(function ($q) use ($data) {
                    $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                        ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']]);
                })
                ->exists();
            if ($conflict) {
                return response()->json(['message' => 'Teacher is already assigned during this time slot.'], 422);
            }
            $timetable = Timetable::create($data);
            return response()->json([
                'message' => 'Timetable created',
                'data' => $timetable
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error creating Timetable',
                'error' => $e->getMessage()], 500);
        }
    }


    public function show(string $id)
    {
        try{
            $timetable = Timetable::findOrFail($id);
            return response()->json($timetable);
        } catch(\Illuminate\Database\Eloquent\ModelNotFoundException $e){
            return response()->json([
                'message' => 'Timetable not found',
                'error' => $e->getMessage()
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to fetch timetable',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function update(Request $request, string $id)
    {
        try {
            $timetable = Timetable::findOrFail($id);
            $data = $request->validate([
                'class_id' => 'required|exists:classes,id',
                'section_id' => 'required|exists:sections,id',
                'subject_id' => 'required|exists:subjects,id',
                'teacher_id' => 'required|exists:teachers,id',
                'day_of_week' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i|after:start_time',
            ]);

            $timetable->update($data);
            return response()->json($timetable);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating Timetable',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function destroy(string $id)
    {
        try{
            $timetable = Timetable::findOrFail($id);
            $timetable->delete();
            return response()->json([
                'message' => 'Timetable deleted',
            ]);
        } catch(\Illuminate\Database\Eloquent\ModelNotFoundException $e){
            return response()->json([
                'message' => 'Timetable not found',
                'error' => $e->getMessage()
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to delete timetable',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
