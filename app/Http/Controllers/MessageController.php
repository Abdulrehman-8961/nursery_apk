<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Message;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'message_children' => ['required', 'array', 'min:1'],
            'message_children.*' => ['integer', 'exists:children,id'],
            'message_body' => ['required', 'string', 'max:5000'],
            'message_date' => ['nullable', 'date'],
            'message_time' => ['nullable', 'date_format:H:i'],
            'staff_only' => ['nullable', 'boolean'],
            'message_images' => ['nullable', 'array'],
            'message_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return redirect()->back()->withErrors(['room_id' => 'Please select a valid room.'])->withInput();
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['message_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return redirect()->back()->withErrors(['message_children' => 'Please select at least one child.'])->withInput();
        }

        $scheduledFor = null;
        if (!empty($validated['message_date']) || !empty($validated['message_time'])) {
            $datePart = $validated['message_date'] ?? now()->toDateString();
            $timePart = $validated['message_time'] ?? now()->format('H:i');
            $scheduledFor = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('message_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'message-images');
        }

        $message = Message::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'body' => $validated['message_body'],
            'scheduled_for' => $scheduledFor,
            'staff_only' => !empty($validated['staff_only']),
            'image_paths' => $imagePaths,
        ]);

        $message->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'message',
                $message->id,
                $childIds,
                $message->scheduled_for ?? $message->created_at,
                [
                    'body' => $message->body,
                    'staff_only' => $message->staff_only,
                ]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $message->id,
                'message' => 'Message saved.',
            ]);
        }

        return redirect()->route('home', ['room_id' => $roomId])->with('status', 'Message saved.');
    }

    public function show(Message $message)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($message->nursery_id !== $nursery->id) {
            abort(403);
        }

        $message->load(['children', 'user', 'room']);

        return view('messages.show', compact('message'));
    }

    public function update(Request $request, Message $message)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($message->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'message_body' => ['required', 'string', 'max:5000'],
            'staff_only' => ['nullable', 'boolean'],
            'remove_message_images' => ['nullable', 'array'],
            'remove_message_images.*' => ['string'],
        ]);

        $removeImages = $request->input('remove_message_images', []);
        $imagePaths = $message->image_paths ?? [];
        if (!empty($removeImages)) {
            $imagePaths = array_values(array_filter($imagePaths, function ($path) use ($removeImages) {
                return !in_array($path, $removeImages, true);
            }));
            foreach ($removeImages as $path) {
                if ($path) {
                    $this->deleteUpload($path);
                }
            }
        }

        $updates = [
            'body' => $validated['message_body'],
            'image_paths' => $imagePaths,
        ];

        if ($request->has('staff_only')) {
            $updates['staff_only'] = $request->boolean('staff_only');
        }

        $message->update($updates);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $message->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $message->room_id,
                'updated',
                'message',
                $message->id,
                $childIds,
                $message->scheduled_for ?? $message->updated_at,
                [
                    'body' => $message->body,
                    'staff_only' => $message->staff_only,
                ]
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $message->id,
                'body' => $message->body,
                'staff_only' => $message->staff_only,
                'updated_at' => $message->updated_at?->toISOString(),
            ]);
        }

        return redirect()->route('messages.show', $message);
    }

    public function destroy(Message $message)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($message->nursery_id !== $nursery->id) {
            abort(403);
        }

        $childIds = [];
        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $message->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $message->room_id,
                'deleted',
                'message',
                $message->id,
                $childIds,
                $message->scheduled_for ?? $message->created_at,
                [
                    'body' => $message->body,
                    'staff_only' => $message->staff_only,
                ]
            );
        }

        foreach ($message->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $message->children()->detach();
        $message->delete();

        return response()->json(['message' => 'Message deleted.']);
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

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('msg_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($destination, $filename);
        return 'uploads/' . $folder . '/' . $filename;
    }

    private function deleteUpload(string $path): void
    {
        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
