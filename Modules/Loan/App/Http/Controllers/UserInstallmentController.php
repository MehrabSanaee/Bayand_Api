<?php

namespace Modules\Loan\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Loan\App\Models\Installment;
use Modules\Loan\App\Models\UserLoan;
use Modules\Panel\App\Models\User;
use Morilog\Jalali\Jalalian;

class UserInstallmentController extends Controller
{
    public function index(){
        $userId = auth()->user()->id;
        $userInstallments = UserLoan::with(['installments' , 'loan' => function($query) {
            $query->select('id', 'name');
        }])->where(['user_id' => $userId ,'status' => 0])->select('id' , 'user_id' , 'loan_id')->get();

        $userInstallments->each(function ($userLoan) {
            // Find the first installment with status = 0
            $pendingInstallment = $userLoan->installments->first();

            if ($pendingInstallment) {
                $pendingInstallment->is_pending = true;
            }

            // Initialize a counter for each loan_id
            $installmentCounter = 1;

            $userLoan->installments->map(function ($installment) use ($pendingInstallment, &$installmentCounter) {
                if ($installment->status == 0) {
                    $installment->overdue = Jalalian::fromFormat('Y-m-d', $installment->due_date)->toCarbon()->isPast();
                    // if overdue is true calculate reward_penalty
                    if ($installment->overdue) {
                        $installment->reward_penalty = $this->reward_penalty($installment);
                    }
                    $installment->RW_PL = $this->reward_penalty($installment);
                }

                // Assign the installment number and increment the counter
                $installment->installment_number = $installmentCounter++;
                return $installment;
            });
        });

        return $userInstallments;
    }

    protected function reward_penalty($item)
    {
        //Calculate rewards and penalties
        $dueDate = Jalalian::fromFormat('Y-m-d', $item->due_date)->toCarbon();

        if($item->status === 1){
            $paymentDate = Carbon::parse($item->payment_date);
            $space = $paymentDate->diffInDays($dueDate);
        } else {
            $paymentDate = Carbon::now();
            $space = $paymentDate->diffInDays($dueDate);
        }

        $amount = 0;
        if($space > 0){
            if ($space > 30){
                $amount = ((pow((1+0.00057) , $space - 30) * $item->amount) - $item->amount) * -1;
            }
        }else{
            $amount = (pow((1+0.0016) , ($space * -1)) * $item->amount) - $item->amount;
        }

        return (int)$amount;

    }
}
