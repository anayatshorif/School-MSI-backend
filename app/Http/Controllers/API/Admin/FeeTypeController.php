<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeeType;
use Illuminate\Http\Request;

class FeeTypeController extends Controller
{
    public function index()
    {
        $feeTypes = FeeType::all();

        if ($feeTypes->count() === 0) {
            return response()->json([]);
        }

        return response()->json($feeTypes);

    }
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|unique:fee_types,name'
            ]);
            $feeType = FeeType::create($data);
            return response()->json([
                'message' => 'Fee type created',
                'data' => $feeType ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error creating fee type',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function show($id){
        try{
            $feeType = FeeType::findOrFail($id);
            return response()->json($feeType);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Fee type not found',
                'error'   => $e->getMessage()
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to fetch fee type',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
    public function update(Request $request, $id){
        try {

            $data = $request->validate([
                'name' => 'sometimes|string|unique:fee_types,name,' . $id,
            ]);

            $feeType = FeeType::findOrFail($id);

            $feeType->update($data);

            return response()->json([
                'message' => 'Fee type updated successfully',
                'data' => $feeType
            ], 200);

        }  catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating fee type',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function destroy($id){
        try{
            $feeType = FeeType::findOrFail($id);
            $feeType->delete();
            return response()->json([
                'message' => 'Fee type deleted'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Fee type not found',
                'error' => $e->getMessage()
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to delete fee type',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
