<?php

namespace Modules\Loan\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Loan\App\Http\Requests\LoanRequestStore;
use Modules\Loan\App\Models\Installment;
use Modules\Loan\App\Models\Loan;
use Modules\Loan\App\Models\RequestConfirm;
use Modules\Loan\App\Models\UserLoan;
use Modules\Panel\App\Models\User;
use Modules\Loan\App\Models\LoanRequest as LoanRequestModel;

class LoanController extends Controller
{
    public function loanList()
    {
        $loanList = Loan::where('status', 1)->get();
        return $loanList;
    }

    public function getUserLoans()
    {
        $userId = auth()->user()->id;
        //?  Retrieve user loans with necessary relationships
        $userLoans = UserLoan::where('user_id', $userId)
            ->with(['loan', 'loan_request:id,payback_time'])
            ->get()
            ->groupBy('status');

        $loans['active'] = $this->getLoansWithInstallments($userLoans[0] ?? collect());
        $loans['end'] = $userLoans[1] ?? collect();

        // Get loan requests for user
        $loans['requests'] = LoanRequestModel::where('user_id', $userId)->where('confirmation_status', 0)
            ->with(['loan', 'user_validation'])
            ->get();

        foreach ($loans['requests'] as $request) {
            $confirmDates = RequestConfirm::where('loan_request_id', $request->id)->first();
            if ($confirmDates){
                if ($confirmDates->sync_rank !== null && $confirmDates->user_validation !== null && $confirmDates->auth_level !== null && $confirmDates->upload_docs !== null && $confirmDates->register_check !== null && $confirmDates->receive_check !== null && $confirmDates->complete_steps !== null && $confirmDates->receive_contract !== null){
                    $request->data_confirm = true;
                } else {
                    $request->data_confirm = false;
                }
            } else {
                $request->data_confirm = false;
            }

        }



        return response()->json($loans);
    }

    private function getLoansWithInstallments($activeLoans)
    {
        return $activeLoans->map(function ($loan) {
            $loanInstallments = Installment::where('user_loan_id', $loan->id)
                ->select('status', 'amount', 'due_date')
                ->get();

            $overdueExists = $loanInstallments->contains(function ($installment) {
                return $installment->status == 0 && \Carbon\Carbon::parse($installment->due_date)->isPast();
            });

            $loan->installments = [
                'statusCounts' => $loanInstallments->groupBy('status')->map->count(),
                'amount' => $loanInstallments->isNotEmpty() ? $loanInstallments[0]->amount : 0,
                'paid_amount' => $loanInstallments->where('status', 1)->sum('amount'),
                'due_amount' => $loanInstallments->where('status', 0)->sum('amount'),
                'overdue_installment' => $overdueExists
            ];

            return $loan;
        });
    }
}
