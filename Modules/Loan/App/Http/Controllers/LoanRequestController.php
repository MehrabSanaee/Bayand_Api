<?php

namespace Modules\Loan\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Mccarlosen\LaravelMpdf\LaravelMpdf as PDF;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Modules\Loan\App\Http\Requests\LoanRequestStore;
use Modules\Loan\App\Models\DeleteRequest;
use Modules\Loan\App\Models\Loan;
use Modules\Loan\App\Models\LoanRequest as LoanRequestModel;
use Modules\Loan\App\Models\RequestConfirm;
use Modules\Loan\App\Models\RequestDocs;
use Modules\Loan\App\Models\UserValidation;
use Modules\Loan\App\Models\ValidationRequest;
use Modules\Panel\App\Models\User;
use Modules\Panel\App\Models\UserAddress;
use Morilog\Jalali\Jalalian;
use PhpParser\Node\Expr\FuncCall;
use Modules\Loan\App\Services\ValidationService;

class LoanRequestController extends Controller
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    public function loanRequest(Request $request)
    {
        $loanId = $request->query('loanId');
        $loanData = Loan::where('id', $loanId)->select('required_auth_level', 'min_credit_rating','validation_cost', 'required_income_docs', 'credit_limit','credit_minimum', 'payback_period', 'interest_rate', 'Infrastructure_cost', 'type' , 'validation_cost', 'required_income_data', 'without_validation')->first();

        $userAuthLevel = auth()->user()->auth_level;
        if ($userAuthLevel >= (int)$loanData->required_auth_level) {
            $loanData->authVerify = true;
        } else {
            $loanData->authVerfiy = false;
        }
        $loanData->payAbility = '';


        return $loanData;
    }

    public function loanRequestStore(LoanRequestStore $request)
    {
        $loanId = $request->input('loan_id');
        $requestAmount = $request->input('requested_credit');
        $payback = $request->input('payback_period');
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
        if ($loanRequest) {
            return response()->json(['error' => ' شما یک درخواست  در حال پردازش دارید. از قسمت وام های من اقدام به تکمیل نمایید.']);
        }
        $loanRequest = new LoanRequestModel();
        $loanRequest->user_id = auth()->user()->id;
        $loanRequest->loan_id = $loanId;
        $loanRequest->request_amount = $requestAmount;
        $loanRequest->payback_time = $payback;
        $loanRequest->current_step = 1;
        $loanRequest->confirmation_status = 0;
        $loanRequest->save();

        $confirmData = new RequestConfirm();
        $confirmData->loan_request_id = $loanRequest->id;
        $confirmData->save();

        return response()->json(['status' => 'success']);
    }

    public function deleteRequest($requestId)
    {
        $loanRequest = LoanRequestModel::find($requestId);
        if ($loanRequest) {
            $deletedRequestData = $loanRequest->toArray();                              //? Convert request data to array
            DeleteRequest::create($deletedRequestData);                                       //? Save request data to delete request table
            $loanRequest->delete();                                                                                        //? Delete main request data
            return response()->json(['message' => 'درخواست با موفقیت حذف شد.']);
        } else {
            return response()->json(['message' => 'درخواست پیدا نشد.'], 404);
        }
    }

    //! Add installments to DB


    public function validationOtp(Request $request)
    {
        $otp = $request->input('code');
        //! Send curl request to validate API
        //Test static validation data got from api
        $apiData = [
            'code' => $otp ,
            'facility_total' => '120000000',
            'remaining_debt' => '1000000',
            'monthly_debt' => '100000',
            'rank' => 'B',
            'finish_date' => '1404/12/12',
            'confirm' => '2',
        ];

        //!Test Codes for API response success or error
        $response = [];
//        $response['status'] = 'error';
        $response['status'] = 'success';
        $response['data']['rank'] = 'A';
        $response['data']['path'] = '/path/file/validation';

        if ($response['status'] == 'success'){

            //Save data in user_validation table
            $userValidation = UserValidation::where('user_id', auth()->user()->id)->first();

            //if user validation exists update or create new
            if (!$userValidation){
                $userValidation = new UserValidation();
                $userValidation->user_id = auth()->user()->id;
                $userValidation->rank = $apiData['rank'];
                $userValidation->code = $apiData['code'];
                $userValidation->facility_total = $apiData['facility_total'];
                $userValidation->remaining_debt = $apiData['remaining_debt'];
                $userValidation->monthly_debt = $apiData['monthly_debt'];
                $userValidation->finish_date = $apiData['finish_date'];
                $userValidation->confirm = $apiData['confirm'];
                $userValidation->save();
            }

            //Change current step to 2
            $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
            $loanRequest->validation_cost_pay = 1;
            $loanRequest->user_validation_id = $userValidation->id;
            $loanRequest->save();

        }

        //!Test Codes when OTP is wrong
//        $response = [];
//        $response['status'] = 'errorOTP';
//        $response['message'] = 'کد وارد شده اشتباه می باشد';

        //Get infrastructure cost pay
        $response['infrastructure_cost_pay'] = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->select('infrastructure_cost_pay')->first()->infrastructure_cost_pay;
        return response()->json($response);
    }

    public function infCostPay()
    {
        $request = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first()->update([
            'infrastructure_cost_pay' => 1,
        ]);
        $response['status'] = 'success';
        return response()->json($response);
    }
    public function uploadFile(Request $request)
    {
        $file = $request->file('image');
        $type = $request->input('type');

        if ($file) {
            $fileName = time() . '_' . $request->input('type') . '.' . $file->getClientOriginalExtension();
            $directoryPath = public_path('/uploads/requests/' . auth()->user()->national_id);
            if (!file_exists($directoryPath)) {
                mkdir($directoryPath, 0755, true);
            }

            $file->move($directoryPath, $fileName);

            //! Save in DB
            $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
            $docs = RequestDocs::where('request_id', $loanRequest->id)->where('type', $request->input('type'))->first();

            if (!$docs){
                $docs = new RequestDocs();
                $docs->request_id = $loanRequest->id;
                $docs->type = $type;
                $docs->path = 'uploads/requests/' . auth()->user()->national_id . '/' . $fileName;
                $docs->save();
            } else {
                unlink(public_path($docs->path));
                $docs->path = 'uploads/requests/' . auth()->user()->national_id . '/' . $fileName;
                $docs->save();
            }

            return response()->json(['status' => 'success', 'filePath' => 'uploads/requests/' . auth()->user()->national_id . '/' . $fileName]);
        } else {
            return response()->json(['status' => 'error', 'message' => 'فایل یافت نشد. مجددا تلاش فرمایید.']);
        }
    }

    public function getLoanDoc(Request $request){
        $loanId = $request->query('id');
        $loanData = Loan::where('id', $loanId)->first();
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->with('loan')->first();

        //Calculate the sum of the total obligations
        $payBack = $loanRequest->payback_time;
        $profit = $loanRequest->request_amount * ($loanRequest->loan->interest_rate / 100);
        $sum = $loanRequest->request_amount + ($profit * $payBack / 12) + (($loanRequest->request_amount * $loanRequest->loan->Infrastructure_cost) / 100);

        //Calculate check date
        $checkDate = Jalalian::forge(now())->addMonths(2)->format('Y/m/d');

        //Change current step to 4
        $loanRequest->current_step = 4;
        $loanRequest->save();

        return response()->json(['required' => $loanData->required_income_docs , 'sum' => $sum , 'checkDate' => $checkDate]);
    }

    public function storeCheckSerial(Request $request){
        $serial = $request->input('serial');
        if ($serial){
            $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
            $loanRequest->check_series = $serial;
            $loanRequest->current_step = 5;
            $loanRequest->save();
            return response()->json(['status' => 'success']);
        } else {
            return response()->json(['status' => 'error', 'message' => 'شماره سریال وارد نشده است. مجددا تلاش فرمایید.']);
        }
    }

    public function storeVerify(Request $request) {
        $type = $request->input('sendType');
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
        $loanRequest->doc_send_type = $type;
        $loanRequest->current_step = 6;
        $loanRequest->save();
        return response()->json(['status' => 'success']);
    }

    public function currentStep()
    {
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
        if ($loanRequest){
            return response()->json(['current_step' => $loanRequest->current_step]);
        } else{
            return response()->json(['current_step' => 'new']);
        }

    }

    public function validationCost(Request $request)
    {
        $loanId = $request->get('loanId');
        //Get loan validation cost
        $cost = Loan::select('validation_cost')->where('id', $loanId)->first();
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
        $loanRequest->current_step = 2;
        $loanRequest->save();
        return \response()->json(['status' => 'success' , 'data' => $cost->validation_cost]);
    }

    public function getCheckSerial()
    {
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
        return \response()->json(['status' => 'success' , 'series' => $loanRequest->check_series]);
    }

    public function infCost(Request $request)
    {
        $loanId = $request->get('loanId');
        //Get loan validation cost
        $cost = Loan::select('Infrastructure_cost')->where('id', $loanId)->first();
        $loanRequest = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->first();
        $loanRequest->current_step = 3;
        $loanRequest->save();
        $finalCost = ((int)$loanRequest->request_amount * (int)$cost->Infrastructure_cost) / 100;
        return \response()->json(['status' => 'success' , 'data' => $finalCost]);
    }

    public function getUserValidation()
    {
        $userId = auth()->user()->id;
        $userValidation = UserValidation::where('user_id' , $userId)->first();
        $response = [];
        if ($userValidation){
            //Check validation data with loan min validation data
            $response['status'] = 'success';
            $response['data']['rank'] = 'A';
            $response['data']['path'] = '/path/file/validation';
            $response['infrastructure_cost_pay'] = LoanRequestModel::where('user_id', auth()->user()->id)->where('confirmation_status' , 0)->select('infrastructure_cost_pay')->first()->infrastructure_cost_pay;
        }


        return \response()->json($response);
    }

    public function generatePdf(){
        $user = auth()->user();
        $address = UserAddress::where('id' , $user->address)->first();
        $request = LoanRequestModel::where(['user_id' => $user->id ,   'confirmation_status' => 0])->with('loan')->first();


        $firstName = $user->fname;
        $lastName = $user->lname;
        $nationalCode = $user->national_id;
        $phone = $user->phone;
        $dad_name = $user->dad_name;
        $brith_date = $user->brith_date;
        $userAddress = 'استان ' . $address->province . ' شهر ' . $address->city . $address->street . ' پلاک ' . $address->No . ' واحد ' . $address->unit;
        $userPostalcode = $address->postal_code;
        $now = Jalalian::now()->format('Y/m/d');
        $requestAmount = number_format($request->request_amount);
        $payBack = $request->payback_time;

        //Calculate installments
        $profit = $request->request_amount * ($request->loan->interest_rate / 100);
        $sum = $request->request_amount + ($profit * $payBack / 12) + (($request->request_amount * $request->loan->Infrastructure_cost) / 100);
        $monthly = number_format(intval(($request->request_amount + ($profit * $payBack / 12)) / $payBack));
        $infCost = number_format(($request->request_amount * $request->loan->Infrastructure_cost) / 100);

        // Generate table rows dynamically
        $tableRows = '';
        for ($i = 1; $i <= $payBack; $i++) {
            if ($i === 1) {
                $tableRows .= '
        <tr>
            <td>
                <p dir="rtl">
                    <strong><span>' . $i . '</span></strong>
                </p>
            </td>
            <td>
                <p dir="rtl">
                    <span>' . ($i * 30) . ' روز بعد از اعطاء اعتبار</span>
                </p>
            </td>
            <td>
                <p dir="rtl">
                    <span>' . $monthly . '</span>
                </p>
            </td>
        </tr>';
            } else {
                $tableRows .= '
        <tr>
            <td>
                <p dir="rtl">
                    <strong><span>' . $i . '</span></strong>
                </p>
            </td>
            <td>
                <p dir="rtl">
                    <span> 30 روز بعد قسط </span>' . $i -1 .'
                </p>
            </td>
            <td>
                <p dir="rtl">
                    <span>' . $monthly . '</span>
                </p>
            </td>
        </tr>';
            }
        }



        $html = '
<!DOCTYPE html>
<html lang="en-US">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8" />
</head>

<body style="font-family: Arial, Helvetica, sans-serif;">
    <div dir="rtl">
        <p style="text-align: center;">
            <strong><span>بسمه تعالی</span></strong>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>مقدمه</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>نظر به اینکه شرکت سرزمین تجارت آینده سپیدار در راستای </span><span>&#xa0;</span><span>ارائه خدمات بهتر به خریداران کالا و خدمات اقساطی اقدام به فراهم کردن بستری جهت خرید کالا و خدمات به صورت اقساطی نموده است و با توجه به صلاحیت فنی این شرکت در زمینه اعتبارسنجی مشتریان، تخصیص اعتبار به آنها و مدیریت فرآیند خرید؛ </span><span>&#xa0;</span><span>متقاضیان خرید اقساطی پس از طی فرایند مندرج در وب سایت این شرکت، می توانند از اعتبار تخصیص یافته جهت خرید اقساطی استفاده نمایند</span><span>. </span><span>با این توضیح قرارداد حاضر بر مبنای اصل حاکمیت اراده و ماده </span><span>10 </span><span>قانون مدنی و با تابعیت از کلیه قوانین و مقررات جمهوری اسلامی ایران به صورت عام و قانون تجارت الکترونیک مصوب </span><span>1382 </span><span>و آئین نامه های مربوطه به صورت خاص، میان طرفین تنظیم شده و پس از امضاء برای آنها لازم الاجرا است</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>تعاریف و اصطلاحات</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>اصطلاحات و واژه های به کار رفته در این قرارداد به شرح مفاهیم ذیل است</span><span>:</span>
        </p>
        <p dir="rtl">
            <strong><span>بایند</span></strong><span> </span><span>: </span><span>وب سایت اینترنتی متعلق به شرکت سرزمین تجارت آینده سپیدار با آدرس </span><a href="http://www.bayand.ir"><span dir="ltr"><span dir="ltr"></span>www.bayand.ir</span></a><span dir="ltr"> </span><span><span dir="rtl"></span>&#xa0;</span><span>بوده که از طریق آن، خریدار اقساطی اقدام به خرید کالا یا خدمات مورد نیاز خود، منحصرا از فروشگاه های متصل برخط به آن می نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>متقاضی اعتبار</span></strong><span>: </span><span>هر شخص حقیقی که در وب سایت بایند ثبت نام کرده، دارای پروفایل شخصی است و وضعیت اعتباری وی در حال بررسی میباشد</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>خریدار اقساطی</span></strong><strong><span>:</span></strong><span> </span><span>هر شخص حقیقی که در وب سایت بایند ثبت نام کرده، دارای پروفایل شخصی است، وضعیت اعتباری وی تاییده شده و جهت خرید کالا و خدمات موجود در فروشگاه های برخط تامین کننده متصل به وب سایت بایند اقدام به انعقاد قرارداد می نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>فرآیند خرید اقساطی</span></strong><span>: </span><span>منظور مجموع مراحل ثبت نام، احراز هویت، اعتبار سنجی، ارسال تضامین به طرف اول ، تایید تخصیص اعتبار به خریدار اقساطی ، خرید کالا وخدمات مورد نظر و باز پرداخت اقساط در سررسید های تعیین شده است</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>حق الزحمه خدمات</span></strong><strong><span>:</span></strong><span> </span><span>درصدی از میزان اعتبار تخصیص یافته به خریدار اقساطی که بابت خدمات انجام شده در بایند به شرکت سرزمین تجارت آینده سپیدار تعلق میگیرد</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>درگاه پرداخت اعتباری </span></strong><strong><span>(</span></strong><span dir="ltr"><span dir="ltr"></span>CPG</span><strong><span><span dir="rtl"></span></strong>):</span><span> </span><span>درگاه ایجاد شده از سوی وب سایت بایند که به عنوان راهکار پرداخت </span><span>(</span><span>استفاده از اعتبار تخصیصی</span><span>) </span><span>دراختیار خریداران اقساطی و فروشگاه های برخط تامین کنندگان قرار میگیرد</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>فروشگاه های برخط تامین کنندگان</span></strong><span>: </span><span>مجموع فروشگاهای اینترنتی متعلق به تامین کنندگان متصل به بایند بوده و خریداران اقساطی منحصراً مجاز به استفاده ازاعتبار تخصیص یافته از این فروشگاهها می باشند</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>اخطار حال شدن کل بدهی</span></strong><strong><span>:</span></strong><span> </span><span>اخطاری است که در صورت گذشت سه ماه از هر سررسید، توسط بایند در پروفایل کاربری مشتری اقساطی نمایش داده می شود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>1- </span></strong><strong><span>طرفین قرارداد</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>این </span><span>&#xa0;</span><span>قرارداد ما بین شرکت </span><strong><span>سرزمین تجارت آینده سپیدار</span></strong><span> </span><span>(</span><span>بایند</span><span>) </span><span>سهامی خاص</span><span> به شماره ثبت </span><strong>644002 </strong><span>و شناسه ملي </span><strong>14014082414</strong> <span>به نشانی</span>: <span>تهران، خیابان شریعتی، خیابان مطهری پلاک </span>15 <span>طبقه چهارم واحد </span>8 <span>به شماره تماس </span>02188442779 <span>كه در اين قرارداد </span><strong>"</strong><strong><span>طرف</span></strong><span> </span><strong><span>اول</span></strong><strong>"</strong> <span>خوانده می شود از یک سو و آقای</span>/<span>خانم </span><b>'. $firstName . ' ' . $lastName.'</b><span>فرزند </span><b> '. $dad_name .' </b><span>به شماره ملی </span><b>'. $nationalCode .'</b><span>تاریخ تولد </span><b> '. $brith_date .' </b><span>و تلفن همراه </span><b>'. $phone .'</b><span>به آدرس</span>: <b>'. $userAddress .'</b> <span>و کدپستی </span><b> '. $userPostalcode .' </b><span>که در این قرارداد </span><strong><span>"</span></strong><strong><span>خریدار اقساطی</span></strong><strong><span>"</span></strong><span> </span><span>نامیده میشود از سوی دیگر به شرح مفاد آتی منعقد شده و برای طرفین لازم الاجراست</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>تبصره</span></strong><strong><span>:</span></strong><span> </span><span>مکاتبات الکترونیکی صادر شده از طرف اول به نشانی الکترونیک خریدار اقساطی، در حکم مکاتبات رسمی تلقی می گردد</span><span>. </span><span>شایان ذکر است خروج پیغام از سیستم عامل طرف اول به منزله ابلاغ بوده و مشاهده</span><span>/</span><span>عدم مشاهده در سیستم عامل خریدار اقساطی ملاک ابلاغ نخواهد بود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>2- </span></strong><strong><span>موضوع قرارداد</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>موضوع این قرارداد عبارت است از تخصیص اعتبار توسط طرف اول به خریدار اقساطی ، جهت خرید کالا یا خدمات از فروشگاه های برخط تامین کنندگان و باز پرداخت اقساط براساس شرایط مندرج در این قرارداد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>3- </span></strong><strong><span>مدت قرارداد</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>مدت این قرارداد عبارت است از شروع درخواست اعتباز متقاضی به تاریخ </span><span><b>'. $now .'</b></span><span>&#xa0; </span><span>و همچنین حداکثر یک ماه پس از شروع درخواست اعتبار متقاضی</span><span>&#xa0; </span><span>و پایان مدت قرارداد مصادف با تسویه کامل اقساط توسط خریداراقساطی</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>تبصره</span></strong><strong><span>:</span></strong><span> </span><span>پایان مدت قرارداد تاثیری در تعهدات برآمده از آن نداشته و تعهدات خریدار اقساطی تا تسویه کامل بدون محدودیت زمانی پابرجاست</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>4- </span></strong><strong><span>نحوه امضا و اجرای قرارداد</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>4-1- </span><span>متقاضی اعتبار پس از ثبت نام و طی مراحل احراز هویت در بایند مبلغ اعتبار مورد نیاز خود را درخواست می نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>4-2- </span><span>طرف اول پس از اعتبارسنجی و احراز صلاحیت، میزان اعتبار قابل تخصیص و حداکثر مدت اقساط را به متقاضی اعتبار اعلام می نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>4-3- </span><span>متقاضی اعتبار مبلغ و مدت اعتبار درخواستی خود، بر اساس موارد اعلامی طرف اول را انتخاب و تصاویر مرتبط با تضامین مربوطه را در پروفایل کاربری خود بارگذاری می نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>4-4- </span><span>پس از تأیید موارد فوق، خریدار اقساطی اقدام به ارسال فیزیکی تضامین تأیید شده به نشانی طرف اول و امضای قرارداد می نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>تبصره</span></strong><strong><span>:</span></strong><span> </span><span>طرف اول صرفا پس از دریافت نسخه فیزیکی تضامین و ارائه رسید به خریدار اقساطی، نسبت به آن مسئولیت دارد</span><span>. </span><span>بدیهی است هرگونه ادعا درخصوص،تخریب، مفقود شدن، سرقت و</span><span>... </span><span>قبل از ارائه رسید، از جانب خریدار اقساطی مسموع نیست</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>5-4- </span><span>تأیید این قرارداد به منزله پذیرش و امضا آن است</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>6-4- </span><span>پس از تأیید و تطابق مدارک تضمین توسط طرف اول و همزمان با امضای قرارداد، خریدار اقساطی اقدام به پرداخت حق الزحمه خدمات نموده و سپس اعتبار تخصیصی در پروفایل کاربری وی فعال شده و سررسید اقساط از تاریخ فعالسازی اعتبار برای ایشان منظور میشود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-4- </span><span>خریدار اقساطی مخیر است از هر یک از فروشگاه های برخط تامین کنندگان اقدام به خرید و تسویه از طریق درگاه پرداخت اعتباری نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>5 - </span></strong><strong><span>مبلغ قرارداد و نحوه پرداخت</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>با توافق طرفین مبلغ کل قرارداد </span><span><b> 1/2 برابر '.$sum.' </b> </span><span>ریال مقرر شد که شامل </span><span><b>'. $requestAmount .'</b> </span><span>ریال اعتبار تخصیص یافته و </span><span><b>'. $infCost .'</b></span><span>ريال حق الزحمه خدمات است و به طر ق ذیل پرداخت خواهد شد</span><span>:</span>
        </p>
        <p dir="rtl">
            <span>5-1- </span><span>حق الزحمه خدمات با توافق طرفین معادل </span><span> '. $request->loan->Infrastructure_cost .' </span><span>درصد از مبلغ کل اعتبار تعیین شد که خریدار اقساطی موظف است پس از تخصیص اعتبار، از طریق درگاه هاپرداخت بانکی موجود در بایند، پرداخت نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>5-2- </span><span>باز پرداخت اعتبار تخصیص یافته از طریق تعداد </span><span><b> ' . $payBack . ' </b> </span><span>&#xa0;</span><span>قسط </span><span><b>'. $monthly .'</b></span><span>ریالی به شرح جدول ذیل میباشد</span><span>. </span><span>شایان ذکر است، اقساط مشروحه در پروفایل کاربری خریدار اقساطی نمایش داده شده و خریدار موظف به تأییدیه آن در سررسید های تعیین شده از طریق درگاه های پرداخت بانکی موجود در بایند می باشد</span><span>.</span>
        </p>
        <div dir="rtl">
            <table style="width: 100%;">
                <tr>
                    <td>
                        <p dir="rtl">
                            <strong><span>ردیف</span></strong>
                        </p>
                    </td>
                    <td>
                        <p dir="rtl">
                            <strong><span>تاریخ سررسید</span></strong>
                        </p>
                    </td>
                    <td>
                        <p dir="rtl">
                            <strong><span>قابل پرداخت</span></strong><strong><span>(</span></strong><strong><span>ریال</span></strong><strong><span>)</span></strong>
                        </p>
                    </td>
                </tr>
                '. $tableRows .'
            </table>
        </div>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>تبصره </span></strong><strong><span>:</span></strong><span> </span><span>در صورت تسویه پیش از مواعد فوق الذکر در جدول، تخفیفی به صلاح دید طرف اول منظور و در این حالت استرداد تضامین ، پس از تسویه حساب مالی خواهدبود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>6- </span></strong><strong><span>تعهدات طرف اول </span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>6-1- </span><span>طرف اول مکلف به فراهم نمودن کلیه بسترهای مورد نیاز جهت خرید اقساطی از قبیل معرفی فروشگاه های برخط تامین کنندگان ، احراز هویت، ثبت سفارش، اعتبارسنجی ، ارائه و امضای آنلاین قرارداد فی مابین و وصول اقساط از طریق درگاه پرداخت بانکی موجود در بایند است</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>6-2- </span><span>طرف اول مکلف به تخصیص به موقع اعتبار به خریدار اقساطی میباشد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>6-3- </span><span>طرف اول متعهد میگردد درصورت تسویه کامل خریدار اقساطی، تضامین دریافتی را به وی مسترد نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>7 </span></strong><strong><span>–</span></strong><strong><span> </span></strong><strong><span>تعهدات خریدار اقساطی </span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>7-1- </span><span>&#xa0;</span><span>خریدار اقساطی متعهد است اقساط خود را وفق سررسیدهای مشخص شده و به طریق مندرج در ماده </span><span>5 </span><span>پرداخت نماید</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-2- </span><span>در صورت عدم پرداخت اقساط در سررسید مقرر، طرف اول نام وی را در لیست مشتریان بدحساب درج کرده و از ارائه خدمات به وی خودداری می کند</span><span>. </span><span>همچنین طرف اول میتواند نام وی را به هریک از مراجع قانونی و قضایی اعم از بانک مرکزی و نهادهای اعتبارسنجی اعلام کرده و خریدار اقساطی حق هرگونه اعتراض را از خودسلب و ساقط میکند</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-3- </span><span>خریدار اقساطی متعهد است قبل از انجام خرید، نسبت به کیفیت کالاها و خدمات فروشگاه های برخط تامین کنندگان تحقیق نموده و طرف اول را در مقابل هرگونه ادعای احتمالی نسبت به کیفیت کالای ارائه شده، شیوه ارسال و تحویل کالای خریداری شده، مغایرت کالای ارسالی با نمونه موجود در فروشگاه بر خط تامین کنندگان، عدم رعایت مقررات فروش بر خط، عدم رعایت مقررات حمایت از مصرف کننده و به طور کلی هر نوع ادعای مرتبط با فعالیت فروش و کالای فروخته شده مصون می دارد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-4- </span><span>&#xa0;</span><span>خریدار اقساطی اذعان داشت مدیریت و اجرای با کیفیت تمامی مراحل مرتبط با تامین کالا و خدمات خریداری شده ، از جمله و نه منحصر، خدمات اینترنتی ارائه شده در فروشگاه های بر خط تامین کنندگان ، تحویل کالا و خدمات خریداری شده، خدمات پس از فروش و کلیه موارد مرتبط با کالا و خدمات، صِرفا بر عهده فروشگاههای بر خط تامین کنندگان بوده و طرف اول هیچ مسئولیتی در این خصوص ندارد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-5- </span><span>چنانچه خریدار اقساطی از کیفیت کالا یا خدمات خریداری شده به هر دلیل رضایت نداشته و اقدام به مرجوع</span><span>/ </span><span>لغو نمودن آن نماید هیچ مسئولیتی از بابت هزینه مرجوع نمودن کالا، جریمه های احتمالی و سایر موارد مرتبط با مرجوعی کالا و لغو خدمات متوجه طرف اول نخواهد بود و مرجوع نمودن کالا</span><span>/ </span><span>لغو خدمات اثری درمبالغ مندرج در قرارداد حاضر و حق الزحمه خدمات ارائه شده نخواهد داشت</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-6- </span><span>خریدار اقساطی اذعان داشت این اعتبار صرفا جهت خرید شخص وی از فروشگاه های برخط تامین کنندگان است و غیر قابل انتقال، فروش و نقد شوندگی می باشد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>7-7- </span><span>از تاریخ اختصاص اعتبار خرید اقساطی به خریدار اقساطی ، طرف اول هیچ گونه مسئولیتی در خصوص اشتباه خریدار اقساطی در استفاده از اعتبار، افشای اطلاعات کاربری، هک پروفایل کاربری، سرقت اعتبار و به طور کلی هر رخدادی که سبب عدم امکان استفاده خریدار اقساطی از اعتبار صادره شود ندارد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>8 </span></strong><strong><span>–</span></strong><strong><span> </span></strong><strong><span>محدوده قرارداد</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>8-1- </span><span>طرف اول به هیچ عنوان اطلاعی از نوع خرید خریدار اقساطی از فروشگاه مقصد ندارد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>8-2- </span><span>&#xa0;</span><span>نظر به عدم اطلاع از فرآیند خرید و فروش و روابط میان فروشگاه های تامین کنندگان برخط و خریدار اقساطی ، طرف اول به هیچ عنوان مسئولیتی درخصوص مواردی همچون ارائه صحیح خدمات، سلامت و اصالت کالا، بیمه، حمل و نقل، ارسال نا به هنگام و یا با تاخیر سفارش، خدمات پس از فروش، افزایش قیمت کالا یاخدمات به هر دلیل همچون تورم یا عدم موجودی کالا یا خدمت و سایر موارد از این دست ندارد</span><span>. </span><span>همچنین در صورت وجود ایام تعطیلات، تاخیر فروشگاه های برخط تامین کنندگان ، از دسترس خارج شدن آن ها، وقوع قوه قاهره از قبیل، زلزله، جنگ، شیوع بیماری و غیره ، خریدار اقساطی حق مطالبه هیچگونه خسارت احتمالی از طرف اول ندارد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>9 </span></strong><strong><span>–</span></strong><strong><span> </span></strong><strong><span>تضامین</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>9-1- </span><span>خریدار اقساطی بابت انجام تعهدات ناشی از این قرارداد، یک فقره چک به شماره سریال </span><span><b>'. $request->check_series .'</b></span><span>و مبلغ </span><span><b>'. $sum .'</b> </span><span>ریال متعلق به خریدار اقساطی در وجه شرکت سرزمین تجارت آینده سپیدار صادر و به طرف اول تسلیم نمود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>9-2- </span><span>درصورت عدم پرداخت اقساط در سررسید، میزان </span><span>0.2</span><span>درصد میزان بدهی سررسید شده به صورت روز شمار به عنوان جریمه تاخیر تادیه به خریدار اقساطی تعلق خواهد گرفت و در پروفایل کاربری خریدار اقساطی اعِمال شده و وی متعهد به پرداخت مبلغ جریمه تاخیر متعلقه تعیین شده توسط بایند می باشد و حق هیچ گونه اعتراضی در این باره را ندارد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>9-3- </span><span>درصورت گذشت حداکثر سه ماه از تاریخ هر سررسید، اخطار حال شدن کل بدهی در پروفایل کاربری مشتری اقساطی نمایش داده می شود </span><span>(</span><span>مبلغ نمایش داده شده در این اخطار باید شامل اصل بدهی باقیمانده با احتساب </span><span>+ </span><span>جریمه خسارت اخر تادیه تا روز نمایش اخطار باشد</span><span>). </span><span>چنانچه مشتری اقساطی حداکثر </span><span>10</span><span>روز پس از نمایش اخطار فوق نسبت به تسویه مبلغ اعلامی در اخطار اقدام نکند، کل بدهی وی حال خواهد شد</span><span>. </span><span>در اینصورت طرف اول اختیار دارد چک دریافتی از خریدار اقساطی را بابت حداقل خسارت مفروض وصول نموده و یا از هر طریق ممکن احقاق حق نماید و خریدار اقساطی حق اعتراض در این مورد را از خود سلب و ساقط نمود</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>تبصره ۱</span></strong><strong><span>:</span></strong><span> </span><span>تسویه بخشی از مبلغ اعلامی به موجب اخطار حال شدن کل بدهی مانع از حال شدن بدهی نمی باشد</span><span>.</span>
        </p>
        <p dir="rtl">
            <strong><span>تبصره ۲</span></strong><strong><span>:</span></strong><span> </span><span>وصول چک در صورت بروز شرایط بند فوق، مانع از مطالبه مازاد خسارات وارده به طرف اول ،که در مراجع قضایی به اثبات رسیده باشد، نخواهد بود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>10 </span></strong><strong><span>–</span></strong><strong><span> </span></strong><strong><span>حق انصراف</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>خریدار اقساطی پس از تایید قرارداد حاضر و پرداخت مبلغ حق الزحمه خدمات، حق انصراف از قرارداد را نداشته و ملزم به اجرای مفاد آن خواهد بود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>ماده </span></strong><strong><span>** </span></strong><strong><span>–</span></strong><strong><span> </span></strong><strong><span>اقامتگاه قراردادی و حل اختلاف</span></strong><strong><span>:</span></strong>
        </p>
        <p dir="rtl">
            <span>11-1- </span><span>با توافق، اقامتگاه قراردادی طرفین </span><span>(</span><span>صرف نظر از محل انعقاد یا انجام تعهدات قراردادی</span><span>) </span><span>به نشانی تهران </span><span>–</span><span> </span><span>خیابان شریعتی خیابان مطهری پلاک </span><span>15 </span><span>طبقه چهارم واحد </span><span>8 </span><span>تعیین شد</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>11-2- </span><span>درصورت بروز هرگونه اختلاف درخصوص اجرای این قرارداد یا تعبیر و </span><span>&#xa0;</span><span>تفسیر مندرجات آن بین طرفین ، ابتدا از هر دو طرف کوشش خواهند کرد تا موضوع ازطریق مذاکرات مستقیم حل و فصل شود</span><span>. </span><span>درصورت عدم حصول توافق، مراجع قضایی با توجه به اقامتگاه قراردادی مشخص شده صالح به رسیدگی خواهند بود</span><span>.</span>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <span>&#xa0;</span>
        </p>
        <p dir="rtl">
            <strong><span>نام و نام خانوادگی امضا و اثر انگشت </span></strong><strong><span>(</span></strong><strong><span>در تمامی صفحات</span></strong><strong><span>)</span></strong>
        </p>
        <p dir="rtl">
            <span dir="ltr">&#xa0;</span>
        </p>
    </div>
</body>

</html>
        ';

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',

        ]);
        $mpdf->WriteHTML($html);

        $directory = public_path('/contracts');
        $filename = 'output_' . date('Ymd_His') . '.pdf';
        $filePath = $directory . $filename;


        $mpdf->Output($filePath, \Mpdf\Output\Destination::FILE);

        if (file_exists($filePath)) {
            return \response()->json($filePath);
        } else {
            echo "خطا در ذخیره‌سازی فایل!";
        }
    }

    public function sendValidationRequest(Request $request)
    {
        $phone = $request->phone;
        $national_id = $request->national_id;
        try {
            // Get the validation request data
            $response = $this->validationService->createRequest(
                $national_id, // RealPersonNationalCode
                $phone,       // MobileNumber
                null
            );

            if (!$response) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در ارسال درخواست اعتبارسنجی',
                    'data' => $response
                ], 500);
            }
            

            //save request hash code in database
            $validationRequest = new ValidationRequest();
            $validationRequest->user_id = auth()->user()->id;
            $validationRequest->phone = $phone;
            $validationRequest->national_id = $national_id;
            $validationRequest->hash_code = $response['data'];
            $validationRequest->save();


            return response()->json([
                'status' => 'success',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ارسال درخواست اعتبارسنجی: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function validateRequestOtp(Request $request){
        try {
            // Get the last validation request for the authenticated user
            $hashCode = ValidationRequest::where('user_id', auth()->user()->id)
                ->latest()
                ->first(['hash_code'])->hash_code;

               
            if (!$hashCode) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'درخواست اعتبارسنجی در دیتابیس یافت نشد'
                ], 404);
            }

            //verify request with ics24 api
            $response = $this->validationService->verifyRequest($hashCode , $request->otp);

            if($response['data'] != 'InProcessing' && $response['hasError'] == true){
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در تایید کد درخواست اعتبارسنجی'
                ], 400);
            }
            
            return response()->json([
                'status' => 'success',
                'response' => $response['data']
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در تایید کد درخواست اعتبارسنجی: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getRequestStatus(Request $request){
        $hashCode = ValidationRequest::where('user_id', auth()->user()->id)
        ->latest()
        ->first(['hash_code'])->hash_code;
        $response = $this->validationService->getRequestStatus($hashCode);

        if($response['data']['status'] == 'ReportGenerated' && $response['hasError'] == false){
            // Save the report link to the user's validation request
            $validationRequest = ValidationRequest::where('user_id', auth()->user()->id)
                ->where('hash_code', $hashCode)
                ->latest()
                ->first();
                
                $validationRequest->report_code = $response['data']['reportLink'];
                $validationRequest->status = 1;
                $validationRequest->save();
                
        }
        
        return response()->json([
            'status' => 'success',
            'response' => $response
        ]);
    }

    public function getRequestDetails(Request $request){
        try {
            $report_link = ValidationRequest::where('user_id', auth()->user()->id)
                ->latest()
                ->first(['report_code'])->report_code;

            if (!$report_link) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'کد گزارش یافت نشد'
                ], 404);
            }

            $response = $this->validationService->getRequestDetails($report_link);
            return response()->json($response);
            if ($response === null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'خطا در دریافت اطلاعات گزارش',
                ], 500);
            }

            return response()->json([
                'status' => 'success',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در دریافت اطلاعات گزارش: ' . $e->getMessage()
            ], 500);
        }
    }   
}
