<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\CouponHistory;
use App\Models\PackageTransaction;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Srmklive\PayPal\Services\PayPal as PayPalClient;

class PaymentController extends Controller
{
    public function paymentSettings()
    {
        $paymentSetting = subscriptionPaymentSettings();
        return $paymentSetting;
    }

    public function subscriptionBankTransfer(Request $request, $id)
    {
        $subscriptionId = decrypt($id);
        $validator = \Validator::make(
            $request->all(),
            [
                'payment_receipt' => 'required',
            ]
        );
        if ($validator->fails()) {
            $messages = $validator->getMessageBag();

            return redirect()->back()->with('error', $messages->first());
        }

        if (!empty($request->payment_receipt)) {
            $recieptFilenameWithExt = $request->file('payment_receipt')->getClientOriginalName();
            $recieptFilename = pathinfo($recieptFilenameWithExt, PATHINFO_FILENAME);
            $recieptExtension = $request->file('payment_receipt')->getClientOriginalExtension();
            $recieptFileName = $recieptFilename . '_' . time() . '.' . $recieptExtension;

            $dir = storage_path('upload/payment_receipt');
            $image_path = $dir . $recieptFilenameWithExt;


            if (!file_exists($dir)) {
                mkdir($dir, 0777, true);
            }
            $request->file('payment_receipt')->storeAs('upload/payment_receipt/', $recieptFileName);
            $data['receipt_url'] = $recieptFileName;
        }

        $coupon = $request->coupon;
        $subscription = Subscription::find($subscriptionId);

        $amount = Coupon::couponApply($subscriptionId, $coupon);
        $packageTransId = uniqid('', true);

        $data['holder_name'] = $request->name;
        $data['subscription_id'] = $subscription->id;
        $data['amount'] = $amount;
        $data['subscription_transactions_id'] = $packageTransId;
        $data['payment_type'] = 'Bank Transfer';
        $data['status'] = 'Pending';
        PackageTransaction::transactionData($data);

        if ($subscription->couponCheck() > 0 && !empty($request->coupon)) {
            $couhis['coupon'] = $request->coupon;
            $couhis['package'] = $subscription->id;
            CouponHistory::couponData($couhis);
        }
        return redirect()
            ->back()
            ->with('success', __('Subscription payment successfully completed.'));
    }

    public function subscriptionManualAssignPackage(Request $request, $id, $user_id)
    {
        if (\Auth::user()->type !== 'super admin') {
            return redirect()->back()->with('error', __('Permission denied.'));
        }

        try {
            $subscriptionId = decrypt($id);
        } catch (\Throwable $e) {
            $subscriptionId = (int) $id;
        }

        $subscription = Subscription::find($subscriptionId);
        $targetUser = \App\Models\User::find($user_id);

        if (! $subscription || ! $targetUser) {
            return redirect()->back()->with('error', __('Selected package or tenant account was not found.'));
        }

        $coupon = $request->coupon;
        $amount = ! empty($coupon) ? Coupon::couponApply($subscriptionId, $coupon) : (float) $subscription->package_amount;
        $packageTransId = uniqid('MAN_', true);

        $data['user_id'] = $targetUser->id;
        $data['holder_name'] = $request->name ?: $targetUser->name;
        $data['subscription_id'] = $subscription->id;
        $data['amount'] = $amount;
        $data['subscription_transactions_id'] = $packageTransId;
        $data['payment_type'] = 'Manually Assigned By Super Admin';
        $data['status'] = 'Success';
        $data['receipt_url'] = '';

        PackageTransaction::transactionData($data);
        $assignPlan = assignManuallySubscription($subscription->id, $targetUser->id, false);

        if (! ($assignPlan['is_success'] ?? false)) {
            return redirect()->back()->with('error', $assignPlan['error'] ?? __('Unable to assign package.'));
        }

        $expiryText = ! empty($assignPlan['expire_date'])
            ? __('Valid until :date.', ['date' => $assignPlan['expire_date']])
            : __('Unlimited validity.');

        return redirect()
            ->back()
            ->with('success', __(':plan activated for :user. :expiry', [
                'plan' => $subscription->title,
                'user' => $targetUser->name,
                'expiry' => $expiryText,
            ]));
    }

    public function subscriptionBankTransferAction($id, $status)
    {
        $order = PackageTransaction::find($id);
        if ($status == 'accept') {
            $subscription = Subscription::find($order->subscription_id);
            $assignPlan = assignManuallySubscription($subscription->id, $order->user_id);
            if (!empty($order)) {
                $order->payment_status = 'Success';
                $order->save();
            }
        } else {

            $order->payment_status = 'Reject';
            $order->save();

            $couponHistory = CouponHistory::where('package', $id)->where('user_id', $order->user_id)->latest()->first();
            if (!empty($couponHistory)) {
                $couponHistory->delete();
            }
        }

        return redirect()
            ->back()
            ->with('success', __('Subscription payment status is ' . $status));
    }
    public function subscriptionPaypal(Request $request, $id)
    {

        $subscriptionId = decrypt($id);
        $price = Coupon::couponApply($subscriptionId, $request->coupon);
        $paypalSetting = $this->paymentSettings();

        if ($paypalSetting['paypal_mode'] == 'live') {
            config([
                'paypal.live.client_id' => isset($paypalSetting['paypal_client_id']) ? $paypalSetting['paypal_client_id'] : '',
                'paypal.live.client_secret' => isset($paypalSetting['paypal_secret_key']) ? $paypalSetting['paypal_secret_key'] : '',
                'paypal.mode' => isset($paypalSetting['paypal_mode']) ? $paypalSetting['paypal_mode'] : '',
                'paypal.currency' => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
            ]);
        } else {
            config([
                'paypal.sandbox.client_id' => isset($paypalSetting['paypal_client_id']) ? $paypalSetting['paypal_client_id'] : '',
                'paypal.sandbox.client_secret' => isset($paypalSetting['paypal_secret_key']) ? $paypalSetting['paypal_secret_key'] : '',
                'paypal.mode' => isset($paypalSetting['paypal_mode']) ? $paypalSetting['paypal_mode'] : '',
                'paypal.currency' => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
            ]);
        }

        try {
            $provider = new PayPalClient;
            $provider->setApiCredentials(config('paypal'));

            $token = $provider->getAccessToken();

            $response = $provider->createOrder([
                "intent" => "CAPTURE",
                "application_context" => [
                    "return_url" => route('subscription.paypal.status', [$subscriptionId, 'success'], ['coupon' => $request->coupon]),
                    "cancel_url" => route('subscription.paypal.status', [$subscriptionId, 'cancel'], ['coupon' => $request->coupon]),
                ],
                "purchase_units" => [
                    0 => [
                        "amount" => [
                            "currency_code" => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
                            "value" => $price
                        ]
                    ]
                ]
            ]);
            if (isset($response['id']) && $response['id'] != null) {
                // redirect to approve href
                foreach ($response['links'] as $links) {
                    if ($links['rel'] == 'approve') {
                        return redirect()->away($links['href']);
                    }
                }
                return redirect()
                    ->back()
                    ->with('error', 'Something went wrong.');
            } else {
                return redirect()
                    ->back()
                    ->with('error', $response['message'] ?? 'Something went wrong.');
            }
        } catch (\Exception $exception) {
            return redirect()
                ->back()
                ->with('error', $exception->getMessage());
        }
    }

    public function subscriptionPaypalStatus(Request $request, $subscriptionId, $status)
    {
        if ($status == 'success') {

            $paypalSetting = $this->paymentSettings();

            if ($paypalSetting['paypal_mode'] == 'live') {
                config([
                    'paypal.live.client_id' => isset($paypalSetting['paypal_client_id']) ? $paypalSetting['paypal_client_id'] : '',
                    'paypal.live.client_secret' => isset($paypalSetting['paypal_secret_key']) ? $paypalSetting['paypal_secret_key'] : '',
                    'paypal.mode' => isset($paypalSetting['paypal_mode']) ? $paypalSetting['paypal_mode'] : '',
                    'paypal.currency' => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
                ]);
            } else {
                config([
                    'paypal.sandbox.client_id' => isset($paypalSetting['paypal_client_id']) ? $paypalSetting['paypal_client_id'] : '',
                    'paypal.sandbox.client_secret' => isset($paypalSetting['paypal_secret_key']) ? $paypalSetting['paypal_secret_key'] : '',
                    'paypal.mode' => isset($paypalSetting['paypal_mode']) ? $paypalSetting['paypal_mode'] : '',
                    'paypal.currency' => isset($paypalSetting['CURRENCY']) ? $paypalSetting['CURRENCY'] : '',
                ]);
            }

            $provider = new PayPalClient;
            $provider->setApiCredentials(config('paypal'));
            $provider->getAccessToken();
            $response = $provider->capturePaymentOrder($request['token']);
            if (isset($response['status']) && $response['status'] == 'COMPLETED') {
                $coupon = $request->coupon;
                $subscription = Subscription::find($subscriptionId);
                $amount = Coupon::couponApply($subscriptionId, $coupon);
                $packageTransId = uniqid('', true);

                $data['holder_name'] = $request->name;
                $data['subscription_id'] = $subscription->id;
                $data['amount'] = $amount;
                $data['subscription_transactions_id'] = $packageTransId;
                $data['payment_type'] = 'Paypal';
                PackageTransaction::transactionData($data);

                if ($subscription->couponCheck() > 0 && !empty($request->coupon)) {
                    $couhis['coupon'] = $request->coupon;
                    $couhis['package'] = $subscription->id;
                    CouponHistory::couponData($couhis);
                }

                assignSubscription($subscription->id);

                return redirect()
                    ->back()
                    ->with('success', __('Subscription payment successfully completed.'));
            } else {
                return redirect()
                    ->back()
                    ->with('error', $response['message'] ?? __('Something went wrong.'));
            }
        } else {
            return redirect()
                ->back()
                ->with('error', __('Transaction failed.'));
        }
    }
    public function subscriptionFlutterwave(Request $request, $subscription_id, $txRef)
    {
        $subscriptionId = Crypt::decrypt($subscription_id);
        $subscription = Subscription::find($subscriptionId);
        $this->subscriptionData = $subscription;

        $paymentSetting = $this->paymentSettings();
        $result    = array();

        $coupon = $request->coupon;
        $amount = Coupon::couponApply($subscriptionId, $coupon);
        if ($subscription) {
            try {
                $detail = array(
                    'txref' => $txRef,
                    'SECKEY' => $paymentSetting['flutterwave_secret_key'],
                );
                $URL = "https://api.ravepay.co/flwv3-pug/getpaidx/api/v2/verify";
                $headersData = array('Content-Type' => 'application/json');
                $bodyData = \Unirest\Request\Body::json($detail);

                $responseData = \Unirest\Request::post($URL, $headersData, $bodyData);
                if (!empty($responseData)) {
                    $responseData = json_decode($responseData->raw_body, true);
                }

                if (isset($responseData['status']) && $responseData['status'] == 'success') {
                    $packageTransId = uniqid('', true);
                    $data['holder_name'] = $request->name;
                    $data['subscription_id'] = $subscription->id;
                    $data['amount'] = $amount;
                    $data['subscription_transactions_id'] = $packageTransId;
                    $data['payment_type'] = 'Futterwave';
                    PackageTransaction::transactionData($data);

                    if ($subscription->couponCheck() > 0 && !empty($request->coupon)) {
                        $couhis['coupon'] = $request->coupon;
                        $couhis['package'] = $subscription->id;
                        CouponHistory::couponData($couhis);
                    }
                    assignSubscription($subscription->id);

                    return redirect()
                        ->back()
                        ->with('success', __('Subscription payment successfully completed.'));
                } else {
                    return redirect()
                        ->back()
                        ->with('error', $responseData['message'] ?? __('Something went wrong.'));
                }
            } catch (\Exception  $e) {
                return redirect()
                    ->back()
                    ->with('error', $e->getMessage());
            }
        }
    }
    public function PaystackpaymentConfig()
    {
        $payment_setting = settings(1);
        $this->secret_key = isset($payment_setting['paystack_secret_key']) ? $payment_setting['paystack_secret_key'] : '';
        $this->public_key = isset($payment_setting['paystack_public_key']) ? $payment_setting['paystack_public_key'] : '';
        $this->is_enabled = isset($payment_setting['paystack_payment']) ? $payment_setting['paystack_payment'] : 'off';
        $this->currency = isset($payment_setting['CURRENCY']) ? $payment_setting['CURRENCY'] : 'off';
    }

    public function subscriptionPayWithPaystack(Request $request)
    {
        $payment = $this->PaystackpaymentConfig();
        $planID    = \Illuminate\Support\Facades\Crypt::decrypt($request->plan_id);
        $plan      = Subscription::find($planID);
        $authuser  = \Auth::user();
        $coupon = $request->coupon;
        $coupon_id = $request->coupon;
        if ($plan) {
            $price = Coupon::couponApply($planID, $coupon);
            if ($price <= 0) {

                $subscription = Subscription::find($planID);
                $packageTransId = uniqid('', true);

                $data['holder_name'] = $request->name;
                $data['subscription_id'] = $subscription->id;
                $data['amount'] = $price;
                $data['subscription_transactions_id'] = $packageTransId;
                $data['payment_type'] = 'Paystack';
                PackageTransaction::transactionData($data);

                if ($subscription->couponCheck() > 0 && !empty($request->coupon)) {
                    $couhis['coupon'] = $request->coupon;
                    $couhis['package'] = $subscription->id;
                    CouponHistory::couponData($couhis);
                }

                assignSubscription($subscription->id);
                $res['msg']  = __("Subscription successfully upgraded.");
                $res['flag'] = 2;
                return $res;
            }
            $res_data['email']       = \Auth::user()->email;
            $res_data['total_price'] = $price;
            $res_data['currency']    = $this->currency;
            $res_data['flag']        = 1;
            $res_data['coupon']      = $coupon_id;
            return $res_data;
        } else {
            return redirect()->route('subscriptions.index')->with('error', __('Subscription is deleted.'));
        }
    }
        
    public function getsubscriptionsPaymentStatus(Request $request, $pay_id, $plan)
    {
        $payment = $this->PaystackpaymentConfig();
        $planID  = \Illuminate\Support\Facades\Crypt::decrypt($plan);
        $plan    = Subscription::find($planID);
        $user    = \Auth::user();
        $result  = array();


        if ($plan) {
            try {
                $orderID = strtoupper(str_replace('.', '', uniqid('', true)));

                //The parameter after verify/ is the transaction reference to be verified
                $url = "https://api.paystack.co/transaction/verify/$pay_id";
                $ch  = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt(
                    $ch,
                    CURLOPT_HTTPHEADER,
                    [
                        'Authorization: Bearer ' . $this->secret_key,
                    ]
                );
                $responce = curl_exec($ch);
                curl_close($ch);
                if ($responce) {
                    $result = json_decode($responce, true);
                }

                if (isset($result['status']) && $result['status'] == true) {
                    $status = $result['data']['status'];

                    $price = Coupon::couponApply($planID, $request->coupon_id);
                    $subscription = Subscription::find($planID);
                    $packageTransId = uniqid('', true);

                    $data['holder_name'] = $request->name;
                    $data['subscription_id'] = $subscription->id;
                    $data['amount'] = $price;
                    $data['subscription_transactions_id'] = $packageTransId;
                    $data['payment_type'] = 'Paystack';
                    PackageTransaction::transactionData($data);

                    if ($subscription->couponCheck() > 0 && !empty($request->coupon)) {
                        $couhis['coupon'] = $request->coupon;
                        $couhis['package'] = $subscription->id;
                        CouponHistory::couponData($couhis);
                    }

                    $assignPlan = assignSubscription($subscription->id);

                    if ($assignPlan['is_success']) {
                        return redirect()->route('subscriptions.index')->with('success', __('Subscriptions activated Successfully.'));
                    } else {
                        return redirect()->route('subscriptions.index')->with('error', $assignPlan['error']);
                    }
                } else {
                    return redirect()->back()->with('error', __('Transaction Unsuccesfull'));
                }
            } catch (\Exception $e) {
                return redirect()->route('subscriptions.index')->with('error', __('Transaction has been failed.'));
            }
        } else {
            return redirect()->route('subscriptions.index')->with('error', __('Subscriptions is deleted.'));
        }
    }

    /**
     * Create a verified Razorpay Order for self-serve vendor subscription checkout.
     */
    public function subscriptionRazorpayOrder(Request $request)
    {
        $settings = $this->paymentSettings();
        if (
            ($settings['razorpay_payment'] ?? 'off') !== 'on'
            || empty($settings['razorpay_key_id'])
            || empty($settings['razorpay_key_secret'])
        ) {
            return response()->json([
                'status' => 'error',
                'message' => __('Razorpay payment is not configured by the administrator.'),
            ], 422);
        }

        try {
            $planId = \Illuminate\Support\Facades\Crypt::decrypt($request->plan_id);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => __('Invalid subscription plan.')], 422);
        }

        $subscription = Subscription::find($planId);
        if (! $subscription) {
            return response()->json(['status' => 'error', 'message' => __('Subscription plan not found.')], 404);
        }

        $couponCode = trim((string) ($request->coupon ?? ''));
        $amount = (float) Coupon::couponApply($planId, $couponCode);

        // Handle 100% coupon discount (zero-amount activation)
        if ($amount <= 0) {
            $data = [
                'holder_name' => \Auth::user()->name,
                'subscription_id' => $subscription->id,
                'amount' => 0,
                'subscription_transactions_id' => 'RZP_FREE_' . strtoupper(uniqid()),
                'payment_type' => 'Razorpay',
                'status' => 'Success',
            ];
            PackageTransaction::transactionData($data);

            if ($subscription->couponCheck() > 0 && $couponCode !== '') {
                CouponHistory::couponData([
                    'coupon' => $couponCode,
                    'package' => $subscription->id,
                ]);
            }

            assignSubscription($subscription->id);

            return response()->json([
                'status' => 'free',
                'message' => __('Subscription activated successfully.'),
                'redirect' => route('subscriptions.index'),
            ]);
        }

        $currency = strtoupper(trim((string) ($settings['CURRENCY'] ?? 'INR')));
        if ($currency === '' || strlen($currency) !== 3) {
            $currency = 'INR';
        }
        $amountPaise = (int) round($amount * 100);
        $receipt = 'sub_' . $subscription->id . '_' . \Auth::id() . '_' . time();

        try {
            $response = \Illuminate\Support\Facades\Http::withBasicAuth(
                $settings['razorpay_key_id'],
                $settings['razorpay_key_secret']
            )
                ->timeout(20)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amountPaise,
                    'currency' => $currency,
                    'receipt' => $receipt,
                    'notes' => [
                        'subscription_id' => (string) $subscription->id,
                        'user_id' => (string) \Auth::id(),
                        'plan_title' => (string) $subscription->title,
                    ],
                ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => __('Unable to connect to Razorpay. Please try again.'),
            ], 502);
        }

        if (! $response->successful() || empty($response->json('id'))) {
            $errMsg = $response->json('error.description') ?? __('Razorpay order creation failed.');
            return response()->json(['status' => 'error', 'message' => $errMsg], 422);
        }

        $orderId = $response->json('id');

        session([
            'razorpay_pending_order' => [
                'order_id' => $orderId,
                'subscription_id' => $subscription->id,
                'amount' => $amount,
                'coupon' => $couponCode,
                'user_id' => \Auth::id(),
            ],
        ]);

        return response()->json([
            'status' => 'order_created',
            'key_id' => $settings['razorpay_key_id'],
            'order_id' => $orderId,
            'amount' => $amountPaise,
            'currency' => $currency,
            'plan_title' => $subscription->title,
            'user_name' => \Auth::user()->name,
            'user_email' => \Auth::user()->email,
            'user_phone' => \Auth::user()->phone_number ?? '',
        ]);
    }

    /**
     * Verify Razorpay HMAC-SHA256 signature and activate the vendor subscription immediately.
     */
    public function subscriptionRazorpayVerify(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
            'plan_id' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'message' => $validator->errors()->first()], 422);
        }

        $settings = $this->paymentSettings();
        $keySecret = (string) ($settings['razorpay_key_secret'] ?? '');
        if ($keySecret === '') {
            return response()->json(['status' => 'error', 'message' => __('Razorpay secret is not configured.')], 422);
        }

        $orderId = (string) $request->razorpay_order_id;
        $paymentId = (string) $request->razorpay_payment_id;
        $signature = (string) $request->razorpay_signature;

        $expectedSignature = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json(['status' => 'error', 'message' => __('Payment signature verification failed.')], 422);
        }

        try {
            $planId = \Illuminate\Support\Facades\Crypt::decrypt($request->plan_id);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => __('Invalid subscription plan.')], 422);
        }

        $subscription = Subscription::find($planId);
        if (! $subscription) {
            return response()->json(['status' => 'error', 'message' => __('Subscription plan not found.')], 404);
        }

        // Prevent replay / duplicate crediting of the same Razorpay payment ID
        if (PackageTransaction::where('subscription_transactions_id', $paymentId)->exists()) {
            return response()->json([
                'status' => 'success',
                'message' => __('Subscription is already activated for this payment.'),
                'redirect' => route('subscriptions.index'),
            ]);
        }

        $pending = session('razorpay_pending_order', []);
        $couponCode = trim((string) ($request->coupon ?? ($pending['coupon'] ?? '')));
        $amount = isset($pending['order_id']) && $pending['order_id'] === $orderId
            ? (float) $pending['amount']
            : (float) Coupon::couponApply($planId, $couponCode);

        $data = [
            'holder_name' => \Auth::user()->name,
            'subscription_id' => $subscription->id,
            'amount' => $amount,
            'subscription_transactions_id' => $paymentId,
            'payment_type' => 'Razorpay',
            'status' => 'Success',
        ];
        PackageTransaction::transactionData($data);

        if ($subscription->couponCheck() > 0 && $couponCode !== '') {
            CouponHistory::couponData([
                'coupon' => $couponCode,
                'package' => $subscription->id,
            ]);
        }

        $assignPlan = assignSubscription($subscription->id);
        session()->forget('razorpay_pending_order');

        if (! empty($assignPlan['is_success'])) {
            return response()->json([
                'status' => 'success',
                'message' => __('Payment successful! Your subscription is now active.'),
                'redirect' => route('subscriptions.index'),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => $assignPlan['error'] ?? __('Unable to activate subscription.'),
        ], 422);
    }
}
