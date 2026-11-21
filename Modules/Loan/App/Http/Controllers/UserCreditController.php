<?php

namespace Modules\Loan\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Loan\App\Models\CreditTransactions;
use Modules\Loan\App\Models\UserCredit;
use Modules\Loan\App\Models\UserLoan;
use Modules\Panel\App\Models\User;
use Morilog\Jalali\Jalalian;
use PhpParser\Node\Expr\Cast\Object_;
use stdClass;

class UserCreditController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function getUserCredit()
    {
        $userCredit = UserCredit::where('user_id', auth()->user()->id)
            ->with(['userLoan.loan' => function ($query) {
                $query->select('id', 'name');
            }])->get();
        $credit = [];
        $transaction = [];
        foreach ($userCredit as $key => $value) {
            $credit[$key]['credit_amount'] = (int)$value->credit_received;
            $credit[$key]['use_amount'] = (int)$value->credit_received - (int)$value->credit_amount;
            $credit[$key]['percentage'] = intval(($value->credit_amount / $value->credit_received) * 100);
            $credit[$key]['credit_id'] = $value->id;
            $credit[$key]['created_at'] = $value->created_at;
            $credit[$key]['loan_name'] = $value->user_loan_id != 0 ? $value->userLoan->loan->name : null;
            $transaction[$key] = CreditTransactions::where('credit_id', $value->id)->get();
            foreach ($transaction[$key] as $key2 => $value2){
                $transaction[$key][$key2]['loan_name'] = $value->user_loan_id != 0 ? $value->userLoan->loan->name : null;
            }
        }

        return response()->json(['credit' => $credit, 'transaction' => $transaction]);
    }

    

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('loan::create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        //
    }

    /**
     * Show the specified resource.
     */
    public function show($id)
    {
        return view('loan::show');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        return view('loan::edit');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
    }
}
