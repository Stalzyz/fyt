<?php

namespace App\Http\Controllers;

use App\Models\Classes;
use App\Models\Contact;
use App\Models\Custom;
use App\Models\Expense;
use App\Models\FAQ;
use App\Models\HomePage;
use App\Models\InvoicePayment;
use App\Models\NoticeBoard;
use App\Models\PackageTransaction;
use App\Models\Page;
use App\Models\Subscription;
use App\Models\Support;
use App\Models\TraineeDetail;
use App\Models\User;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function index()
    {
        if (\Auth::check()) {
            if (\Auth::user()->type == 'super admin') {
                $result['totalOrganization'] = User::where('type', 'owner')->count();
                $result['totalSubscription'] = Subscription::count();
                $result['totalTransaction'] = PackageTransaction::count();
                $result['totalIncome'] = PackageTransaction::sum('amount');
                $result['totalNote'] = NoticeBoard::where('parent_id', parentId())->count();
                $result['totalContact'] = Contact::where('parent_id', parentId())->count();

                $result['organizationByMonth'] = $this->organizationByMonth();
                $result['paymentByMonth'] = $this->paymentByMonth();

                return view('dashboard.super_admin', compact('result'));
            } elseif (\Auth::user()->type == 'trainer') {
                $orgId = parentId();
                $coachId = \Auth::user()->id;
                $assignedClassIds = \App\Models\ClassAssign::where('assign_type', 'trainer')
                    ->where('assign_id', $coachId)
                    ->pluck('classes_id');
                $assignedClasses = Classes::where('parent_id', $orgId)->whereIn('id', $assignedClassIds)->get();

                $result['totalTrainee'] = TraineeDetail::where('parent_id', $orgId)->where('trainer_assign', $coachId)->count();
                $result['totalClass'] = $assignedClasses->count();
                $result['totalNote'] = NoticeBoard::where('parent_id', $orgId)->count();
                $result['totalContact'] = Contact::where('parent_id', $orgId)->count();
                return view('dashboard.trainer', compact('result', 'assignedClasses'));
            } elseif (\Auth::user()->type == 'trainee') {
                $orgId = parentId();
                $memberId = \Auth::user()->id;
                $traineeDetail = \Auth::user()->traineeDetail;
                $coachUser = (! empty($traineeDetail) && ! empty($traineeDetail->trainer_assign))
                    ? User::where('parent_id', $orgId)->find($traineeDetail->trainer_assign)
                    : null;
                $enrolledClassIds = \App\Models\ClassAssign::where('assign_type', 'trainee')
                    ->where('assign_id', $memberId)
                    ->pluck('classes_id');
                $enrolledClasses = Classes::where('parent_id', $orgId)->whereIn('id', $enrolledClassIds)->get();

                $result['assignTrainer'] = $coachUser ? $coachUser->name : __('Unassigned');
                $result['totalClass'] = $enrolledClasses->count();
                $result['attendanceCount'] = \App\Models\Attendance::where('parent_id', $orgId)->where('user_id', $memberId)->count();
                $result['openInvoicesCount'] = \App\Models\Invoice::where('parent_id', $orgId)
                    ->where('user_id', $memberId)
                    ->whereIn('status', ['unpaid', 'partial_paid'])
                    ->count();
                $result['totalNote'] = NoticeBoard::where('parent_id', $orgId)->count();
                $result['totalContact'] = Contact::where('parent_id', $orgId)->count();
                return view('dashboard.trainee', compact('result', 'traineeDetail', 'enrolledClasses'));
            } else {
                $result['totalTrainer'] = User::where('parent_id', parentId())->where('type', 'trainer')->count();
                $result['totalTrainee'] = User::where('parent_id', parentId())->where('type', 'trainee')->count();
                $result['todayIncome'] = InvoicePayment::where('parent_id', parentId())->where('payment_date', date('Y-m-d'))->sum('amount');
                $result['todayExpense'] = Expense::where('parent_id', parentId())->where('date', date('Y-m-d'))->sum('amount');

                // Fetch monthly data
                $result['organizationByMonth'] = $this->incomeByMonth();
                $result['paymentByMonth'] = $this->paymentByMonth();
                $setupChecklist = app(\App\Services\SetupChecklistService::class)->evaluate((int) parentId());

                return view('dashboard.index', compact('result', 'setupChecklist'));
            }
        } else {
            if (!file_exists(setup())) {
                header('location:install');
                die;
            } else {

                $landingPage = getSettingsValByName('landing_page');
                if ($landingPage == 'on') {
                    $subscriptions = Subscription::where('is_public', true)->get();
                    $menus = Page::where('enabled', 1)->get();
                    $FAQs = FAQ::where('enabled', 1)->get();
                    return view('layouts.landing', compact('subscriptions', 'menus', 'FAQs'));
                } else {
                    return redirect()->route('login');
                }
            }

        }

    }

    public function organizationByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $organization = [];
        while ($currentdate <= $end) {
            $organization['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $organization['data'][] = User::where('type', 'owner')->whereMonth('created_at', $month)->whereYear('created_at', $year)->count();
            $currentdate = strtotime('+1 month', $currentdate);
        }


        return $organization;

    }

    public function paymentByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $payment = [];
        while ($currentdate <= $end) {
            $payment['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $payment['data'][] = PackageTransaction::whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('amount');
            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;

    }

    public function incomeByMonth()
    {
        $start = strtotime(date('Y-01'));
        $end = strtotime(date('Y-12'));

        $currentdate = $start;

        $payment = [];
        while ($currentdate <= $end) {
            $payment['label'][] = date('M-Y', $currentdate);

            $month = date('m', $currentdate);
            $year = date('Y', $currentdate);
            $payment['income'][] = InvoicePayment::where('parent_id', parentId())->whereMonth('payment_date', $month)->whereYear('payment_date', $year)->sum('amount');
            $payment['expense'][] = Expense::where('parent_id', parentId())->whereMonth('date', $month)->whereYear('date', $year)->sum('amount');
            $currentdate = strtotime('+1 month', $currentdate);
        }

        return $payment;

    }

}
