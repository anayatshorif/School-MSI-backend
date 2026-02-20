<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Models\NoticeTargetClass;
use App\Models\NoticeTargetRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NoticeController extends Controller
{
    public function store(Request $request)
    {
        $validated =$request->validate([
            'title' => 'required|string|max:255',
            'decryption' => 'required|string',
            'published_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:published_date',
            'is_published' => 'nullable|boolean',
            'roles' => 'nullable|array',
            'roles.*' => 'string|exists:roles,name',
            'class_ids' => 'nullable|array',
            'class_ids.*' => 'exists:classes,id',
        ]);
        $existing = Notice::where('title', $validated['title'])
            ->whereDate('published_date', $validated['published_date'])
            ->whereHas('classes', function ($query) use ($validated) {
                $query->whereIn('class_id', $validated['class_ids']);
            })
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'Notice already exists'], 409);
        }

        DB::beginTransaction();
        try {
            $notice = Notice::create([
                'title' => $request->title,
                'decryption' => $request->decryption,
                'created_by' => Auth::id(),
                'published_date' => $request->published_date ?? now(),
                'expiry_date' => $request->expiry_date,
                'is_published' => $request->is_published ?? true,
            ]);


            if ($request->has('roles')) {
                foreach ($request->roles as $roleName) {
                    NoticeTargetRole::create([
                        'notice_id' => $notice->id,
                        'role_name' => $roleName,
                    ]);
                }
            }


            if ($request->has('class_ids')) {
                foreach ($request->class_ids as $classId) {
                    NoticeTargetClass::create([
                        'notice_id' => $notice->id,
                        'class_id' => $classId,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'message' => 'Notice created successfully.',
                'data' => $notice->load('roles', 'classes')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to create notice.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function index()
    {
        try {
            $notices = Notice::with(['roles', 'classes', 'creator'])
                ->orderByDesc('published_date')
                ->get();

            return response()->json([
                'message' => 'Notice list fetched successfully.',
                'data' => $notices
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to fetch notices.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function show($id)
    {
        try {
            $notice = \App\Models\Notice::with(['roles', 'classes', 'creator'])->findOrFail($id);

            return response()->json([
                'message' => 'Notice retrieved successfully.',
                'data' => $notice
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Notice not found.',
                'error' => $e->getMessage()
            ], 404);
        }
    }
    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'sometimes|string|max:255',
            'decryption' => 'sometimes|string',
            'published_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:published_date',
            'is_published' => 'boolean',
            'roles' => 'nullable|array',
            'roles.*' => 'string|exists:roles,name',
            'classes' => 'nullable|array',
            'classes.*' => 'exists:classes,id',
        ]);

        try {
            $notice = Notice::findOrFail($id);

            $notice->update([
                'title' => $request->title,
                'decryption' => $request->decryption,
                'published_date' => $request->published_date ?? now(),
                'expiry_date' => $request->expiry_date,
                'is_published' => $request->is_published ?? true,
            ]);

            $notice->targetRoles()->sync($request->role_names);

            $notice->targetClasses()->sync($request->class_ids);

            return response()->json([
                'message' => 'Notice updated successfully.',
                'data' => $notice->load(['roles', 'classes'])
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error updating notice.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $notice = \App\Models\Notice::findOrFail($id);
            $notice->delete(); // Automatically removes target roles/classes via ON DELETE CASCADE

            return response()->json([
                'message' => 'Notice deleted successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error deleting notice.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function noticesForMyRole(Request $request)
    {
        $user = $request->user();
        $roles = $user->getRoleNames(); // from Spatie
        $today = now()->toDateString();

        $notices = \App\Models\Notice::where('is_published', true)
            ->where(function ($query) use ($roles) {
                $query->whereHas('targetRoles', function ($q) use ($roles) {
                    $q->whereIn('role_name', $roles);
                });
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', $today);
            })
            ->orderBy('published_date', 'desc')
            ->with(['targetRoles', 'targetClasses'])
            ->get();

        return response()->json($notices);
    }

}
