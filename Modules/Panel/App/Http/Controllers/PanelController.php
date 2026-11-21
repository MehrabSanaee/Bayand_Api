<?php

namespace Modules\Panel\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Panel\App\Models\UserCards;

class PanelController extends Controller
{
    public function cardsList(){
        $user = auth()->user();
        $cards = UserCards::where('user_id' , $user->id)->get();
        return response()->json($cards);
    }

    public function addCard(Request $request){
        $userId = auth()->user()->id;
        $card = $request->card_number;
        $name = $request->bank_name;

        // Create a new card record in the database
        $userCard = new UserCards();
        $userCard->user_id = $userId;
        $userCard->card_num = $card;
        $userCard->bank_name = $name;
        $userCard->save();
        return response()->json(['status' => 'success']);
    }
}
