<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ClassAssign;
use App\Models\Classes;
use App\Models\ClassSchedule;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Notification;
use App\Models\Outlet;
use App\Models\TraineeDetail;
use App\Models\Type;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class ClassesController extends Controller
{
    public function index()
    {
        if (\Auth::user()->can('manage class')) {
            $orgId = parentId();
            if (\Auth::user()->type == 'trainer') {
                $assignClass = ClassAssign::where('assign_type', 'trainer')
                    ->where('assign_id', \Auth::user()->id)
                    ->pluck('classes_id')
                    ->toArray();
                $classes = Classes::where('parent_id', $orgId)->whereIn('id', $assignClass)->orderBy('id', 'desc')->get();
            } else {
                $classes = Classes::where('parent_id', $orgId)->orderBy('id', 'desc')->get();
            }
            return view('classes.index', compact('classes'));
        }

        return redirect()->back()->with('error', __('Permission Denied.'));
    }

    public function create()
    {
        $orgId = parentId();
        $days = Classes::$days;
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->pluck('name', 'id');
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->pluck('name', 'id');
        $categories = Category::where('parent_id', $orgId)->pluck('title', 'id');
        $categories->prepend(__('Optional — Select Category'), '');
        $outlets = Outlet::forOrganization($orgId)->pluck('name', 'id');
        $outlets->prepend(__('Default / Primary Location'), '');

        return view('classes.create', compact('days', 'trainer', 'trainee', 'categories', 'outlets'));
    }

    public function store(Request $request)
    {
        if (! \Auth::user()->can('create class')) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $validator = \Validator::make(
            $request->all(),
            [
                'title' => 'required|string|max:255',
                'fees' => 'nullable|numeric|min:0',
                'capacity' => 'nullable|integer|min:1|max:1000',
                'status' => 'nullable|in:active,draft',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->withInput()->with('error', $validator->getMessageBag()->first());
        }

        // Validate schedule rows if provided
        $days = is_array($request->days) ? $request->days : [];
        $startTimes = is_array($request->start_time) ? $request->start_time : [];
        $endTimes = is_array($request->end_time) ? $request->end_time : [];
        $validSchedules = [];
        $seenSlots = [];

        foreach ($days as $idx => $day) {
            $st = $startTimes[$idx] ?? null;
            $et = $endTimes[$idx] ?? null;
            if (empty($day) || empty($st) || empty($et)) {
                continue;
            }
            if ($et <= $st) {
                return redirect()->back()->withInput()->with('error', __('Class end time must be after start time (:day).', ['day' => $day]));
            }
            $slotKey = "{$day}|{$st}|{$et}";
            if (isset($seenSlots[$slotKey])) {
                continue;
            }
            $seenSlots[$slotKey] = true;
            $validSchedules[] = ['day' => $day, 'start_time' => $st, 'end_time' => $et];
        }

        $capacity = ! empty($request->capacity) ? (int) $request->capacity : null;
        $requestedTrainees = is_array($request->trainee) ? array_unique($request->trainee) : [];
        if ($capacity !== null && count($requestedTrainees) > $capacity) {
            return redirect()->back()->withInput()->with('error', __('Selected members exceed class capacity (:cap).', ['cap' => $capacity]));
        }

        $categoryId = ! empty($request->category_id)
            ? Category::where('parent_id', $orgId)->where('id', $request->category_id)->value('id')
            : null;
        $outletId = ! empty($request->outlet_id)
            ? Outlet::forOrganization($orgId)->where('id', $request->outlet_id)->value('id')
            : null;

        $class = DB::transaction(function () use ($request, $orgId, $validSchedules, $capacity, $categoryId, $outletId, $requestedTrainees) {
            $class = Classes::create([
                'title' => $request->title,
                'fees' => $request->fees !== null && $request->fees !== '' ? $request->fees : 0,
                'address' => $request->address ?: null,
                'notes' => $request->notes ?: null,
                'category_id' => $categoryId,
                'outlet_id' => $outletId,
                'capacity' => $capacity,
                'status' => $request->input('status', 'active'),
                'parent_id' => $orgId,
            ]);

            foreach ($validSchedules as $slot) {
                ClassSchedule::create([
                    'classes_id' => $class->id,
                    'days' => $slot['day'],
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'parent_id' => $orgId,
                ]);
            }

            if (! empty($request->trainer) && is_array($request->trainer)) {
                $validTrainerIds = User::where('parent_id', $orgId)->where('type', 'trainer')->whereIn('id', $request->trainer)->pluck('id');
                foreach ($validTrainerIds as $trainerId) {
                    ClassAssign::firstOrCreate([
                        'classes_id' => $class->id,
                        'assign_id' => $trainerId,
                        'assign_type' => 'trainer',
                    ]);
                }
            }

            if (! empty($requestedTrainees)) {
                $validTraineeIds = User::where('parent_id', $orgId)->where('type', 'trainee')->whereIn('id', $requestedTrainees)->pluck('id');
                $classFeeType = Type::firstOrCreate(
                    ['parent_id' => $orgId, 'title' => 'Class Fees'],
                    ['type' => 'invoice']
                );
                $lastInvoiceId = Invoice::where('parent_id', $orgId)->orderByDesc('invoice_id')->value('invoice_id');
                $nextInvoiceId = $lastInvoiceId ? ((int) $lastInvoiceId + 1) : 1;

                foreach ($validTraineeIds as $traineeId) {
                    ClassAssign::firstOrCreate([
                        'classes_id' => $class->id,
                        'assign_id' => $traineeId,
                        'assign_type' => 'trainee',
                    ]);

                    if (($class->fees ?? 0) > 0) {
                        $invoice = Invoice::create([
                            'invoice_id' => $nextInvoiceId++,
                            'user_id' => $traineeId,
                            'invoice_date' => Carbon::now()->format('Y-m-d'),
                            'invoice_due_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
                            'status' => 'unpaid',
                            'parent_id' => $orgId,
                        ]);

                        InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'type_id' => $classFeeType->id,
                            'title' => $classFeeType->title,
                            'description' => 'Fee charged for joining class: ' . $class->title,
                            'amount' => $class->fees,
                        ]);
                    }
                }
            }

            return $class;
        });

        // Null-safe optional email notification
        $errorMessage = '';
        $notification = Notification::where('parent_id', $orgId)->where('module', 'new_classes')->first();
        if ($notification && $notification->enabled_email == 1) {
            $scheduleMessage = '';
            foreach ($validSchedules as $s) {
                $scheduleMessage .= "Day: {$s['day']}, Start Time: {$s['start_time']}, End Time: {$s['end_time']}<br>";
            }
            $notification->scheduleMessage = $scheduleMessage;
            $setting = settings();
            $toEmails = User::where('parent_id', $orgId)
                ->whereIn('id', array_merge((array) ($request->trainer ?? []), $requestedTrainees))
                ->pluck('email')
                ->filter()
                ->all();
            if (! empty($toEmails)) {
                $notificationResponse = MessageReplace($notification, $class->id);
                $response = commonEmailSend($toEmails, [
                    'subject' => $notificationResponse['subject'],
                    'message' => $notificationResponse['message'],
                    'module' => 'new_classes',
                    'logo' => $setting['company_logo'] ?? 'logo.png',
                ]);
                if (($response['status'] ?? '') === 'error') {
                    $errorMessage = $response['message'] ?? '';
                }
            }
        }

        return redirect()
            ->route('classes.show', Crypt::encrypt($class->id))
            ->with('success', __('Class successfully created.') . ($errorMessage ? ' ' . $errorMessage : ''))
            ->with('next_actions', [
                'title' => __('Class ":title" is ready.', ['title' => $class->title]),
                'subtitle' => __('Book members or assign coaches right from this class workspace.'),
                'links' => [],
            ]);
    }

    public function show($id)
    {
        $resolvedId = $this->resolveId($id);
        $classes = Classes::where('parent_id', parentId())->findOrFail($resolvedId);
        return view('classes.show', compact('classes'));
    }

    public function edit($id)
    {
        $orgId = parentId();
        $resolvedId = $this->resolveId($id);
        $classes = Classes::where('parent_id', $orgId)->findOrFail($resolvedId);

        $days = Classes::$days;
        $trainer = User::where('parent_id', $orgId)->where('type', 'trainer')->pluck('name', 'id');
        $trainee = User::where('parent_id', $orgId)->where('type', 'trainee')->pluck('name', 'id');
        $categories = Category::where('parent_id', $orgId)->pluck('title', 'id');
        $categories->prepend(__('Optional — Select Category'), '');
        $outlets = Outlet::forOrganization($orgId)->pluck('name', 'id');
        $outlets->prepend(__('Default / Primary Location'), '');

        return view('classes.edit', compact('days', 'trainer', 'trainee', 'classes', 'categories', 'outlets'));
    }

    public function update(Request $request, $id)
    {
        if (! (\Auth::user()->can('edit class') || \Auth::user()->can('create class'))) {
            return redirect()->back()->with('error', __('Permission Denied.'));
        }

        $orgId = parentId();
        $resolvedId = $this->resolveId($id);
        $classes = Classes::where('parent_id', $orgId)->findOrFail($resolvedId);

        $validator = \Validator::make(
            $request->all(),
            [
                'title' => 'required|string|max:255',
                'fees' => 'nullable|numeric|min:0',
                'capacity' => 'nullable|integer|min:1|max:1000',
                'status' => 'nullable|in:active,draft',
            ]
        );
        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->getMessageBag()->first());
        }

        $classes->title = $request->title;
        $classes->fees = $request->fees !== null && $request->fees !== '' ? $request->fees : 0;
        $classes->address = $request->address ?: null;
        $classes->notes = $request->notes ?: null;
        if ($request->has('capacity')) {
            $classes->capacity = $request->capacity !== null && $request->capacity !== '' ? (int) $request->capacity : null;
        }
        if ($request->has('category_id')) {
            $classes->category_id = ! empty($request->category_id)
                ? Category::where('parent_id', $orgId)->where('id', $request->category_id)->value('id')
                : null;
        }
        if ($request->has('outlet_id')) {
            $classes->outlet_id = ! empty($request->outlet_id)
                ? Outlet::forOrganization($orgId)->where('id', $request->outlet_id)->value('id')
                : null;
        }
        if ($request->filled('status')) {
            $classes->status = $request->status;
        }
        $classes->save();

        $days = is_array($request->days) ? $request->days : [];
        $scheduleIds = is_array($request->id) ? $request->id : [];
        $startTimes = is_array($request->start_time) ? $request->start_time : [];
        $endTimes = is_array($request->end_time) ? $request->end_time : [];

        foreach ($days as $key => $day) {
            $st = $startTimes[$key] ?? null;
            $et = $endTimes[$key] ?? null;
            if (empty($day) || empty($st) || empty($et)) {
                continue;
            }
            if (! empty($scheduleIds[$key])) {
                $classSchedule = ClassSchedule::where('parent_id', $orgId)->where('classes_id', $classes->id)->find($scheduleIds[$key]);
                if (! $classSchedule) {
                    $classSchedule = new ClassSchedule(['parent_id' => $orgId, 'classes_id' => $classes->id]);
                }
            } else {
                $classSchedule = new ClassSchedule(['parent_id' => $orgId, 'classes_id' => $classes->id]);
            }

            $classSchedule->days = $day;
            $classSchedule->start_time = $st;
            $classSchedule->end_time = $et;
            $classSchedule->save();
        }

        return redirect()->back()->with('success', __('Class updated successfully.'));
    }

    public function destroy($id)
    {
        if (! \Auth::user()->can('delete class')) {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        $orgId = parentId();
        $resolvedId = $this->resolveId($id);
        $classes = Classes::where('parent_id', $orgId)->findOrFail($resolvedId);

        DB::transaction(function () use ($classes, $orgId) {
            ClassSchedule::where('parent_id', $orgId)->where('classes_id', $classes->id)->delete();
            ClassAssign::where('classes_id', $classes->id)->delete();
            $classes->delete();
        });

        return redirect()->route('classes.index')->with('success', __('Class deleted successfully.'));
    }

    public function scheduleDestroy(Request $request)
    {
        if (! empty($request->id)) {
            ClassSchedule::where('parent_id', parentId())->where('id', $request->id)->delete();
        }
        return 1;
    }

    public function userAssign($class_id, $user_type)
    {
        $orgId = parentId();
        $class = Classes::where('parent_id', $orgId)->findOrFail($class_id);
        $assigned = ClassAssign::where('classes_id', $class->id)->where('assign_type', $user_type)->pluck('assign_id');

        if ($user_type == 'trainee') {
            $user = 'Member';
            $users = User::where('parent_id', $orgId)
                ->whereNotIn('id', $assigned)
                ->where('type', 'trainee')
                ->get()
                ->mapWithKeys(function ($u) {
                    $detail = $u->traineeDetail;
                    $state = $detail ? $detail->lifecycleState()['label'] : 'Registered';
                    return [$u->id => "{$u->name} ({$state})"];
                });
        } else {
            $user = 'Coach';
            $users = User::where('parent_id', $orgId)
                ->whereNotIn('id', $assigned)
                ->where('type', 'trainer')
                ->pluck('name', 'id');
        }

        return view('classes.user_assign', compact('users', 'class_id', 'user_type', 'user', 'class'));
    }

    public function userAssignStore(Request $request, $class_id, $user_type)
    {
        $orgId = parentId();
        $class = Classes::where('parent_id', $orgId)->findOrFail($class_id);
        $requestedIds = array_unique(array_filter((array) $request->input('user', [])));

        if (empty($requestedIds)) {
            return redirect()->back()->with('error', __('Please select at least one person to assign.'));
        }

        $targetType = $user_type === 'trainee' ? 'trainee' : 'trainer';
        $validUserIds = User::where('parent_id', $orgId)
            ->where('type', $targetType)
            ->whereIn('id', $requestedIds)
            ->pluck('id')
            ->all();

        if (empty($validUserIds)) {
            return redirect()->back()->with('error', __('No valid records found for your organisation.'));
        }

        if ($targetType === 'trainee') {
            $currentCount = ClassAssign::where('classes_id', $class->id)->where('assign_type', 'trainee')->count();
            $alreadyAssigned = ClassAssign::where('classes_id', $class->id)
                ->where('assign_type', 'trainee')
                ->whereIn('assign_id', $validUserIds)
                ->pluck('assign_id')
                ->all();
            $newTraineeIds = array_values(array_diff($validUserIds, $alreadyAssigned));

            if ($class->capacity !== null && ($currentCount + count($newTraineeIds)) > $class->capacity) {
                $available = max(0, $class->capacity - $currentCount);
                return redirect()->back()->with('error', __('Class capacity exceeded. Only :avail spot(s) remaining.', ['avail' => $available]));
            }

            // Eligibility validation: prevent inactive or expired members unless override_eligibility is checked
            if (! $request->boolean('allow_unsubscribed')) {
                foreach ($newTraineeIds as $tid) {
                    $detail = TraineeDetail::where('parent_id', $orgId)->where('user_id', $tid)->first();
                    if ($detail && (int) $detail->status === 0) {
                        $mName = User::find($tid)?->name ?? 'Member';
                        return redirect()->back()->with('error', __('Cannot book inactive member (:name) into class.', ['name' => $mName]));
                    }
                    if ($detail && ! empty($detail->membership_expiry_date) && $detail->membership_expiry_date < date('Y-m-d')) {
                        $mName = User::find($tid)?->name ?? 'Member';
                        return redirect()->back()->with('error', __(':name has an expired membership. Renew their plan first or enable trial/drop-in override.', ['name' => $mName]));
                    }
                }
            }
            $validUserIds = $newTraineeIds;
        }

        DB::transaction(function () use ($orgId, $class, $targetType, $validUserIds) {
            $classFeeType = null;
            if ($targetType === 'trainee' && ($class->fees ?? 0) > 0) {
                $classFeeType = Type::firstOrCreate(
                    ['parent_id' => $orgId, 'title' => 'Class Fees'],
                    ['type' => 'invoice']
                );
            }

            foreach ($validUserIds as $userId) {
                ClassAssign::firstOrCreate([
                    'classes_id' => $class->id,
                    'assign_type' => $targetType,
                    'assign_id' => $userId,
                ]);

                if ($targetType === 'trainee' && $classFeeType) {
                    $alreadyInvoiced = InvoiceItem::whereHas('invoice', function ($q) use ($userId, $orgId) {
                        $q->where('parent_id', $orgId)->where('user_id', $userId);
                    })
                        ->where('description', 'LIKE', '%' . $class->title . '%')
                        ->exists();

                    if (! $alreadyInvoiced) {
                        $lastInvoiceId = Invoice::where('parent_id', $orgId)->orderByDesc('invoice_id')->value('invoice_id');
                        $nextInvoiceId = $lastInvoiceId ? ((int) $lastInvoiceId + 1) : 1;

                        $invoice = Invoice::create([
                            'invoice_id' => $nextInvoiceId,
                            'user_id' => $userId,
                            'invoice_date' => Carbon::now()->format('Y-m-d'),
                            'invoice_due_date' => Carbon::now()->addDays(7)->format('Y-m-d'),
                            'status' => 'unpaid',
                            'parent_id' => $orgId,
                        ]);

                        InvoiceItem::create([
                            'invoice_id' => $invoice->id,
                            'type_id' => $classFeeType->id,
                            'title' => $classFeeType->title,
                            'description' => 'Fee charged for joining class: ' . $class->title,
                            'amount' => $class->fees,
                        ]);
                    }
                }
            }
        });

        return redirect()->back()->with('success', $targetType === 'trainee'
            ? __('Member(s) booked into class successfully.')
            : __('Coach(es) assigned to class successfully.'));
    }

    public function userAssignRemove($id)
    {
        $assign = ClassAssign::findOrFail($id);
        Classes::where('parent_id', parentId())->findOrFail($assign->classes_id);
        $assign->delete();

        return redirect()->back()->with('success', __('Assignment removed.'));
    }

    protected function resolveId($id): int
    {
        if (is_numeric($id)) {
            return (int) $id;
        }
        try {
            return (int) Crypt::decrypt($id);
        } catch (DecryptException $e) {
            return (int) decrypt($id);
        }
    }
}
