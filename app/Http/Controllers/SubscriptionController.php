<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\CouponHistory;
use App\Models\PackageTransaction;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Stripe;

class SubscriptionController extends Controller
{

    public function index()
    {
        if (\Auth::user()->can('manage pricing packages')) {
            if (\Auth::user()->type === 'super admin') {
                $subscriptions = Subscription::get();
            } else {
                $currentPlanId = (int) (\Auth::user()->subscription ?? 0);
                $subscriptions = Subscription::where(function ($q) use ($currentPlanId) {
                    $q->where('is_public', true);
                    if ($currentPlanId > 0) {
                        $q->orWhere('id', $currentPlanId);
                    }
                })->get();
            }

            return view('subscription.index', compact('subscriptions'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function create()
    {
        $intervals = Subscription::$intervals;

        return view('subscription.create', compact('intervals'));
    }


    public function store(Request $request)
    {
        if (\Auth::user()->type === 'super admin' || \Auth::user()->can('create pricing packages')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required|string|max:255',
                    'package_amount' => 'required|numeric|min:0',
                    'interval' => 'required|string',
                    'trial_days' => 'nullable|integer|min:0|max:365',
                    'user_limit' => 'required|integer|min:0',
                    'trainer_limit' => 'required|integer|min:0',
                    'trainee_limit' => 'required|integer|min:0',
                    'outlet_limit' => 'nullable|integer|min:0',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }

            $subscription = new Subscription();
            $subscription->title = $request->title;
            $subscription->interval = $request->interval;
            $subscription->trial_days = max(0, (int) ($request->trial_days ?? 0));
            $subscription->package_amount = (float) $request->package_amount;
            $subscription->user_limit = max(0, (int) $request->user_limit);
            $subscription->trainer_limit = max(0, (int) $request->trainer_limit);
            $subscription->trainee_limit = max(0, (int) $request->trainee_limit);
            $subscription->outlet_limit = max(0, (int) ($request->outlet_limit ?? 0));
            $subscription->biometric_device_limit = max(0, (int) ($request->biometric_device_limit ?? 0));
            $subscription->is_public = $request->boolean('is_public', true);
            foreach (array_keys(Subscription::featureCatalog()) as $featureKey) {
                $subscription->{$featureKey} = $request->boolean($featureKey) ? 1 : 0;
            }
            $subscription->save();

            return redirect()->route('subscriptions.index')->with('success', __('Subscription successfully created.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function show($ids)
    {
        if (\Auth::user()->can('buy pricing packages')) {
            $id = Crypt::decrypt($ids);
            $subscription = Subscription::find($id);
            $settings = subscriptionPaymentSettings();

            return view('subscription.show', compact('subscription', 'settings'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function edit($id)
    {
        $id = Crypt::decrypt($id);
        $subscription = Subscription::find($id);
        $intervals = Subscription::$intervals;

        return view('subscription.edit', compact('intervals', 'subscription'));
    }


    public function update(Request $request, Subscription $subscription)
    {

        if (\Auth::user()->type === 'super admin' || \Auth::user()->can('edit pricing packages')) {
            $validator = \Validator::make(
                $request->all(),
                [
                    'title' => 'required|string|max:255',
                    'package_amount' => 'required|numeric|min:0',
                    'interval' => 'required|string',
                    'trial_days' => 'nullable|integer|min:0|max:365',
                    'user_limit' => 'required|integer|min:0',
                    'trainer_limit' => 'required|integer|min:0',
                    'trainee_limit' => 'required|integer|min:0',
                    'outlet_limit' => 'nullable|integer|min:0',
                ]
            );
            if ($validator->fails()) {
                $messages = $validator->getMessageBag();

                return redirect()->back()->with('error', $messages->first());
            }

            $subscription->title = $request->title;
            $subscription->interval = $request->interval;
            $subscription->trial_days = max(0, (int) ($request->trial_days ?? 0));
            $subscription->package_amount = (float) $request->package_amount;
            $subscription->user_limit = max(0, (int) $request->user_limit);
            $subscription->trainer_limit = max(0, (int) $request->trainer_limit);
            $subscription->trainee_limit = max(0, (int) $request->trainee_limit);
            $subscription->outlet_limit = max(0, (int) ($request->outlet_limit ?? 0));
            $subscription->biometric_device_limit = max(0, (int) ($request->biometric_device_limit ?? 0));
            $subscription->is_public = $request->boolean('is_public', true);
            foreach (array_keys(Subscription::featureCatalog()) as $featureKey) {
                $subscription->{$featureKey} = $request->boolean($featureKey) ? 1 : 0;
            }
            $subscription->save();

            return redirect()->route('subscriptions.index')->with('success', __('Subscription successfully updated.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }


    public function destroy($id)
    {
        if (\Auth::user()->can('delete pricing packages')) {

            $id = Crypt::decrypt($id);
            $subscription = Subscription::find($id);
            $subscription->delete();

            return redirect()->route('subscriptions.index')->with('success', __('Subscription successfully deleted.'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function transaction()
    {
        if (\Auth::user()->can('manage pricing transation')) {
            if (\Auth::user()->type == 'super admin') {
                $transactions = PackageTransaction::orderBy('created_at', 'DESC')->get();
            } else {
                $transactions = PackageTransaction::where('user_id', \Auth::user()->id)->orderBy('created_at', 'DESC')->get();
            }
            $settings = settings();
            return view('subscription.transaction', compact('transactions', 'settings'));
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }
    }

    public function stripePayment(Request $request, $ids)
    {
        if (\Auth::user()->can('buy pricing packages')) {
            $settings = subscriptionPaymentSettings();
            $authUser = \Auth::user();
            $id = \Illuminate\Support\Facades\Crypt::decrypt($ids);
            $subscription = Subscription::find($id);
            if ($subscription) {
                try {
                    $amount = Coupon::couponApply($id, $request->coupon);
                    $packageTransId = uniqid('', true);
                    if ($amount > 0) {
                        Stripe\Stripe::setApiKey($settings['STRIPE_SECRET']);
                        $data = Stripe\Charge::create(
                            [
                                "amount" => 100 * $amount,
                                "currency" => $settings['CURRENCY'],
                                "source" => $request->stripeToken,
                                "description" => " Subscription - " . $subscription->name,
                                "metadata" => ["package_transaction_id" => $packageTransId],
                            ]
                        );
                    } else {
                        $data['amount_refunded'] = 0;
                        $data['failure_code'] = '';
                        $data['paid'] = 1;
                        $data['captured'] = 1;
                        $data['status'] = 'succeeded';
                    }

                    if ($data['amount_refunded'] == 0 && empty($data['failure_code']) && $data['paid'] == 1 && $data['captured'] == 1) {

                        if ($data['status'] == 'succeeded') {
                            $data['holder_name'] = $request->name;
                            $data['subscription_id'] = $subscription->id;
                            $data['amount'] = $amount;
                            $data['subscription_transactions_id'] = $packageTransId;
                            $data['payment_type'] = 'Stripe';
                            PackageTransaction::transactionData($data);

                            if ($subscription->couponCheck() > 0 && !empty($request->coupon)) {
                                $couhis['coupon'] = $request->coupon;
                                $couhis['package'] = $subscription->id;
                                CouponHistory::couponData($couhis);
                            }

                            $assignPlan = assignSubscription($subscription->id);
                            if ($assignPlan['is_success']) {
                                return redirect()->route('subscriptions.index')->with('success', __('Subscription activate successfully.'));
                            } else {
                                return redirect()->route('subscriptions.index')->with('error', __($assignPlan['error']));
                            }
                        } else {
                            return redirect()->route('subscriptions.index')->with('error', __('Your payment failed.'));
                        }
                    } else {
                        return redirect()->route('subscriptions.index')->with('error', __('Transaction failed.'));
                    }
                } catch (\Exception $e) {
                    return redirect()->route('subscriptions.index')->with('error', __($e->getMessage()));
                }
            } else {
                return redirect()->route('subscriptions.index')->with('error', __('Subscription is not found.'));
            }
        } else {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

    }
}
