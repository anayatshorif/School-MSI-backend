<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class SubjectController extends Controller
{

    public function index()
    {
        return response()->json(Subject::all());
    }


    public function store(Request $request)
    {

        $validated = $request->validate([
            'name' => 'required|string',
            'code' => 'required|string',
        ]);
        $subject = Subject::create($validated);
        return response()->json([
            'message' => 'Subject created',
            'data' => $subject
        ]);
    }


    public function show(string $id)
    {
       try {
           $subject = Subject::findOrFail($id);
           return response()->json($subject);
       }catch (ModelNotFoundException $e) {
           return response()->json(['message' => 'Subject not found.'], 404);
       }
    }


    public function update(Request $request, string $id)
    {
       try{ $subject = Subject::findOrFail($id);
           $validated = $request->validate([
               'name' => 'required|string',
               'code' => 'required|string',
           ]);
           $subject->update($validated);
           return response()->json([
               'message' => 'Subject updated',
               'data' => $subject
           ]);
       }catch (ModelNotFoundException $e) {
           return response()->json(['message' => 'Subject not found.'], 404);
       }
    }


    public function destroy(string $id)
    {
        try {
            $subject = Subject::findOrFail($id);
            $subject->delete();
            return response()->json([
                'message' => 'Subject deleted',
            ]);
        }catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Subject not found.'], 404);
        }
    }
}
