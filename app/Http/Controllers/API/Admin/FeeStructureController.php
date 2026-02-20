<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeStructure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class FeeStructureController extends Controller
{
    public function index()
    {
        $feeStructures = FeeStructure::all();
        if($feeStructures->count() === 0){
            return response()->json([]);
        }
        return response()->json($feeStructures);
    }
    public function store(Request $request)
    {
       try {
            $data = $request->validate([
                'fee_type_id' => 'required|exists:fee_types,id',
                'class_id' => 'nullable|exists:classes,id',
                'section_id' => 'nullable|exists:sections,id',
                'amount' => 'required|numeric',
                'academic_year' => 'nullable|string|max:255',
            ]);
            $feeStructure = FeeStructure::create($data);
            return response()->json([
                'message' => 'Fee structure created',
                'data' => $feeStructure
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error creating fee structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function show($id){
        try{
            return FeeStructure::with(['feeType', 'class', 'section'])->findOrFail($id);
        }catch (ModelNotFoundException $e){
            return response()->json([
                'message' => 'Fee structure not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
    public function update(Request $request, $id)
    {
        try {
            // Validate input
            $data = $request->validate([
                'fee_type_id' => 'required|exists:fee_types,id',
                'class_id' => 'nullable|exists:classes,id',
                'section_id' => 'nullable|exists:sections,id',
                'amount' => 'required|numeric',
                'academic_year' => 'nullable|string|max:255',
            ]);

            $feeStructure = FeeStructure::findOrFail($id);

            $feeStructure->update($data);

            return response()->json([
                'message' => 'Fee Structure updated successfully.',
                'data' => $feeStructure
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $ve->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating fee structure',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function destroy($id){
        try{
            $feeStructure = FeeStructure::findOrFail($id);
            $feeStructure->delete();
            return response()->json([
                'message' => 'Fee structure deleted'
            ], 200);
        }catch (ModelNotFoundException $e){
            return response()->json([
                'message' => 'Fee structure not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
