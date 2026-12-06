<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Classes;
use App\Models\Event;
use App\Models\Locker;
use App\Models\NoticeBoard;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MobileSprint2ApiController extends Controller
{
    protected function orgIdFor(User $user): int
    {
        return in_array($user->type, ['owner', 'super admin'], true)
            ? (int) $user->id
            : (int) ($user->parent_id ?: $user->id);
    }

    protected function isOwnerOrStaff(User $user): bool
    {
        return ! in_array($user->type, ['trainee', 'trainer'], true);
    }

    protected function isCoachOrHigher(User $user): bool
    {
        return $user->type !== 'trainee';
    }

    // ─── 1. CLASSES (CREATE / UPDATE / DELETE) ────────────────────────────────

    public function storeClass(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'fees' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $cls = Classes::create([
            'title' => trim($data['title']),
            'fees' => (float) ($data['fees'] ?? 0),
            'address' => $data['address'] ?? '',
            'notes' => $data['notes'] ?? '',
            'parent_id' => $this->orgIdFor($user),
        ]);

        return response()->json(['success' => true, 'message' => 'Class created!', 'class' => $cls], 201);
    }

    public function updateClass(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $cls = Classes::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $cls) {
            return response()->json(['success' => false, 'message' => 'Class not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'fees' => ['nullable', 'numeric', 'min:0'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $cls->update([
            'title' => trim($data['title']),
            'fees' => (float) ($data['fees'] ?? 0),
            'address' => $data['address'] ?? $cls->address,
            'notes' => $data['notes'] ?? '',
        ]);

        return response()->json(['success' => true, 'message' => 'Class updated!']);
    }

    public function deleteClass(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $cls = Classes::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $cls) {
            return response()->json(['success' => false, 'message' => 'Class not found.'], 404);
        }

        $cls->delete();

        return response()->json(['success' => true, 'message' => 'Class deleted.']);
    }

    // ─── 2. EVENTS (CREATE / UPDATE / DELETE) ─────────────────────────────────

    public function storeEvent(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'status' => ['nullable', 'integer', 'in:1,2,3,4'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $start = $data['start_date'] ?? Carbon::today()->toDateString();
        $event = Event::create([
            'title' => trim($data['title']),
            'event_type_id' => 0,
            'start_date' => $start,
            'end_date' => $data['end_date'] ?? $start,
            'status' => (int) ($data['status'] ?? 1),
            'description' => $data['description'] ?? '',
            'parent_id' => $this->orgIdFor($user),
        ]);

        return response()->json(['success' => true, 'message' => 'Event created!', 'event' => $event], 201);
    }

    public function updateEvent(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $event = Event::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $event) {
            return response()->json(['success' => false, 'message' => 'Event not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'status' => ['nullable', 'integer', 'in:1,2,3,4'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $event->update([
            'title' => trim($data['title']),
            'start_date' => $data['start_date'] ?? $event->start_date,
            'end_date' => $data['end_date'] ?? $event->end_date,
            'status' => (int) ($data['status'] ?? $event->status),
            'description' => $data['description'] ?? '',
        ]);

        return response()->json(['success' => true, 'message' => 'Event updated!']);
    }

    public function deleteEvent(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $event = Event::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $event) {
            return response()->json(['success' => false, 'message' => 'Event not found.'], 404);
        }

        $event->delete();

        return response()->json(['success' => true, 'message' => 'Event deleted.']);
    }

    // ─── 3. LOCKERS (CREATE / TOGGLE AVAILABLE / DELETE) ──────────────────────

    public function storeLocker(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $locker = new Locker();
        $locker->status = 1;
        $locker->available = 1;
        $locker->parent_id = $this->orgIdFor($user);
        $locker->save();

        return response()->json(['success' => true, 'message' => 'Locker #' . $locker->id . ' added!', 'locker' => $locker], 201);
    }

    public function updateLocker(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $locker = Locker::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $locker) {
            return response()->json(['success' => false, 'message' => 'Locker not found.'], 404);
        }

        $data = $request->validate([
            'available' => ['required', 'boolean'],
        ]);

        $locker->available = $data['available'] ? 1 : 0;
        $locker->save();

        return response()->json([
            'success' => true,
            'message' => $locker->available ? 'Locker marked Available.' : 'Locker marked Occupied.',
        ]);
    }

    public function deleteLocker(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $locker = Locker::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $locker) {
            return response()->json(['success' => false, 'message' => 'Locker not found.'], 404);
        }

        $locker->delete();

        return response()->json(['success' => true, 'message' => 'Locker deleted.']);
    }

    // ─── 4. PRODUCTS / STORE (CREATE / UPDATE / DELETE) ───────────────────────

    public function storeProduct(Request $request)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::create([
            'parent_id' => $this->orgIdFor($user),
            'title' => trim($data['title']),
            'price' => (float) $data['price'],
            'discount' => (float) ($data['discount'] ?? 0),
            'description' => $data['description'] ?? '',
        ]);

        return response()->json(['success' => true, 'message' => 'Product added!', 'product' => $product], 201);
    }

    public function updateProduct(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $product = Product::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $product->update([
            'title' => trim($data['title']),
            'price' => (float) $data['price'],
            'discount' => (float) ($data['discount'] ?? 0),
            'description' => $data['description'] ?? '',
        ]);

        return response()->json(['success' => true, 'message' => 'Product updated!']);
    }

    public function deleteProduct(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $product = Product::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Product not found.'], 404);
        }

        $product->delete();

        return response()->json(['success' => true, 'message' => 'Product deleted.']);
    }

    // ─── 5. NOTICE BOARD (UPDATE / DELETE) ────────────────────────────────────

    public function updateNotice(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $notice = NoticeBoard::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $notice->update([
            'title' => trim($data['title']),
            'description' => trim($data['description']),
        ]);

        return response()->json(['success' => true, 'message' => 'Notice updated!']);
    }

    public function deleteNotice(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $notice = NoticeBoard::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $notice) {
            return response()->json(['success' => false, 'message' => 'Notice not found.'], 404);
        }

        $notice->delete();

        return response()->json(['success' => true, 'message' => 'Notice deleted.']);
    }

    // ─── 6. ATTENDANCE CHECK-OUT & DELETE ─────────────────────────────────────

    public function checkoutAttendance(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isCoachOrHigher($user)) {
            return response()->json(['success' => false, 'message' => 'Staff or coach access required.'], 403);
        }

        $att = Attendance::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $att) {
            return response()->json(['success' => false, 'message' => 'Attendance record not found.'], 404);
        }

        $att->checked_out_time = now()->format('H:i:s');
        $att->save();

        return response()->json([
            'success' => true,
            'message' => 'Checked out at ' . $att->checked_out_time . '.',
            'checked_out_time' => $att->checked_out_time,
        ]);
    }

    public function deleteAttendance(Request $request, int $id)
    {
        $user = $request->user();
        if (! $this->isOwnerOrStaff($user)) {
            return response()->json(['success' => false, 'message' => 'Owner or staff access required.'], 403);
        }

        $att = Attendance::where('parent_id', $this->orgIdFor($user))->find($id);
        if (! $att) {
            return response()->json(['success' => false, 'message' => 'Attendance record not found.'], 404);
        }

        $att->delete();

        return response()->json(['success' => true, 'message' => 'Attendance record removed.']);
    }
}
