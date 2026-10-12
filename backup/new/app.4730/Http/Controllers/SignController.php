<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\Sign;
use App\Jobs\SendChildSignNotificationJob;
use App\Jobs\SendChildSignSmsJob;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

use App\Services\SmsService;
use Illuminate\Http\RedirectResponse;

class SignController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(Request $request, SmsService $smsService)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'sign_children' => ['required', 'array', 'min:1'],
            'sign_children.*' => ['integer', 'exists:children,id'],
            'sign_date' => ['nullable', 'date'],
            'sign_time' => ['nullable', 'date_format:H:i'],
            'sign_type' => ['nullable', 'string', 'max:20'],
            'sign_note' => ['nullable', 'string', 'max:5000'],
            'sign_note_extra' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['sign_children'])
            ->pluck('id')
            ->toArray();


        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $signedAt = null;
        if (!empty($validated['sign_date']) || !empty($validated['sign_time'])) {
            $datePart = $validated['sign_date'] ?? now()->toDateString();
            $timePart = $validated['sign_time'] ?? now()->format('H:i');
            $signedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $sign = Sign::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'signed_at' => $signedAt,
            'sign_type' => $validated['sign_type'] ?? null,
            'note' => $validated['sign_note'] ?? null,
            'extra_note' => $validated['sign_note_extra'] ?? null,
        ]);

        $sign->children()->sync($childIds);

        $children = Child::query()
            ->where('nursery_id', $nursery->id)
            ->whereIn('id', $childIds)
            ->get(['id', 'parent_email', 'parent_phone']);

            
        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'sign',
                $sign->id,
                $childIds,
                $sign->signed_at ?? $sign->created_at,
                [
                    'sign_type' => $sign->sign_type,
                    'note' => $sign->note,
                    'extra_note' => $sign->extra_note,
                ]
            );
        }


        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            foreach ($children as $child) {
                if (empty($child->parent_email)) {
                    continue;
                }

                // $note = 'Note: ' . ($sign->note ?? 'None') . "\n";
                // $extraNote = 'Extra Note: ' . ($sign->extra_note ?? 'None') . "\n";
                // $time = $sign->signed_at ?? $sign->created_at;
                // $time = optional($time)->format('d M Y, g:i A');
                // $message = "Your child has been signed " . ($sign->sign_type ?? 'in/out') . " at " . $time . ".\n" . $note . $extraNote;

                // try {
                //     $smsService->send($child->parent_phone, $message);
                //     // dd('success', 'SMS sent successfully.');
                // } catch (\Throwable $exception) {
                //     report($exception);
                //     // dd('error', 'Unable to send SMS right now. Please check the gateway settings and try again.');
                // }

                // dd($sign->note, $sign->extra_note, $child->parent_phone);


                if($validated['sign_type'] != 'sign_in') {
                    SendChildSignNotificationJob::dispatch($sign->id, $child->id, $user->id)->afterCommit();
                }
            }


            foreach ($children as $child) {
          
                if (empty($child->parent_phone)) {
                    continue;
                }
                SendChildSignSmsJob::dispatch($sign->id, $child->id)->afterCommit();
            }
        }

        // if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
        //     app(StaffActionLogService::class)->log(
        //         $nursery->id,
        //         $user->id,
        //         $roomId,
        //         'created',
        //         'sign',
        //         $sign->id,
        //         $childIds,
        //         $sign->signed_at ?? $sign->created_at,
        //         [
        //             'sign_type' => $sign->sign_type,
        //             'note' => $sign->note,
        //             'extra_note' => $sign->extra_note,
        //         ]
        //     );
        // }

        return response()->json([
            'id' => $sign->id,
            'message' => 'Sign entry saved.',
        ]);
    }

    public function update(Request $request, Sign $sign)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($sign->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'sign_children' => ['required', 'array', 'min:1'],
            'sign_children.*' => ['integer', 'exists:children,id'],
            'sign_date' => ['nullable', 'date'],
            'sign_time' => ['nullable', 'date_format:H:i'],
            'sign_type' => ['nullable', 'string', 'max:20'],
            'sign_note' => ['nullable', 'string', 'max:5000'],
            'sign_note_extra' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['sign_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $signedAt = null;
        if (!empty($validated['sign_date']) || !empty($validated['sign_time'])) {
            $datePart = $validated['sign_date'] ?? now()->toDateString();
            $timePart = $validated['sign_time'] ?? now()->format('H:i');
            $signedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $sign->update([
            'room_id' => $roomId,
            'signed_at' => $signedAt,
            'sign_type' => $validated['sign_type'] ?? null,
            'note' => $validated['sign_note'] ?? null,
            'extra_note' => $validated['sign_note_extra'] ?? null,
        ]);

        $sign->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'sign',
                $sign->id,
                $childIds,
                $sign->signed_at ?? $sign->updated_at,
                [
                    'sign_type' => $sign->sign_type,
                    'note' => $sign->note,
                    'extra_note' => $sign->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $sign->id,
            'message' => 'Sign entry updated.',
        ]);
    }

    public function destroy(Sign $sign)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($sign->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $sign->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $sign->room_id,
                'deleted',
                'sign',
                $sign->id,
                $childIds,
                $sign->signed_at ?? $sign->created_at,
                [
                    'sign_type' => $sign->sign_type,
                    'note' => $sign->note,
                    'extra_note' => $sign->extra_note,
                ]
            );
        }

        $sign->delete();

        return response()->json(['message' => 'Sign entry deleted.']);
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }
}


