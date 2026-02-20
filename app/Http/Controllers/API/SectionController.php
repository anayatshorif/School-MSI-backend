<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Section;
use App\Models\SchoolClass;




class SectionController extends Controller
{
    public function index()
    {
        $sections = Section::with('class')->get();
        return response()->json($sections);
    }
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'class_id' => 'required|exists:classes,id',
        ]);

        if (Section::where('name', $request->name)->where('class_id', $request->class_id)->exists()) {
            return response()->json(['message' => 'Section name must be unique within the class.'], 422);
        }

        $section = Section::create([
            'name' => $request->name,
            'class_id' => $request->class_id
        ]);

        return response()->json([
            'message' => 'Section created',
            'data' => $section
        ]);
    }
    public function show($id)
    {
       try{
           $section = Section::with('class')->findOrFail($id);
           return response()->json($section);
       } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
           return response()->json([
               'message' => 'Section not found',
               'error'   => $e->getMessage()
           ], 404);
       } catch (\Throwable $e) {
           return response()->json([
               'message' => 'Failed to fetch section',
               'error'   => $e->getMessage()
           ], 500);
       }
    }
    public function update(Request $request, $id)
    {
        $section = Section::findOrFail($id);

        $request->validate([
            'name' => 'required|string',
            'class_id' => 'required|exists:classes,id',
        ]);

        if (Section::where('id', '!=', $id)
            ->where('name', $request->name)
            ->where('class_id', $request->class_id)
            ->exists()) {
            return response()->json(['message' => 'Section name must be unique within the class.'], 422);
        }

        $section->update([
            'name' => $request->name,
            'class_id' => $request->class_id
        ]);

        return response()->json([
            'message' => 'Section updated',
            'data' => $section
        ]);
    }
    public function destroy($id)
    {
      try {
          $section = Section::findOrFail($id);
          $section->delete();

          return response()->json([
              'message' => 'Section deleted'
          ]);
      } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
          return response()->json([
              'message' => 'Section not found',
              'error'   => $e->getMessage()
          ], 404);
      } catch (\Throwable $e) {
          return response()->json([
              'message' => 'Failed to delete section',
              'error'   => $e->getMessage()
          ], 500);
      }
    }
}
