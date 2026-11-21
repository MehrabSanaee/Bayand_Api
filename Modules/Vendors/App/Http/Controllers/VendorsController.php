<?php

namespace Modules\Vendors\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Loan\App\Models\Loan;
use Modules\Vendors\App\Models\CreditRequest;
use Modules\Vendors\App\Models\VendorCategory;
use Modules\Vendors\App\Models\Vendors;
use Modules\Vendors\App\Models\VendorsLoan;
use Modules\Vendors\App\Models\VendorsRequest;

class VendorsController extends Controller
{
    public array $data = [];

    /**
     * Get a listing of the vendors.
     */
    public function index()
    {
        // Get all vendors with category
        $vendors = Vendors::where('status' , 1)->with('category')->get();
        foreach ($vendors as $key => $vendor) {
            $vendors[$key]['loan_data'] = VendorsLoan::select(['id', 'vendor_id' , 'loan_id'])->where('vendor_id' , $vendor->id)->with('loan:id,name')->get();
        }
        return $vendors;
    }

    public function category()
    {
        return VendorCategory::all();
    }

    public function loansName()
    {
        $loansName = Loan::select('id' , 'name')->where('status' , 1)->get();
        return $loansName;
    }

    public function createRequest(Request $request): JsonResponse
    {
        
        try {
            // Create a new vendor request
            $vendorRequest = new VendorsRequest();
            $vendorRequest->store_name = $request['storeName'];
            $vendorRequest->agent_name = $request['agentName'];
            $vendorRequest->agent_position = $request['agentPosition'];
            $vendorRequest->contact_number = $request['contactNumber'];
            $vendorRequest->email = $request['email'] ?? null;
            $vendorRequest->store_field = $request['storeField'];
            $vendorRequest->store_address = $request['storeAddress'] ?? null;
            $vendorRequest->description = $request['description'];
            $vendorRequest->status = 0; // Default status
            $vendorRequest->save();
            
            return response()->json([
                'status' => 'success',
                'message' => 'درخواست شما با موفقیت ثبت شد',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در ثبت درخواست',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function creditRequest(Request $request){
        $creditRequest = new CreditRequest();
        $creditRequest->org_name = $request['orgName'];
        $creditRequest->agent_name = $request['agentName'];
        $creditRequest->agent_position = $request['agentPosition'];
        $creditRequest->agent_contact = $request['agentContact'];
        $creditRequest->email = $request['email'];
        $creditRequest->org_contact = $request['orgContact'];
        $creditRequest->description = $request['description'];
        $creditRequest->status = 0;
        
        $creditRequest->save();
        return response()->json([
            'status' => 'success',
            'message' => 'درخواست شما با موفقیت ثبت شد',
        ], 201);
    }
}
