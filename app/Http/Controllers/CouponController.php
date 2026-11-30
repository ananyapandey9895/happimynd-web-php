<?php

namespace App\Http\Controllers;

use App\Http\Requests\CouponSaveRequest;
use App\Jobs\CouponEmailJob;
use App\Models\Coupon;
use App\Models\CouponPlan;
use App\Models\CouponReceipt;
use App\Models\Plan;
use App\Models\Setting;
use App\Services\CouponEmailService;
use App\Services\CouponService;
use App\Services\FileService;
use App\Services\SendGridMailService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CouponController extends Controller
{
    private $couponService;

    public function __construct(CouponService $couponService)
    {
        $this->couponService = $couponService;
    }

    public function verifyCoupon(Request $request)
    {
        if (isset($request['code']) && isset($request['plan_id'])) {
            $response = $this->couponService->verifyCoupon($request['code'], $request['plan_id']);
            if (!$response['error']) {
                $couponPlans = Coupon::where('code', $request['code'])->with('couponPlan.plan')->first()->couponPlan->pluck('plan.id')->toArray();
                $plans = Plan::whereIn('id', $request['plan_id'])->get();
                $coupon_plans = Plan::whereIn('id', $couponPlans)->with('package')->get();
                $plan_to_be_applied = [];
                $plan_to_be_applied_ids = [];

                foreach ($coupon_plans as $coupon_plan) {
                    array_push($plan_to_be_applied, [
                        'plan_id' => $coupon_plan->id, 'package_name' => $coupon_plan->package->name, 'price' => $coupon_plan->getSellingPrice(),
                        'discounted_price' => $coupon_plan->getCouponDiscountPrice($response['discount'])
                    ]);
                    array_push($plan_to_be_applied_ids, $coupon_plan->id);
                }
                $data = [];
                foreach ($plans as $plan) {
                    array_push(
                        $data,
                        [
                            'plan_id' => $plan->id,
                            'price' => $plan->getSellingPrice(),
                            'discounted_price' => (in_array($plan->id, $couponPlans)) ? $plan->getCouponDiscountPrice($response['discount']) : $plan->getSellingPrice(),
                            'discount_applied' => in_array($plan->id, $couponPlans),
                            'is_psychologist' => $plan->package->name == "HappiTALK",
                        ]
                    );
                }
                $response['msg'] = ['plans' => $data, 'coupon_plan' => $plan_to_be_applied, 'coupon_plan_ids' => $plan_to_be_applied_ids];
            }
            return $response;
        }
    }

    // Email a coupon to a list of people (Excel/CSV), like HappiMynd codes in Generate Codes.
    // Emails go out through the SendGrid API (see SendGridMailService).
    public function showCouponEmailForm($id)
    {
        $coupon = Coupon::findOrFail($id);
        return view('Backend.coupon.email')
            ->with('coupon', $coupon)
            ->with('sendGridConfigured', SendGridMailService::isConfigured())
            ->with('defaultSubject', old('email_subject', CouponEmailService::DEFAULT_SUBJECT))
            ->with('defaultBody', old('email_body', CouponEmailService::DEFAULT_BODY))
            ->with('placeholders', CouponEmailService::PLACEHOLDERS);
    }

    public function sendCouponEmail(Request $request, $id, CouponEmailService $couponEmails)
    {
        $coupon = Coupon::findOrFail($id);

        $request->validate([
            'email_file'    => 'required|file|mimes:csv,txt,xlsx',
            'pdf_file'      => 'nullable|file|mimes:pdf|max:10240',
            'email_subject' => 'required|string|max:255',
            'email_body'    => 'required|string',
        ], [
            'email_file.required' => 'Please upload the Excel/CSV file with the email addresses.',
        ]);

        if (!SendGridMailService::isConfigured()) {
            return back()->withInput()->with('error', 'SendGrid is not set up: add SENDGRID_API_KEY and MAIL_FROM_ADDRESS to .env.');
        }
        if (!$coupon->status) {
            return back()->withInput()->with('error', 'This coupon is In-Active. Activate it before emailing it to users.');
        }
        if ($coupon->expired_at && $coupon->expired_at->isPast()) {
            return back()->withInput()->with('error', 'This coupon expired on ' . $coupon->expired_at->format('d M Y') . '. Extend it before emailing it to users.');
        }

        try {
            $result = $couponEmails->readRecipients($request->file('email_file'));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        if (empty($result['recipients'])) {
            return back()->withInput()->with('error', 'No valid email addresses were found in the file.');
        }

        $attachmentPath = $request->file('pdf_file') ? (new FileService())->getFilePath($request->file('pdf_file')) : null;

        foreach (array_chunk($result['recipients'], CouponEmailJob::BATCH_SIZE) as $batch) {
            dispatch(new CouponEmailJob($coupon->id, $batch, $request->input('email_subject'), $request->input('email_body'), $attachmentPath));
        }

        $message = 'Coupon ' . $coupon->code . ' is being emailed to ' . count($result['recipients']) . ' recipient(s).';
        if ($result['skipped']) {
            $message .= ' ' . $result['skipped'] . ' row(s) were skipped (invalid or duplicate email).';
        }
        return redirect()->route('admin.coupon.email', ['id' => $coupon->id])->with('success', $message);
    }

    public function showCoupons(Request $request)
    {
        // $coupons = Coupon::with('couponPlan' , 'couponReceipt')->get();
        $perPage = $request->get('per_page', 2000);
        $coupons = Coupon::with('couponPlan', 'couponReceipt')->latest()->paginate($perPage)
            ->appends($request->except('page'));
        
        // $coupons = Coupon::with('couponPlan')->with(['couponReceipt' => function ($query) {
        //     return $query->whereHas('receipt', function ($query) {
        //         return $query->where('status', 1);
        //     })->with('receipt');
        // }])->get();
        return view('Backend.coupon.all')
            ->with('coupons', $coupons);
    }

    public function showCouponsForm()
    {
        $plans = Plan::with('expertLevel', 'duration')->where('active', '=', '1')->get();
        $categorical_plans = array();
        $categorical_plans['uncategorized'] = array();
        foreach ($plans as $plan) {
            if ($plan->expertLevel) {
                $expert_level_name = $plan->expertLevel->name;
                if (isset($categorical_plans[$expert_level_name])) {
                    array_push($categorical_plans[$expert_level_name], $plan);
                } else {
                    $categorical_plans[$expert_level_name] = array();
                    array_push($categorical_plans[$expert_level_name], $plan);
                }
            } else {
                array_push($categorical_plans['uncategorized'], $plan);
            }
        }
        return view("Backend.coupon.add")
            ->with('categorical_plans', $categorical_plans)
            ->with('defaultValidityDays', Setting::couponDefaultValidityDays());
    }

    public function storeCoupons(CouponSaveRequest $request)
    {
        $request->validated();
        $coupon = new Coupon();
        if (isset($request['code']) && isset($request['discount_percent'])) {
            $coupon->code = $request['code'];
            $coupon->discount_percent =  $request['discount_percent'];
            if (isset($request['description'])) {
                $coupon->description = $request['description'];
            }
            if (isset($request['max_uses']) && $request['max_uses'] >= 0) {
                $coupon->max_uses = $request['max_uses'];
            }
            if (isset($request['status'])) {
                $coupon->status = $request['status'];
            }
            if (isset($request['ends_at'])) {
                $coupon->expired_at = $request['ends_at'];
            } else {
                // No date given: coupon expires after the admin-configured number of days (default 60)
                $coupon->expired_at = Carbon::now()->addDays(Setting::couponDefaultValidityDays());
            }

            $coupon->save();
            $applied_plan_ids = $request['plans'];
            foreach ($applied_plan_ids as $plan_id) {
                $active_plan = new CouponPlan();
                $active_plan->plan_id = $plan_id;
                $active_plan->coupon_id = $coupon->id;
                $active_plan->save();
            }
            return redirect()->back()->with('success', 'Coupon created Successfully to view <a href="' . route('admin.coupon.show') . '"> click here</a>. To email it to users <a href="' . route('admin.coupon.email', ['id' => $coupon->id]) . '">click here</a>');
        } else {
            return redirect()->back()->with('error', 'unable to create');
        }
    }

    public function editCoupons($id)
    {
        $coupon = Coupon::findOrFail($id);
        if ($coupon->is_all == '0') {
            $applied_plans = [];
            foreach ($coupon->couponPlan as $plan) {
                array_push($applied_plans, $plan->plan_id);
            }
            $coupon->applied_plans = $applied_plans;
        }
        $plans = Plan::with('expertLevel', 'duration')->where('active', '=', '1')->get();
        $categorical_plans = array();
        $categorical_plans['uncategorized'] = array();
        foreach ($plans as $plan) {
            if ($plan->expertLevel) {
                $expert_level_name = $plan->expertLevel->name;
                if (isset($categorical_plans[$expert_level_name])) {
                    array_push($categorical_plans[$expert_level_name], $plan);
                } else {
                    $categorical_plans[$expert_level_name] = array();
                    array_push($categorical_plans[$expert_level_name], $plan);
                }
            } else {
                array_push($categorical_plans['uncategorized'], $plan);
            }
        }
        if ($coupon->expired_at) {
            $coupon->expired_at = Carbon::parse($coupon->expired_at)->toDateString();
        }
        return view("Backend.coupon.edit")
            ->with('coupon', $coupon)
            ->with('categorical_plans', $categorical_plans);
    }

    public function updateCoupons(Request $request, $id)
    {
        $coupon = Coupon::find($id);
        if ($coupon && isset($request['code']) && isset($request['discount_percent'])) {
            $coupon->code = $request['code'];
            $coupon->discount_percent =  $request['discount_percent'];
            if (isset($request['description'])) {
                $coupon->description = $request['description'];
            }
            if (isset($request['max_uses']) && $request['max_uses'] >= 0) {
                $coupon->max_uses = $request['max_uses'];
            }
            if (isset($request['status'])) {
                $coupon->status = $request['status'];
            }
            if (isset($request['ends_at'])) {
                $coupon->expired_at = $request['ends_at'];
            }

            if (!isset($request['plans'])) {
                $coupon->is_all = '1';
                $coupon->save();
            } else {
                $coupon->save();
                CouponPlan::where('coupon_id', $coupon->id)->delete();
                $applied_plan_ids = $request['plans'];
                foreach ($applied_plan_ids as $plan_id) {
                    $active_plan = new CouponPlan();
                    $active_plan->plan_id = $plan_id;
                    $active_plan->coupon_id = $coupon->id;
                    $active_plan->save();
                }
            }
            return redirect()->back()->with('status', 'updated Successfully');
        } else {
            return redirect()->back()->with('error', 'unable to update');
        }
    }
    public function deleteCoupons(Request $request)
    {
        if (isset($request['id'])) {
            $result = Coupon::destroy($request['id']);
            if ($result) {
                return redirect()->back()->with('status', 'deleted Successfully');
            } else {
                return redirect()->back()->with('error', 'unable to delete');
            }
        } else {
            return redirect()->back()->with('error', 'unable to delete');
        }
    }

    public function viewCouponUser(Request $request)
    {
        try {
            // Check if table exists and has data
            if (!\Schema::hasTable('coupon_receipts')) {
                return back()->with('error', 'Coupon receipts table does not exist.');
            }
            
            // Build query with search functionality and memory optimization
            $query = CouponReceipt::select('coupon_receipts.*') // Select only necessary columns
                ->with(['user:id,username,email', 'coupon:id,code,discount_percent', 'receipt:id,amount,status']) // Select only needed fields
                ->where(function ($query) {
                    $query->whereHas('receipt', function ($subQuery) {
                        $subQuery->where('status', '=', '1');
                    })->orWhereNull('receipt_id');
                });
            
            // Add search filters if provided
            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('user', function ($q) use ($search) {
                    $q->where('username', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('coupon', function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%");
                });
            }
            
            // Use pagination with optimized query
            $perPage = $request->get('per_page', 25);
            try {
                $coupon_receipts = $query->orderBy('created_at', 'desc')
                    ->paginate($perPage) // Use per_page parameter for better performance
                    ->appends($request->query()); // Preserve search parameters in pagination
                
                \Log::info('Paginated coupon receipts: ' . $coupon_receipts->count() . ' of ' . $coupon_receipts->total());
            } catch (\Exception $queryException) {
                \Log::warning('Complex query failed, using simple pagination: ' . $queryException->getMessage());
                
                // Fallback to simple pagination without complex joins
                $coupon_receipts = CouponReceipt::select('coupon_receipts.*')
                    ->orderBy('created_at', 'desc')
                    ->paginate($perPage)
                    ->appends($request->query());
            }
            
            return view('Backend.coupon.coupon_user')
                ->with('coupon_receipts', $coupon_receipts)
                ->with('search', $request->search);
        } catch (\Exception $e) {
            \Log::error('Error in viewCouponUser: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return back()->with('error', 'An error occurred while loading coupon users: ' . $e->getMessage());
        }
    }

    public function couponExists(Request $request)
    {

        $result = Coupon::where('code', '=', $request['code'])->first();

        if ($result) {
            return response()->json(['error' => true, 'msg' => 'code already present',]);
        }
        return response()->json(['error' => false, 'msg' => 'code is valid']);
    }
}
