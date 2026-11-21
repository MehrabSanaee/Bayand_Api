<?php

namespace Modules\Panel\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Modules\Panel\App\Http\Requests\CodeRequest;
use Modules\Panel\App\Http\Requests\PhoneRequest;
use Modules\Panel\App\Http\Requests\UserDocsRequest;
use Modules\Panel\App\Models\User;
use Modules\Panel\App\Models\UserAddress;
use Modules\Panel\App\Models\UserDoc;
use Modules\Panel\App\Models\UsersDoc;

class UserProfileController extends Controller
{
    //? Profile change phone number send OTP code
    public function verifyOtpCode(Request $request)
    {
        $phone = $request->input('phone');
        $code = Cache::get("OTP_Code_{$phone}");
        $oldPhone = auth()->user()->phone;
        $user = User::where('phone' , $oldPhone)->first();

        //? Compare user code with server cache code
        if ($code && $code === (int)$request->input('code')) {
            //! Check if phone number and national code is sync
            $user->phone = $request->input('phone');
            $user->save();
            return response()->json([
                'status' => 'success',
            ]);
        } else {
            return response()->json([
                'error' => 'کد وارد شده صحیج نمی باشد.',
            ]);
        }

    }

  public function storeDoc(Request $request)
{
    if ($request->hasFile('nationalDoc1')) {
        $doc['front'] = $request->file('nationalDoc1');
    }

    if ($request->hasFile('nationalDoc2')) {
        $doc['back'] = $request->file('nationalDoc2');
    }

    if ($request->hasFile('sana')) {
        $doc['sana'] = $request->file('sana');
    }


    foreach ($doc as $key => $file) {
        $fileName = time() . '_' . $key . '.' . $file->getClientOriginalExtension();
        $directoryPath = public_path('/uploads/users/' . auth()->user()->national_id);
        if (!file_exists($directoryPath)) {
            mkdir($directoryPath, 0755, true);
        }

        $file->move($directoryPath, $fileName);

        // Save in DB
        $userDoc = new UsersDoc();
        $userDoc->user_id = auth()->user()->id;
        $userDoc->type = $key;
        $userDoc->path = '/uploads/users/' . auth()->user()->national_id . '/' . $fileName;
        $userDoc->save();
    }

    return response()->json(['status' => 'success' , 'user' => auth()->user()]);
}


    public function getUserData(){
        $userId = auth()->user()->id;
        $user = User::where('id' , $userId)->first();
        $address = UserAddress::where('id' , $user->address)->first();
        $docs = UsersDoc::where('user_id' , $userId)->get();
        //foreach $docs if type be nationalDoc1 or nationalDoc2 and status = 1 then $docs->status = 1
        //if docs length > 0
        if (count($docs) > 0){
            $card_status = null;
            $sana_status = null;
            foreach($docs as $doc) {
                if ($doc->type == 'front' || $doc->type == 'back') {
                    if ($doc->status == 1) {
                        $card_status = 1;
                    } else {
                        $card_status = 0;
                    }
                }

                if ($doc->type == 'sana'){
                    if ($doc->status == 1) {
                        $sana_status = 1;
                    } else {
                        $sana_status = 0;
                    }
                }
            };
        }  else {
            $card_status = null;
            $sana_status = null;
        }

        return response()->json(['user' => $user , 'address' => $address , 'card_status' => $card_status , 'sana_status' => $sana_status]);
    }

    public function storeAddress(Request $request)
    {
        $user = User::where('id' , auth()->user()->id)->first();
        $userAddress = new UserAddress();
        $userAddress->province = $request->input('province_id');
        $userAddress->city = $request->input('city');
        $userAddress->postal_code = $request->input('postal_code');
        $userAddress->street = $request->input('address');
        $userAddress->No = $request->input('plack');
        $userAddress->unit = $request->input('vahed');
        $userAddress->status = 0;
        $userAddress->save();
        $user->address = $userAddress->id;
        $user->save();
        return \response()->json(['status' => 'success']);
    }
}
